<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DemoDoanTruongApproveSeeder extends Seeder
{
    public function run(): void
    {
        $userTable = Schema::hasTable('user') ? 'user' : 'users';

        // 1) Kỳ đánh giá
        $periodId = DB::table('assessment_periods')->orderByDesc('start_date')->value('id');
        if (!$periodId) {
            $periodId = DB::table('assessment_periods')->insertGetId([
                'name'=>'HK demo','semester'=>1,'academic_year'=>'2025-2026',
                'start_date'=>now()->subDays(7),'end_date'=>now()->addDays(30),
                'status'=>'open','created_at'=>now(),'updated_at'=>now(),
            ]);
        }

        // 2) Lấy 2 đoàn viên trong chi đoàn của user 'chidoan' (nếu có)
        $branchId = DB::table($userTable)->where('username','chidoan')->value('branch_id')
            ?: DB::table('branches')->orderBy('id')->value('id');

        $uids = DB::table($userTable)->where('branch_id',$branchId)->where('position_type_id',4)->where('status','active')
            ->limit(2)->pluck('id');

        // Nếu thiếu, tạo tạm 2 đoàn viên
        if ($uids->count() < 2) {
            $pwd = bcrypt('Secret@123');
            $need = 2 - $uids->count();
            for ($i=1; $i<=$need; $i++) {
                $uname = 'sv_demo'.uniqid();
                $id = DB::table($userTable)->insertGetId([
                    'username'=>$uname,'password'=>$pwd,'full_name'=>'SV Demo '.substr($uname,-4),
                    'student_code'=>rand(22000000,22999999),'position_type_id'=>4,
                    'department_id'=>DB::table('branches')->where('id',$branchId)->value('department_id'),
                    'branch_id'=>$branchId,'status'=>'active','created_at'=>now(),'updated_at'=>now(),
                ]);
                $uids->push($id);
            }
        }

        // 3) Đưa phiếu của các đoàn viên này lên trạng thái "approved"
        $hasCriteria = Schema::hasColumn('student_self_assessments','criteria_id');
        $critId = $hasCriteria ? (DB::table('criteria')->value('id') ?? 1) : null;

        foreach ($uids as $uid) {
            $keys = ['user_id'=>$uid,'assessment_period_id'=>$periodId];
            if ($critId) $keys['criteria_id'] = $critId;

            // Tạo submitted nếu chưa có
            DB::table('student_self_assessments')->updateOrInsert($keys, $keys + [
                'self_score'=>60,'status'=>'submitted','created_at'=>now()->subDay(),'updated_at'=>now()->subDay(),
            ]);

            // Nâng lên "approved" (Liên chi đã duyệt) -> chờ Đoàn trường duyệt cuối
            $set = ['status'=>'approved','updated_at'=>now()];
            if (Schema::hasColumn('student_self_assessments','chi_doan_score')) $set['chi_doan_score'] = 60;
            if (Schema::hasColumn('student_self_assessments','reviewed_at'))    $set['reviewed_at'] = now(); // Chi đoàn
            if (Schema::hasColumn('student_self_assessments','approved_at'))    $set['approved_at'] = now(); // Liên chi

            DB::table('student_self_assessments')->where($keys)->update($set);
        }
    }
}
