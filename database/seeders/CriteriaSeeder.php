<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CriteriaSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            // Nhóm I - Chấp hành
            ['code'=>'C1','name'=>'Tham gia sinh hoạt chi đoàn','requires_proof'=>1,'category'=>'I','sort_order'=>1,'status'=>'active','is_automatic'=>0,'auto_method'=>null,'auto_max_points'=>0],
            ['code'=>'C2','name'=>'Chấp hành nội quy','requires_proof'=>0,'category'=>'I','sort_order'=>2,'status'=>'active','is_automatic'=>0,'auto_method'=>null,'auto_max_points'=>0],

            // Nhóm II - Học tập
            ['code'=>'C3','name'=>'Kết quả học tập','requires_proof'=>0,'category'=>'II','sort_order'=>1,'status'=>'active','is_automatic'=>0,'auto_method'=>null,'auto_max_points'=>0],
            ['code'=>'C4','name'=>'Tham gia đầy đủ giờ học','requires_proof'=>0,'category'=>'II','sort_order'=>2,'status'=>'active','is_automatic'=>0,'auto_method'=>null,'auto_max_points'=>0],

            // Nhóm IV - Hoạt động (tự động ví dụ)
            ['code'=>'C5','name'=>'Điểm hoạt động (tự động)','requires_proof'=>0,'category'=>'IV','sort_order'=>1,'status'=>'active','is_automatic'=>1,'auto_method'=>'conduct_sum','auto_max_points'=>20],
        ];

        foreach ($rows as $r) {
            DB::table('criteria')->updateOrInsert(['code'=>$r['code']], $r);
        }
    }
}
