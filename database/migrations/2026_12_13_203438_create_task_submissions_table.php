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
       Schema::create('task_submissions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('task_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignUuid('submitted_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('file_path')->nullable();
            $table->text('description')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_submissions');
    }
};
