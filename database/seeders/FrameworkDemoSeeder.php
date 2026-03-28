<?php

namespace Database\Seeders;

// database/seeders/FrameworkDemoSeeder.php
use Illuminate\Database\Seeder;
use App\Models\{Criteria, CriteriaFramework, FrameworkSection, FrameworkSectionItem};

class FrameworkDemoSeeder extends Seeder {
  public function run(): void {
    $fw = CriteriaFramework::firstOrCreate(
      ['name'=>'Khung DRL 2024-2025'],
      ['description'=>'Mẫu','total_score'=>100,'academic_year'=>'2024-2025','semester'=>2,'status'=>'active']
    );

    // ===== Mục 1
    $sec1 = FrameworkSection::updateOrCreate(
      ['framework_id'=>$fw->id,'code'=>'1'],
      ['title'=>'Đánh giá ý thức tham gia học tập','max_points'=>40,'sort_order'=>1]
    );
    $sec11 = FrameworkSection::updateOrCreate(
      ['framework_id'=>$fw->id,'code'=>'1.1'],
      ['title'=>'Kết quả học tập (ĐTB đến thời điểm đánh giá) (30 đ)','max_points'=>30,'parent_id'=>$sec1->id,'sort_order'=>1]
    );

    // Một vài chỉ tiêu mẫu (bạn thêm tiếp tương tự)
    $ct111 = Criteria::firstOrCreate(['code'=>'CT111'],['name'=>'GPA ≥ 3.6','requires_proof'=>1,'category'=>'I']);
    $ct113 = Criteria::firstOrCreate(['code'=>'CT113'],['name'=>'2.5 ≤ GPA < 3.2','requires_proof'=>0,'category'=>'I']);
    FrameworkSectionItem::updateOrCreate(
      ['section_id'=>$sec11->id,'criteria_id'=>$ct111->id],
      ['max_points'=>30,'sort_order'=>1]
    );
    FrameworkSectionItem::updateOrCreate(
      ['section_id'=>$sec11->id,'criteria_id'=>$ct113->id],
      ['max_points'=>26,'sort_order'=>3]
    );

    $sec12 = FrameworkSection::updateOrCreate(
      ['framework_id'=>$fw->id,'code'=>'1.2'],
      ['title'=>'Tham gia hoạt động học thuật, nghiệp vụ (10 đ)','max_points'=>10,'parent_id'=>$sec1->id,'sort_order'=>2]
    );
    $ct121 = Criteria::firstOrCreate(['code'=>'CT121'],['name'=>'Tham gia hoạt động học thuật cấp khoa trở lên','requires_proof'=>1,'category'=>'I']);
    FrameworkSectionItem::updateOrCreate(
      ['section_id'=>$sec12->id,'criteria_id'=>$ct121->id],
      ['max_points'=>10,'sort_order'=>1,'unit_points'=>2,'unit_limit'=>5,'right_note'=>'02 đ/hoạt động, Tối đa 10 đ']
    );

    // ===== Mục 3.2 (để thấy cột ghi chú “02 đ/hoạt động”)
    $sec3  = FrameworkSection::updateOrCreate(
      ['framework_id'=>$fw->id,'code'=>'3'],
      ['title'=>'Đánh giá ý thức tham gia các hoạt động chính trị, xã hội, văn hoá, thể thao','max_points'=>20,'sort_order'=>3]
    );
    $sec32 = FrameworkSection::updateOrCreate(
      ['framework_id'=>$fw->id,'code'=>'3.2'],
      ['title'=>'Tham gia các hoạt động văn hoá, thể thao (14 đ)','max_points'=>14,'parent_id'=>$sec3->id,'sort_order'=>2]
    );
    $ct321=Criteria::firstOrCreate(['code'=>'CT321'],['name'=>'Tham gia các sự kiện văn hoá do Trường/Khoa tổ chức','requires_proof'=>1]);
    FrameworkSectionItem::updateOrCreate(
      ['section_id'=>$sec32->id,'criteria_id'=>$ct321->id],
      ['max_points'=>10,'unit_points'=>2,'unit_limit'=>5,'right_note'=>'02 đ/hoạt động','sort_order'=>1]
    );

    // ===== Mục 5.3 (trừ điểm)
    $sec5  = FrameworkSection::updateOrCreate(
      ['framework_id'=>$fw->id,'code'=>'5'],
      ['title'=>'Đánh giá ý thức và kết quả phấn đấu (0 đ)','max_points'=>0,'sort_order'=>5]
    );
    $sec53 = FrameworkSection::updateOrCreate(
      ['framework_id'=>$fw->id,'code'=>'5.3'],
      ['title'=>'Trừ điểm (-80 đ)','max_points'=>80,'is_negative'=>true,'parent_id'=>$sec5->id,'sort_order'=>3]
    );
    $ct531A = Criteria::firstOrCreate(['code'=>'CT531A'],['name'=>'Vi phạm quy chế thi bị khiển trách','requires_proof'=>1]);
    FrameworkSectionItem::updateOrCreate(
      ['section_id'=>$sec53->id,'criteria_id'=>$ct531A->id],
      ['max_points'=>10,'sort_order'=>1]
    );
  }
}
