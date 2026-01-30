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
        Schema::table('issues', function (Blueprint $table) {
            // Single column indexes for frequently queried columns
            $table->index('assigned_mechanic_id');
            $table->index('created_by_id');

            // Composite indexes for common query patterns (role-based filtering + status)
            $table->index(['status', 'assigned_mechanic_id']);
            $table->index(['status', 'created_by_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            $table->dropIndex(['assigned_mechanic_id']);
            $table->dropIndex(['created_by_id']);
            $table->dropIndex(['status', 'assigned_mechanic_id']);
            $table->dropIndex(['status', 'created_by_id']);
        });
    }
};
