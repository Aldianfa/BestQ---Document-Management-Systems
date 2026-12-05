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
        Schema::create('iso_project_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_project_id')->constrained('iso_projects')->cascadeOnDelete();
            $table->foreignId('iso_standard_folder_id')->nullable()->constrained('iso_standard_folders')->nullOnDelete();
            $table->string('folder_name');
            $table->text('description')->nullable();
            $table->string('folder_type', 30)->default('standard'); // 'standard' or 'custom'
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['iso_project_id', 'iso_standard_folder_id']);
            $table->index(['iso_project_id', 'folder_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('iso_project_folders');
    }
};
