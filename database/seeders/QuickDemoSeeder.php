<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class QuickDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Tên bảng người dùng: 'user' hay 'users'
        $userTable = Schema::hasTable('user') ? 'user' : 'users';

        // 1) Khoa + Chi đoàn
        $deptId = DB::table('departments')->where('code','CNTT')->value('id');
        if (!$deptId) {
            $deptId = DB::table('departments')->insertGetId([
                'code' => 'CNTT',
                'name' => 'Khoa CNTT',
                'description' => 'demo',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $branchId = DB::table('branches')->where('code','CNTT-K15A')->value('id');
        if (!$branchId) {
            $branchId = DB::table('branches')->insertGetId([
                'department_id' => $deptId,
                'code' => 'CNTT-K15A',
                'name' => 'Chi đoàn CNTT K15A',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 2) Người dùng các cấp + 2 đoàn viên (mật khẩu chung)
        $pwd = bcrypt('Secret@123');

        $this->upsertUser($userTable, 'doantruong', [
            'full_name' => 'User Đoàn Trường',
            'position_type_id' => 1,
            'status' => 'active',
        ], $pwd);

        $this->upsertUser($userTable, 'lienchi', [
            'full_name' => 'User Liên Chi',
            'position_type_id' => 2,
            'department_id' => $deptId,
            'status' => 'active',
        ], $pwd);

        $this->upsertUser($userTable, 'chidoan', [
            'full_name' => 'CB Chi đoàn',
            'position_type_id' => 3,
            'department_id' => $deptId,
            'branch_id' => $branchId,
            'status' => 'active',
        ], $pwd);

        $sv1Id = $this->upsertUser($userTable, 'sv1', [
            'full_name' => 'SV Một',
            'student_code' => '22123456',
            'position_type_id' => 4,
            'department_id' => $deptId,
            'branch_id' => $branchId,
            'status' => 'active',
        ], $pwd);

        $sv2Id = $this->upsertUser($userTable, 'sv2', [
            'full_name' => 'SV Hai',
            'student_code' => '22123457',
            'position_type_id' => 4,
            'department_id' => $deptId,
            'branch_id' => $branchId,
            'status' => 'active',
        ], $pwd);

        // 3) Kỳ đánh giá
        $periodId = DB::table('assessment_periods')->where('name','HK1 2024-2025')->value('id');
        if (!$periodId) {
            $periodId = DB::table('assessment_periods')->insertGetId([
                'name' => 'HK1 2024-2025',
                'semester' => 1,
                'academic_year' => '2024-2025',
                'framework_id' => null, // nếu có frameworks thì set id
                'start_date' => now()->subDays(7),
                'end_date' => now()->addDays(30),
                'status' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 4) Bản ghi tự đánh giá cho SV1: trạng thái 'submitted'
        // Tự thích nghi nếu bảng có/không cột 'criteria_id'
        $ssaData = [
            'user_id' => $sv1Id,
            'assessment_period_id' => $periodId,
            'self_score' => 60,
            'chi_doan_score' => null,
            'status' => 'submitted',
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ];
        if (Schema::hasColumn('student_self_assessments','criteria_id')) {
            $criteriaId = Schema::hasTable('criteria') ? (DB::table('criteria')->value('id') ?? 1) : 1;
            $ssaData['criteria_id'] = $criteriaId;
        }

        $exists = DB::table('student_self_assessments')
            ->where('user_id', $sv1Id)
            ->where('assessment_period_id', $periodId)
            ->when(isset($ssaData['criteria_id']), fn($q) => $q->where('criteria_id', $ssaData['criteria_id']))
            ->exists();

        if (!$exists) {
            DB::table('student_self_assessments')->insert($ssaData);
        }
    }

    private function upsertUser(string $userTable, string $username, array $extra, string $hashedPassword): int
    {
        $now = now();
        $data = array_merge([
            'username'   => $username,
            'password'   => $hashedPassword,
            'created_at' => $now,
            'updated_at' => $now,
        ], $extra);

        DB::table($userTable)->updateOrInsert(['username' => $username], $data);
        return (int) DB::table($userTable)->where('username', $username)->value('id');
    }
}
