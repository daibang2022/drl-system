<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('evidence_submissions')) {
            return;
        }

        // 1) file_name -> NULL
        if (Schema::hasColumn('evidence_submissions', 'file_name')) {
            DB::statement("ALTER TABLE evidence_submissions
                           MODIFY COLUMN file_name VARCHAR(255) NULL");
        }

        // 2) file_size -> INT NULL (nếu trước đó bạn để BIGINT/UNSIGNED)
        if (Schema::hasColumn('evidence_submissions', 'file_size')) {
            DB::statement("ALTER TABLE evidence_submissions
                           MODIFY COLUMN file_size INT NULL");
        }

        // 3) submitted_at -> DEFAULT CURRENT_TIMESTAMP (nếu chưa có thì thêm mới)
        if (Schema::hasColumn('evidence_submissions', 'submitted_at')) {
            DB::statement("ALTER TABLE evidence_submissions
                           MODIFY COLUMN submitted_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP");
        } else {
            Schema::table('evidence_submissions', function (Blueprint $t) {
                $t->timestamp('submitted_at')->nullable()->useCurrent();
            });
        }

        // 4) updated_at -> DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP (nếu có)
        if (Schema::hasColumn('evidence_submissions', 'updated_at')) {
            DB::statement("ALTER TABLE evidence_submissions
                           MODIFY COLUMN updated_at TIMESTAMP NULL
                           DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
        }

        // 5) status ENUM: nếu có thì MODIFY, không có thì ADD
        if (Schema::hasColumn('evidence_submissions', 'status')) {
            DB::statement("
                ALTER TABLE evidence_submissions
                MODIFY COLUMN status ENUM('submitted','under_review','approved','rejected')
                NOT NULL DEFAULT 'submitted'
            ");
        } else {
            DB::statement("
                ALTER TABLE evidence_submissions
                ADD COLUMN status ENUM('submitted','under_review','approved','rejected')
                NOT NULL DEFAULT 'submitted'
            ");
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('evidence_submissions')) {
            return;
        }

        // Nếu cột status do migration này thêm thì có thể xoá.
        if (Schema::hasColumn('evidence_submissions', 'status')) {
            // Cẩn trọng: chỉ drop nếu bạn thực sự muốn.
            DB::statement("ALTER TABLE evidence_submissions DROP COLUMN status");
        }

        // submitted_at/updated_at/file_name/file_size khuyến nghị không rollback kiểu dữ liệu
        // để tránh rủi ro dữ liệu. Nếu bạn cần rollback "cứng", có thể bổ sung theo schema gốc.
    }
};
