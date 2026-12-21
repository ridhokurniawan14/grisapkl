<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDO;
use Spatie\DbDumper\Databases\MySql;

/**
 * Backup database MySQL ke file .sql.
 *
 * 1. Coba pakai mysqldump (cepat) jika program-nya ditemukan.
 * 2. Jika tidak ditemukan / gagal, otomatis pakai dump PHP murni
 *    (lebih lambat, tapi tidak butuh program eksternal).
 *
 * Kredensial diambil dari config() (bukan env()), supaya tetap jalan
 * walaupun server memakai `php artisan config:cache`.
 */
class DatabaseBackup
{
    /** @return string Metode yang dipakai: 'mysqldump' atau 'php' */
    public static function dumpToFile(string $path): string
    {
        $connection = config('database.default');
        $cfg = config("database.connections.{$connection}");

        $binaryDir = static::findMysqldumpDir();

        if ($binaryDir !== null) {
            try {
                $dumper = MySql::create()
                    ->setDumpBinaryPath($binaryDir)
                    ->setDbName($cfg['database'])
                    ->setUserName($cfg['username'])
                    ->setPassword($cfg['password'] ?? '')
                    ->setHost($cfg['host'] ?? '127.0.0.1')
                    ->setPort((int) ($cfg['port'] ?? 3306))
                    ->addExtraOption('--routines')
                    ->addExtraOption('--default-character-set=utf8mb4');

                if (!empty($cfg['unix_socket'])) {
                    $dumper->setSocket($cfg['unix_socket']);
                }

                $dumper->dumpToFile($path);

                if (is_file($path) && filesize($path) > 0) {
                    return 'mysqldump';
                }
            } catch (\Throwable $e) {
                Log::warning('Backup mysqldump gagal, beralih ke dump PHP: ' . $e->getMessage());
            }
        }

        static::phpDump($path);

        return 'php';
    }

    /**
     * Cari folder yang berisi mysqldump. Urutan:
     * DB_DUMP_BINARY_PATH di .env -> PATH sistem -> lokasi umum di Windows.
     */
    public static function findMysqldumpDir(): ?string
    {
        $exe = PHP_OS_FAMILY === 'Windows' ? 'mysqldump.exe' : 'mysqldump';

        $configured = config('database.connections.mysql.dump.dump_binary_path');
        if ($configured && is_file(rtrim($configured, '/\\') . DIRECTORY_SEPARATOR . $exe)) {
            return rtrim($configured, '/\\') . DIRECTORY_SEPARATOR;
        }

        // Cari di PATH
        $finder = PHP_OS_FAMILY === 'Windows' ? 'where mysqldump 2>NUL' : 'command -v mysqldump 2>/dev/null';
        if (function_exists('shell_exec')) {
            $found = trim((string) @shell_exec($finder));
            if ($found !== '') {
                $first = strtok($found, "\r\n");
                if (is_file($first)) {
                    return dirname($first) . DIRECTORY_SEPARATOR;
                }
            }
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $patterns = [
                'C:/xampp/mysql/bin',
                'C:/laragon/bin/mysql/*/bin',
                'C:/Program Files/MySQL/*/bin',
                'C:/Program Files/MariaDB*/bin',
                'C:/wamp64/bin/mysql/*/bin',
                getenv('USERPROFILE') . '/.config/herd/bin/services/mysql/*/bin',
            ];
            foreach ($patterns as $pattern) {
                foreach (glob($pattern, GLOB_ONLYDIR) ?: [] as $dir) {
                    if (is_file($dir . '/' . $exe)) {
                        return str_replace('/', DIRECTORY_SEPARATOR, $dir) . DIRECTORY_SEPARATOR;
                    }
                }
            }
        }

        return null;
    }

    /** Dump database memakai PHP murni (kompatibel dengan fitur Restore). */
    public static function phpDump(string $path): void
    {
        @set_time_limit(0);

        $pdo = DB::connection()->getPdo();
        $dbName = DB::connection()->getDatabaseName();

        $fh = fopen($path, 'w');
        if (!$fh) {
            throw new \RuntimeException("Tidak bisa menulis file backup: {$path}");
        }

        try {
            fwrite($fh, "-- Backup GrisaPKL (PHP dump)\n");
            fwrite($fh, "-- Database: {$dbName}\n");
            fwrite($fh, '-- Dibuat: ' . now()->format('Y-m-d H:i:s') . "\n\n");
            fwrite($fh, "SET NAMES utf8mb4;\n");
            fwrite($fh, "SET FOREIGN_KEY_CHECKS=0;\n");
            fwrite($fh, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

            $tables = collect(DB::select('SHOW FULL TABLES'))
                ->map(fn ($row) => array_values((array) $row))
                ->filter(fn ($row) => strtoupper($row[1] ?? '') === 'BASE TABLE')
                ->map(fn ($row) => $row[0])
                ->values();

            foreach ($tables as $table) {
                $create = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
                $createSql = array_values($create)[1];

                fwrite($fh, "-- --------------------------------------------\n");
                fwrite($fh, "-- Tabel: {$table}\n");
                fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n");
                fwrite($fh, $createSql . ";\n\n");

                static::dumpTableRows($pdo, $table, $fh);
            }

            fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($fh);
        }
    }

    protected static function dumpTableRows(PDO $pdo, string $table, $fh): void
    {
        $offset = 0;
        $chunk = 500;

        // Urutkan berdasarkan primary key agar paging LIMIT/OFFSET konsisten
        $pk = collect(DB::select("SHOW KEYS FROM `{$table}` WHERE Key_name = 'PRIMARY'"))
            ->sortBy('Seq_in_index')
            ->pluck('Column_name')
            ->map(fn ($c) => "`{$c}`")
            ->implode(', ');
        $orderBy = $pk !== '' ? " ORDER BY {$pk}" : '';

        while (true) {
            $stmt = $pdo->query("SELECT * FROM `{$table}`{$orderBy} LIMIT {$chunk} OFFSET {$offset}");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            if (empty($rows)) {
                break;
            }

            $columns = '`' . implode('`, `', array_keys($rows[0])) . '`';
            $values = [];

            foreach ($rows as $row) {
                $values[] = '(' . implode(', ', array_map(fn ($v) => static::quote($pdo, $v), $row)) . ')';
            }

            // Pecah per 100 baris per INSERT supaya statement tidak terlalu besar
            foreach (array_chunk($values, 100) as $part) {
                fwrite($fh, "INSERT INTO `{$table}` ({$columns}) VALUES\n" . implode(",\n", $part) . ";\n");
            }

            $offset += $chunk;

            if (count($rows) < $chunk) {
                break;
            }
        }

        fwrite($fh, "\n");
    }

    protected static function quote(PDO $pdo, $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        $value = (string) $value;

        // Data biner (bukan UTF-8 valid) disimpan sebagai hex agar aman
        if (!mb_check_encoding($value, 'UTF-8')) {
            return '0x' . bin2hex($value);
        }

        return $pdo->quote($value);
    }
}
