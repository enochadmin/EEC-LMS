<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assigned_modules', function (Blueprint $table) {
            $table->unsignedInteger('cycle_number')->default(1)->after('status');
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->unsignedInteger('cycle_number')->default(1)->after('valid_until');
            $table->unique(
                ['user_id', 'training_module_id', 'cycle_number'],
                'certificates_user_module_cycle_unique'
            );
        });

        Schema::create('certificate_renewals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('certificate_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_module_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('cycle_number');
            $table->date('valid_until');
            $table->string('status', 32);
            $table->json('progress_snapshot')->nullable();
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_renewals');

        Schema::table('certificates', function (Blueprint $table) {
            $table->dropUnique('certificates_user_module_cycle_unique');
            $table->dropColumn('cycle_number');
        });

        Schema::table('assigned_modules', function (Blueprint $table) {
            $table->dropColumn('cycle_number');
        });
    }
};
