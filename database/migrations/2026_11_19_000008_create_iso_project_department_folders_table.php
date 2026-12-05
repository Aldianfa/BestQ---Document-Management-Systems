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
        Schema::create('iso_project_department_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_project_folder_id')->constrained('iso_project_folders')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('status', 50)->nullable();
            $table->timestamps();

            $table->unique(['iso_project_folder_id', 'department_id'], 'iso_proj_dept_folder_unique');
            $table->index('department_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('iso_project_department_folders');
    }
};
