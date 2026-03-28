<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AssessmentPeriodSeeder extends Seeder
{
    public function run(): void
    {
        // Lấy ID của framework (Khung tiêu chí)
        $fwId = DB::table('criteria_frameworks')->where('name', 'Khung DRL 2025-2026 HK1')->value('id');

        // Tạo/ cập nhật kỳ đánh giá (đảm bảo không bị trùng lặp)
        DB::table('assessment_periods')->updateOrInsert(
            ['name' => 'HK1 2025-2026'], // Điều kiện tìm kiếm để tránh trùng
            [
                'semester' => 1,
                'academic_year' => '2025-2026',
                'framework_id' => $fwId, // ID của framework (khung tiêu chí)
                'department_id' => null, // Áp dụng toàn trường
                'start_date' => Carbon::now()->subDays(7), // Bắt đầu 7 ngày trước
                'end_date' => Carbon::now()->addDays(30), // Kết thúc sau 30 ngày
                'status' => 'open', // Kỳ đánh giá đang mở
                'description' => 'Đợt tự đánh giá HK1 2025-2026', // Mô tả kỳ đánh giá
                'confirm_start' => Carbon::now()->addDays(31), // Bắt đầu xác nhận
                'confirm_end' => Carbon::now()->addDays(45), // Kết thúc xác nhận
                'confirm_required' => 1, // Cần xác nhận
            ]
        );
    }
}
