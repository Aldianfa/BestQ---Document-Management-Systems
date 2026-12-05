<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('iso_project_department_folders', function (Blueprint $table): void {
            $table->string('drive_folder_id')->nullable()->index()->after('status');
            $table->string('drive_folder_url')->nullable()->after('drive_folder_id');
        });

        Schema::table('iso_project_folder_documents', function (Blueprint $table): void {
            $table->string('original_filename')->nullable()->after('drive_file_id');
            $table->string('mime_type')->nullable()->after('original_filename');
            $table->unsignedBigInteger('file_size')->nullable()->after('mime_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('iso_project_folder_documents', function (Blueprint $table): void {
            $table->dropColumn(['original_filename', 'mime_type', 'file_size']);
        });

        Schema::table('iso_project_department_folders', function (Blueprint $table): void {
            $table->dropColumn(['drive_folder_id', 'drive_folder_url']);
        });
    }
};
