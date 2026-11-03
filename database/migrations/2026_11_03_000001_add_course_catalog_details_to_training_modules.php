<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_modules', function (Blueprint $table) {
            $table->text('training_topics')->nullable();
            $table->text('learning_outcomes')->nullable();
            $table->text('methodology')->nullable();
            $table->text('target_audience')->nullable();
            $table->string('modality', 100)->nullable();
            $table->string('start_date_description', 255)->nullable();
            $table->string('difficulty_level', 100)->nullable();
            $table->string('certificate_description', 255)->nullable();
            $table->string('provider_name', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('training_modules', function (Blueprint $table) {
            $table->dropColumn([
                'training_topics', 'learning_outcomes', 'methodology', 'target_audience',
                'modality', 'start_date_description', 'difficulty_level',
                'certificate_description', 'provider_name',
            ]);
        });
    }
};
