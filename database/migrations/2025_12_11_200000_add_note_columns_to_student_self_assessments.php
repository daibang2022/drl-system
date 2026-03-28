<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('student_self_assessments', function (Blueprint $table) {
            // Processing Log columns
            if (!Schema::hasColumn('student_self_assessments', 'return_note')) {
                $table->text('return_note')->nullable()->after('status');
            }
            if (!Schema::hasColumn('student_self_assessments', 'review_note')) {
                $table->text('review_note')->nullable(); // Chi Doan note
            }
            if (!Schema::hasColumn('student_self_assessments', 'approve_note')) {
                $table->text('approve_note')->nullable(); // Lien Chi note
            }
            if (!Schema::hasColumn('student_self_assessments', 'final_note')) {
                $table->text('final_note')->nullable(); // Doan Truong note
            }

            // Approver Info columns
            if (!Schema::hasColumn('student_self_assessments', 'reviewed_by')) {
                $table->unsignedBigInteger('reviewed_by')->nullable();
            }
            if (!Schema::hasColumn('student_self_assessments', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable();
            }

            if (!Schema::hasColumn('student_self_assessments', 'approved_by')) {
                $table->unsignedBigInteger('approved_by')->nullable();
            }
            if (!Schema::hasColumn('student_self_assessments', 'approved_at')) {
                $table->timestamp('approved_at')->nullable();
            }

            if (!Schema::hasColumn('student_self_assessments', 'final_approved_by')) {
                $table->unsignedBigInteger('final_approved_by')->nullable();
            }
            if (!Schema::hasColumn('student_self_assessments', 'final_approved_at')) {
                $table->timestamp('final_approved_at')->nullable();
            }

            if (!Schema::hasColumn('student_self_assessments', 'system_score')) {
                $table->float('system_score')->nullable();
            }
            if (!Schema::hasColumn('student_self_assessments', 'system_explain')) {
                $table->json('system_explain')->nullable();
            }
            if (!Schema::hasColumn('student_self_assessments', 'computed_at')) {
                $table->timestamp('computed_at')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_self_assessments', function (Blueprint $table) {
            $table->dropColumn([
                'return_note',
                'review_note',
                'approve_note',
                'final_note',
                'reviewed_by',
                'reviewed_at',
                'approved_by',
                'approved_at',
                'final_approved_by',
                'final_approved_at',
                'system_score',
                'system_explain',
                'computed_at'
            ]);
        });
    }
};
