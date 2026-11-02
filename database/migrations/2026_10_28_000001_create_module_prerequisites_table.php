<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Course prerequisites — a course can require one or more other courses.
 *
 * A learner may only enrol once every prerequisite is completed, which is
 * checked in PrerequisiteService against the learner's completion history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module_prerequisites', function (Blueprint $table) {
            $table->id();
            // The course that carries the requirement…
            $table->foreignId('training_module_id')->constrained('training_modules')->cascadeOnDelete();
            // …and the course that must be finished first.
            $table->foreignId('prerequisite_module_id')->constrained('training_modules')->cascadeOnDelete();
            $table->timestamps();

            // One requirement per course pair, no duplicates.
            $table->unique(['training_module_id', 'prerequisite_module_id'], 'module_prerequisites_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_prerequisites');
    }
};
