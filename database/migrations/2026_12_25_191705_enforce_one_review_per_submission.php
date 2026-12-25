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
        Schema::table('task_reviews', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);

            $table->foreignUuid('reviewed_by')
                ->nullable()
                ->change();

            $table->foreign('reviewed_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->unique('task_submission_id');
        });
    }

    public function down(): void
    {
        Schema::table('task_reviews', function (Blueprint $table) {
            $table->dropUnique(['task_submission_id']);
            $table->dropForeign(['reviewed_by']);

            $table->foreignUuid('reviewed_by')
                ->nullable(false)
                ->change();

            $table->foreign('reviewed_by')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }
};
