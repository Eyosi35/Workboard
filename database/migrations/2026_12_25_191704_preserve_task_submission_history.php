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
        Schema::table('task_submissions', function (Blueprint $table) {
            $table->dropForeign(['submitted_by']);

            $table->foreignUuid('submitted_by')
                ->nullable()
                ->change();

            $table->foreign('submitted_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('task_submissions', function (Blueprint $table) {
            $table->dropForeign(['submitted_by']);

            $table->foreignUuid('submitted_by')
                ->nullable(false)
                ->change();

            $table->foreign('submitted_by')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }
};
