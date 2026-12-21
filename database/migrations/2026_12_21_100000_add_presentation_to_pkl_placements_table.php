<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pkl_placements', function (Blueprint $table) {
            // File presentasi PKL (PDF) yang diupload siswa
            $table->string('presentation_path')->nullable()->after('file_laporan_path');
            $table->string('presentation_original_name')->nullable()->after('presentation_path');
            $table->timestamp('presentation_uploaded_at')->nullable()->after('presentation_original_name');
        });
    }

    public function down(): void
    {
        Schema::table('pkl_placements', function (Blueprint $table) {
            $table->dropColumn(['presentation_path', 'presentation_original_name', 'presentation_uploaded_at']);
        });
    }
};
