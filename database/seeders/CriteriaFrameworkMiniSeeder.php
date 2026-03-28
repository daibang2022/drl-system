<?php

namespace Database\Seeders;

// database/seeders/CriteriaFrameworkMiniSeeder.php
use Illuminate\Database\Seeder;
use App\Models\{Criteria, CriteriaFramework, CriteriaFrameworkItem};

class CriteriaFrameworkMiniSeeder extends Seeder {
  public function run(): void {
    $c1 = Criteria::firstOrCreate(['code'=>'CT111'],['name'=>'GPA ≥ 3.6','requires_proof'=>1,'category'=>'I']);
    $c2 = Criteria::firstOrCreate(['code'=>'CT121'],['name'=>'Tham gia hoạt động học thuật','requires_proof'=>1,'category'=>'I']);
    $c3 = Criteria::firstOrCreate(['code'=>'CT531A'],['name'=>'Vi phạm quy chế thi bị khiển trách','requires_proof'=>1,'category'=>'V']);

    $fw = CriteriaFramework::firstOrCreate(['name'=>'Khung DRL demo'],[
      'total_score'=>100,'status'=>'active','academic_year'=>'2025-2026','semester'=>1
    ]);

    CriteriaFrameworkItem::updateOrCreate(['framework_id'=>$fw->id,'criteria_id'=>$c1->id],['max_points'=>30,'sort_order'=>1]);
    CriteriaFrameworkItem::updateOrCreate(['framework_id'=>$fw->id,'criteria_id'=>$c2->id],['max_points'=>10,'sort_order'=>2,'unit_points'=>2,'unit_limit'=>5,'right_note'=>'02 đ/hoạt động, tối đa 10 đ']);
    CriteriaFrameworkItem::updateOrCreate(['framework_id'=>$fw->id,'criteria_id'=>$c3->id],['max_points'=>10,'sort_order'=>99]);
  }
}
