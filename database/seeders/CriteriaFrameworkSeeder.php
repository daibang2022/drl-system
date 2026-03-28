<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CriteriaFrameworkSeeder extends Seeder
{
    public function run(): void
    {
        // Khung
        $frameworkId = DB::table('criteria_frameworks')->updateOrInsert(
            ['name'=>'Khung DRL 2025-2026 HK1'],
            ['description'=>'Khung áp dụng HK1 2025-2026','total_score'=>100,'academic_year'=>'2025-2026','semester'=>'1','status'=>'active']
        );

        // Lấy id thực tế
        $fwId = DB::table('criteria_frameworks')->where('name','Khung DRL 2025-2026 HK1')->value('id');

        // Map code -> id tiêu chí
        $ids = DB::table('criteria')->whereIn('code',['C1','C2','C3','C4','C5'])->pluck('id','code');

        $items = [
            ['framework_id'=>$fwId,'criteria_id'=>$ids['C1'] ?? null,'max_points'=>10,'sort_order'=>1],
            ['framework_id'=>$fwId,'criteria_id'=>$ids['C2'] ?? null,'max_points'=>10,'sort_order'=>2],
            ['framework_id'=>$fwId,'criteria_id'=>$ids['C3'] ?? null,'max_points'=>10,'sort_order'=>3],
            ['framework_id'=>$fwId,'criteria_id'=>$ids['C4'] ?? null,'max_points'=>10,'sort_order'=>4],
            ['framework_id'=>$fwId,'criteria_id'=>$ids['C5'] ?? null,'max_points'=>20,'sort_order'=>5],
        ];

        foreach ($items as $it) {
            if ($it['criteria_id']) {
                DB::table('criteria_framework_items')->updateOrInsert(
                    ['framework_id'=>$it['framework_id'],'criteria_id'=>$it['criteria_id']],
                    $it
                );
            }
        }
    }
}
