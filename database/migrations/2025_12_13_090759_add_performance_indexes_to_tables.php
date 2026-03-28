<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Add indexes to student_self_assessments
        Schema::table('student_self_assessments', function (Blueprint $table) {
            $table->index(['assessment_period_id', 'user_id'], 'idx_ssa_period_user');
            $table->index(['assessment_period_id', 'status'], 'idx_ssa_period_status');
        });

        // Add indexes to users
        if (Schema::hasColumn('users', 'branch_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('branch_id', 'idx_users_branch');
            });
        }

        if (Schema::hasColumn('users', 'department_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('department_id', 'idx_users_department');
            });
        }

        // Add index to branches
        if (Schema::hasColumn('branches', 'department_id')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->index('department_id', 'idx_branches_department');
            });
        }
    }

    public function down(): void
    {
        Schema::table('student_self_assessments', function (Blueprint $table) {
            $table->dropIndex('idx_ssa_period_user');
            $table->dropIndex('idx_ssa_period_status');
        });

        if (Schema::hasColumn('users', 'branch_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('idx_users_branch');
            });
        }

        if (Schema::hasColumn('users', 'department_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('idx_users_department');
            });
        }

        if (Schema::hasColumn('branches', 'department_id')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->dropIndex('idx_branches_department');
            });
        }
    }
};
