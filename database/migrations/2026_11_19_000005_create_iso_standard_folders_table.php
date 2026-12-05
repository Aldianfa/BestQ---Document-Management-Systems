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
        Schema::create('iso_standard_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iso_standard_id')->constrained('iso_standards')->cascadeOnDelete();
            $table->string('folder_name');
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(false)->index();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['iso_standard_id', 'folder_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('iso_standard_folders');
    }
};
