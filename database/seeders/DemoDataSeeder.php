<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    private function setIf(string $table, array &$row, string $col, $value): void
    {
        if (Schema::hasColumn($table, $col)) $row[$col] = $value;
    }

    private function upsertGetId(string $table, array $match, array $data): int
    {
        $now = now();
        if (Schema::hasColumn($table, 'updated_at')) $data['updated_at'] = $now;

        $exists = DB::table($table)->where($match)->exists();
        if (!$exists && Schema::hasColumn($table, 'created_at')) $data['created_at'] = $now;

        DB::table($table)->updateOrInsert($match, $data);
        return (int) DB::table($table)->where($match)->value('id');
    }

    private function upsertUser(array $data): int
    {
        $table = (new \App\Models\User)->getTable(); // 'user' hoặc 'users'
        $now   = now();

        $usernameCol = Schema::hasColumn($table, 'username');
        $emailCol    = Schema::hasColumn($table, 'email');

        $username = $data['username'] ?? null;
        $email    = $data['email'] ?? null;

        $id = null;
        if ($usernameCol && $username) {
            $id = DB::table($table)->where('username', $username)->value('id');
        }
        if (!$id && $emailCol && $email) {
            $id = DB::table($table)->where('email', $email)->value('id');
        }

        if (Schema::hasColumn($table, 'updated_at')) $data['updated_at'] = $now;
        if (!$id && Schema::hasColumn($table, 'created_at')) $data['created_at'] = $now;

        if ($id) {
            DB::table($table)->where('id', $id)->update($data);
            return (int)$id;
        }
        return (int) DB::table($table)->insertGetId($data);
    }

    public function run(): void
    {
        $this->command?->info('🚀 DemoDataSeeder v6 (criteria_id-safe)');

        /* 1) criteria_frameworks (không dùng cột code) */
        $frameworkId = $this->upsertGetId(
            'criteria_frameworks',
            ['name' => 'Khung rèn luyện 100 điểm'],
            ['total_score' => 100]
        );

        /* 2) departments */
        $deptMatchCNTT = Schema::hasColumn('departments','code') ? ['code'=>'CNTT'] : ['name'=>'Công nghệ thông tin'];
        $deptCNTT = $this->upsertGetId('departments', $deptMatchCNTT, ['name'=>'Công nghệ thông tin']);

        $deptMatchKTE  = Schema::hasColumn('departments','code') ? ['code'=>'KTE'] : ['name'=>'Kinh tế'];
        $deptKTE  = $this->upsertGetId('departments', $deptMatchKTE, ['name'=>'Kinh tế']);

        /* 3) branches */
        $brMatch1 = Schema::hasColumn('branches','code') ? ['code'=>'CNTT-K23-01'] : ['name'=>'CNTT K23 - Chi đoàn 1','department_id'=>$deptCNTT];
        $branch1  = $this->upsertGetId('branches', $brMatch1, ['name'=>'CNTT K23 - Chi đoàn 1','department_id'=>$deptCNTT]);

        $brMatch2 = Schema::hasColumn('branches','code') ? ['code'=>'CNTT-K23-02'] : ['name'=>'CNTT K23 - Chi đoàn 2','department_id'=>$deptCNTT];
        $branch2  = $this->upsertGetId('branches', $brMatch2, ['name'=>'CNTT K23 - Chi đoàn 2','department_id'=>$deptCNTT]);

        $brMatch3 = Schema::hasColumn('branches','code') ? ['code'=>'KTE-K23-01'] : ['name'=>'KTE K23 - Chi đoàn 1','department_id'=>$deptKTE];
        $branch3  = $this->upsertGetId('branches', $brMatch3, ['name'=>'KTE K23 - Chi đoàn 1','department_id'=>$deptKTE]);

        /* 4) users */
        $userTable = (new \App\Models\User)->getTable();
        $idAdmin = $this->upsertUser([
            'username'=>'admin','full_name'=>'Quản trị Đoàn trường','email'=>'admin@demo.local',
            'password'=>Hash::make('password'),'position_type_id'=>1,'department_id'=>null,'branch_id'=>null,
        ]);
        $idLC = $this->upsertUser([
            'username'=>'lienchi.cntt','full_name'=>'Cán bộ Liên chi CNTT','email'=>'lienchi.cntt@demo.local',
            'password'=>Hash::make('password'),'position_type_id'=>2,'department_id'=>$deptCNTT,'branch_id'=>null,
        ]);
        $idCB1 = $this->upsertUser([
            'username'=>'cbcd.cntt1','full_name'=>'CB Chi đoàn CNTT 1','email'=>'cbcd.cntt1@demo.local',
            'password'=>Hash::make('password'),'position_type_id'=>3,'department_id'=>$deptCNTT,'branch_id'=>$branch1,
        ]);
        $idCB2 = $this->upsertUser([
            'username'=>'cbcd.cntt2','full_name'=>'CB Chi đoàn CNTT 2','email'=>'cbcd.cntt2@demo.local',
            'password'=>Hash::make('password'),'position_type_id'=>3,'department_id'=>$deptCNTT,'branch_id'=>$branch2,
        ]);
        $idCB3 = $this->upsertUser([
            'username'=>'cbcd.kte1','full_name'=>'CB Chi đoàn KTE 1','email'=>'cbcd.kte1@demo.local',
            'password'=>Hash::make('password'),'position_type_id'=>3,'department_id'=>$deptKTE,'branch_id'=>$branch3,
        ]);

        $makeSVs = function(int $deptId, int $branchId, string $prefix) use ($userTable) {
            $ids=[];
            for($i=1;$i<=15;$i++){
                $username = strtolower($prefix)."sv{$i}";
                $email    = strtolower($prefix)."sv{$i}@demo.local";
                $data = [
                    'username'=>$username,'full_name'=>"Sinh viên {$prefix}{$i}",'email'=>$email,
                    'password'=>Hash::make('password'),
                    'position_type_id'=>4,'department_id'=>$deptId,'branch_id'=>$branchId,
                ];
                if (Schema::hasColumn($userTable,'student_code')) $data['student_code'] = $prefix.str_pad($i,4,'0',STR_PAD_LEFT);
                if (Schema::hasColumn($userTable,'status'))       $data['status'] = 'active';
                $ids[] = $this->upsertUser($data);
            }
            return $ids;
        };
        $svB1 = $makeSVs($deptCNTT,$branch1,'CNTT1-');
        $svB2 = $makeSVs($deptCNTT,$branch2,'CNTT2-');
        $svB3 = $makeSVs($deptKTE, $branch3,'KTE1-');

        /* 5) assessment_periods */
        $openId = $this->upsertGetId('assessment_periods',
            ['name'=>'Học kỳ 1 - 2025-2026'],
            [
                'semester'=>'1','academic_year'=>'2025-2026',
                'framework_id'=>$frameworkId,'department_id'=>null,
                'start_date'=>now()->copy()->subDays(7),'end_date'=>now()->copy()->addDays(14),
                'status'=>'open',
            ]
        );
        $this->upsertGetId('assessment_periods',
            ['name'=>'Học kỳ 2 - 2025-2026'],
            [
                'semester'=>'2','academic_year'=>'2025-2026',
                'framework_id'=>$frameworkId,'department_id'=>null,
                'start_date'=>now()->copy()->addDays(40),'end_date'=>now()->copy()->addDays(90),
                'status'=>'not_started',
            ]
        );

        /* 6) department_period_activation (đơn/nhìu) */
        $deptActTable = Schema::hasTable('department_period_activation')
            ? 'department_period_activation'
            : (Schema::hasTable('department_period_activations') ? 'department_period_activations' : null);
        if ($deptActTable) {
            $actMatch = ['assessment_period_id'=>$openId, 'department_id'=>$deptCNTT];
            $actData  = [];
            $this->setIf($deptActTable,$actData,'local_start_date',now()->copy()->subDays(5));
            $this->setIf($deptActTable,$actData,'local_end_date',  now()->copy()->addDays(12));
            $this->upsertGetId($deptActTable, $actMatch, $actData);
        }

        /* 7) student_self_assessments — thêm criteria_id nếu bắt buộc */
        $ssaTable = 'student_self_assessments';
        $needCriteria = Schema::hasColumn($ssaTable,'criteria_id');

        // tìm bảng criteria
        $criteriaTable = null;
        foreach (['criteria','criterias','criterion'] as $t) {
            if (Schema::hasTable($t)) { $criteriaTable = $t; break; }
        }

        // lấy (hoặc tạo) 1 criteria id
        $criterionId = null;
        if ($needCriteria) {
            if (!$criteriaTable) {
                $this->command?->warn('⚠️ Không tìm thấy bảng criteria* nhưng SSA cần criteria_id.');
                $this->command?->warn('    Vui lòng tạo bảng tiêu chí hoặc bỏ NOT NULL ở criteria_id.');
            } else {
                $criterionId = DB::table($criteriaTable)->value('id');
                if (!$criterionId) {
                    // tạo 1 tiêu chí tối thiểu, adaptive theo schema
                    $row = ['name'=>'Tiêu chí demo','created_at'=>now(),'updated_at'=>now()];
                    if (Schema::hasColumn($criteriaTable,'code'))         $row['code'] = 'C1';
                    if (Schema::hasColumn($criteriaTable,'requires_proof'))$row['requires_proof'] = 0;
                    if (Schema::hasColumn($criteriaTable,'category'))     $row['category'] = 'I';
                    if (Schema::hasColumn($criteriaTable,'sort_order'))   $row['sort_order'] = 1;
                    if (Schema::hasColumn($criteriaTable,'status'))       $row['status'] = 'active';
                    $criterionId = DB::table($criteriaTable)->insertGetId($row);
                }
            }
        }

        // helper upsert SSA theo (period,user[,criteria])
        $putSSA = function(int $uid, string $status, int $self, $chi=null, $dt=null) use ($ssaTable, $openId, $needCriteria, $criterionId) {
            $match = ['assessment_period_id'=>$openId, 'user_id'=>$uid];
            if ($needCriteria) $match['criteria_id'] = $criterionId ?? 1; // fallback 1 nếu đã có sẵn FK

            $data  = ['status'=>$status, 'self_score'=>$self];
            if ($needCriteria) $data['criteria_id'] = $match['criteria_id'];
            if (Schema::hasColumn($ssaTable,'chi_doan_score'))    $data['chi_doan_score']    = $chi;
            if (Schema::hasColumn($ssaTable,'doan_truong_score')) $data['doan_truong_score'] = $dt;

            $this->upsertGetId($ssaTable, $match, $data);
        };

        foreach (array_slice($svB1, 0, 8) as $id)  $putSSA($id,'approved', 70,78,null);
        foreach (array_slice($svB1, 8, 5) as $id)  $putSSA($id,'submitted',55,null,null);
        foreach (array_slice($svB1,13, 2) as $id)  $putSSA($id,'draft',   40,null,null);

        foreach (array_slice($svB2, 0, 5) as $id)  $putSSA($id,'reviewed',60,65,null);
        foreach (array_slice($svB2, 5, 4) as $id)  $putSSA($id,'submitted',62,null,null);
        foreach (array_slice($svB2, 9, 3) as $id)  $putSSA($id,'final',   70,75,80);

        foreach (array_slice($svB3, 0, 6) as $id)  $putSSA($id,'submitted',58,null,null);
        foreach (array_slice($svB3, 6, 2) as $id)  $putSSA($id,'approved', 68,72,null);

        $this->command?->info('✅ Seed xong. Đăng nhập: admin@demo.local / password');
    }
}
