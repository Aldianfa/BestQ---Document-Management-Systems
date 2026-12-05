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
        Schema::create('iso_project_folder_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_project_department_folder_id')
                ->constrained('iso_project_department_folders', indexName: 'fk_folder_docs_dept_folder')
                ->cascadeOnDelete();
            $table->string('document_name');
            $table->text('drive_url');
            $table->string('drive_file_id', 255)->nullable()->index();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index('iso_project_department_folder_id', 'proj_dept_folder_doc_idx');
            $table->index('created_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('iso_project_folder_documents');
    }
};
