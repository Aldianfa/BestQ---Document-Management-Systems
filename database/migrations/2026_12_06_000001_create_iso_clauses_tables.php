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
        Schema::create('iso_standard_clauses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_standard_id')->constrained('iso_standards')->cascadeOnDelete();
            $table->string('clause_code', 30);
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_mandatory')->default(true);
            $table->unsignedSmallInteger('min_documents')->default(1);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['iso_standard_id', 'clause_code'], 'iso_std_clauses_std_code_unique');
            $table->index(['iso_standard_id', 'sort_order'], 'iso_std_clauses_std_sort_idx');
        });

        Schema::create('iso_standard_folder_clause', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_standard_folder_id')->constrained('iso_standard_folders')->cascadeOnDelete();
            $table->foreignId('iso_standard_clause_id')->constrained('iso_standard_clauses')->cascadeOnDelete();

            $table->unique(['iso_standard_folder_id', 'iso_standard_clause_id'], 'iso_std_folder_clause_unique');
        });

        Schema::create('iso_document_clauses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_project_folder_document_id')->constrained('iso_project_folder_documents')->cascadeOnDelete();
            $table->foreignId('iso_standard_clause_id')->constrained('iso_standard_clauses')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['iso_project_folder_document_id', 'iso_standard_clause_id'], 'iso_doc_clause_unique');
        });

        Schema::create('iso_project_clause_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_project_id')->constrained('iso_projects')->cascadeOnDelete();
            $table->foreignId('iso_standard_clause_id')->constrained('iso_standard_clauses')->cascadeOnDelete();
            $table->string('override_status', 30)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();

            $table->unique(['iso_project_id', 'iso_standard_clause_id'], 'iso_proj_clause_assess_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('iso_project_clause_assessments');
        Schema::dropIfExists('iso_document_clauses');
        Schema::dropIfExists('iso_standard_folder_clause');
        Schema::dropIfExists('iso_standard_clauses');
    }
};
