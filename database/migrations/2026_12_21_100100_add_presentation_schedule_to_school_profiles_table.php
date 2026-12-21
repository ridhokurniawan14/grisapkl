<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_profiles', function (Blueprint $table) {
            // Jadwal buka-tutup upload presentasi PKL oleh siswa
            $table->date('presentation_upload_start')->nullable()->after('app_logo_path');
            $table->date('presentation_upload_end')->nullable()->after('presentation_upload_start');
        });
    }

    public function down(): void
    {
        Schema::table('school_profiles', function (Blueprint $table) {
            $table->dropColumn(['presentation_upload_start', 'presentation_upload_end']);
        });
    }
};
