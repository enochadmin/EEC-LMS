<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if ($this->isMySql()) {
            // Using raw SQL for MySQL to avoid requiring doctrine/dbal
            DB::statement("ALTER TABLE `users` MODIFY `password` VARCHAR(255) NULL;");

            return;
        }

        // The MySQL syntax does not exist on SQLite, which the test suite
        // uses — let the schema builder rebuild the column instead.
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if ($this->isMySql()) {
            // Make password NOT NULL again, setting empty string as default to avoid errors when nulls exist.
            DB::statement("ALTER TABLE `users` MODIFY `password` VARCHAR(255) NOT NULL DEFAULT '';");

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable(false)->change();
        });
    }

    private function isMySql(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
