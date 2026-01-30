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
        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->string('estate');
            $table->date('issue_date');
            $table->string('type_of_issue')->nullable();
            $table->string('status')->default('pending');
            $table->integer('task_complete_current')->default(0);
            $table->integer('task_complete_total')->default(1);
            $table->text('notes')->nullable();

            $table->foreignId('assigned_mechanic_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();
            $table->foreignId('created_by_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'estate']);
            $table->index('issue_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('issues');
    }
};
