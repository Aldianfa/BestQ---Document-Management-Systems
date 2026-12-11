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
        Schema::create('iso_project_consultants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_project_id')->constrained('iso_projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['iso_project_id', 'user_id'], 'iso_project_consultants_unique');
        });

        Schema::create('iso_project_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_project_id')->constrained('iso_projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['iso_project_id', 'user_id'], 'iso_project_users_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('iso_project_users');
        Schema::dropIfExists('iso_project_consultants');
    }
};
