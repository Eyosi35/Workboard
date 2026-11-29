<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_user', function (Blueprint $table) {
            $table->uuid('id')->primary();
            
            $table->foreignUuid('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
                
            $table->foreignUuid('organization_id')
                ->constrained('organizations')
                ->cascadeOnDelete(); 

            $table->string('role');

            $table->timestamp('joined_at')->useCurrent();
            $table->unique(['user_id', 'organization_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organization_user');
    }
};
