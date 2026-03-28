<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\{Criteria, CriteriaFramework, FrameworkSection, FrameworkSectionItem};
use Illuminate\Support\Facades\DB;

class CriteriaDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // Get or create framework for current year
            $currentYear = now()->year;
            $currentMonth = now()->month;
            $year = $currentMonth >= 8 ? "$currentYear-" . ($currentYear + 1) : (($currentYear - 1) . "-$currentYear");

            $fw = CriteriaFramework::firstOrCreate(
                ['academic_year' => $year, 'semester' => 1],
                ['name' => "Khung DRL $year HK1", 'total_score' => 100, 'status' => 'draft']
            );

            echo "Using framework: {$fw->name} (ID: {$fw->id})\n";

            // Clear existing data for this framework - properly handle foreign keys
            $sectionIds = FrameworkSection::where('framework_id', $fw->id)->pluck('id')->toArray();
            if (!empty($sectionIds)) {
                FrameworkSectionItem::whereIn('section_id', $sectionIds)->delete();
                echo "Deleted " . count($sectionIds) . " section items\n";
            }
            FrameworkSection::where('framework_id', $fw->id)->delete();
            echo "Deleted sections\n";

            // SECTION 1: Đánh giá ý thức tham gia học tập (40đ)
            $section1 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'code' => '1.',
                'title' => 'Đánh giá ý thức tham gia học tập',
                'max_points' => 40,
                'level' => 1,
                'sort_order' => 1,
            ]);

            // 1.1. Kết quả học tập
            $sub11 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'parent_id' => $section1->id,
                'code' => '1.1.',
                'title' => 'Kết quả học tập (tính đến thời điểm đánh giá) (ĐTB: 2.66) (30 đ)',
                'max_points' => 30,
                'level' => 2,
                'sort_order' => 1,
            ]);

            $this->addCriteria($sub11, 'CT111', 'GPA ≥ 3.6', 30);
            $this->addCriteria($sub11, 'CT112', '3.2 ≤ GPA < 3.6', 28);
            $this->addCriteria($sub11, 'CT113', '2.5 ≤ GPA < 3.2', 26);
            $this->addCriteria($sub11, 'CT114', '2.0 ≤ GPA < 2.5', 24);
            $this->addCriteria($sub11, 'CT115', '1.5 ≤ GPA < 2.0', 20);
            $this->addCriteria($sub11, 'CT116', '1.0 ≤ GPA < 1.5', 15);
            $this->addCriteria($sub11, 'CT117', 'GPA < 1.0', 0);

            // 1.2. Tham gia các hoạt động học thuật, nghiệp vụ
            $sub12 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'parent_id' => $section1->id,
                'code' => '1.2.',
                'title' => 'Tham gia các hoạt động học thuật, nghiệp vụ (10 đ)',
                'max_points' => 10,
                'level' => 2,
                'sort_order' => 2,
            ]);

            $this->addCriteria($sub12, 'CT121', 'Tham gia (tổ chức, phục vụ, tham dự) các hoạt động liên quan đến học thuật, nghiệp vụ: hội nghị sinh viên NCKH, hội thi rèn luyện nghiệp vụ, thi ý tưởng khởi nghiệp sáng tạo, thi Olympic, tìm hiểu kiến thức.... (cấp khoa trở lên)', 10);
            $this->addCriteria($sub12, 'CT122', 'Tham gia và có công bố khoa học tại hội nghị khoa học, tham gia thi rèn luyện nghiệp vụ, ý tưởng khởi nghiệp sáng tạo, tìm hiểu kiến thức, Olympic.... (cấp khoa trở lên)', 8);
            $this->addCriteria($sub12, 'CT123', 'Thành viên CLB học thuật: nghiên cứu khoa học, rèn luyện nghiệp vụ, ý tưởng khởi nghiệp....(cấp khoa trở lên)', 4);

            // SECTION 2: Đánh giá ý thức chấp hành nội quy, quy chế, quy định trong nhà trường (20đ)
            $section2 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'code' => '2.',
                'title' => 'Đánh giá ý thức chấp hành nội quy, quy chế, quy định trong nhà trường',
                'max_points' => 20,
                'level' => 1,
                'sort_order' => 2,
            ]);

            // 2.1. Chấp hành các văn bản chỉ đạo
            $sub21 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'parent_id' => $section2->id,
                'code' => '2.1.',
                'title' => 'Chấp hành các văn bản chỉ đạo của các bộ, ban, ngành cấp trên được thực hiện trong Trường (10 đ)',
                'max_points' => 10,
                'level' => 2,
                'sort_order' => 1,
            ]);

            // 2.2. Chấp hành nội quy, quy chế, quy định của Trường
            $sub22 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'parent_id' => $section2->id,
                'code' => '2.2.',
                'title' => 'Chấp hành nội quy, quy chế, quy định của Trường (10 đ)',
                'max_points' => 10,
                'level' => 2,
                'sort_order' => 2,
            ]);

            // SECTION 3: Đánh giá ý thức tham gia các hoạt động chính trị, xã hội, văn hóa, thể thao (20đ)
            $section3 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'code' => '3.',
                'title' => 'Đánh giá ý thức tham gia các hoạt động chính trị, xã hội, văn hóa, thể thao',
                'max_points' => 20,
                'level' => 1,
                'sort_order' => 3,
            ]);

            // 3.1. Tham gia các hoạt động chính trị, xã hội
            $sub31 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'parent_id' => $section3->id,
                'code' => '3.1.',
                'title' => 'Tham gia các hoạt động chính trị, xã hội (14 đ)',
                'max_points' => 14,
                'level' => 2,
                'sort_order' => 1,
            ]);

            $this->addCriteria($sub31, 'CT311', 'Tham gia (tổ chức, phục vụ, tham dự) đầy đủ, có trách nhiệm vào các hoạt động chính trị - xã hội được phân công, triệu tập (phong trào Đoàn, Hội; Tuần sinh hoạt công dân - HSSV; Ngày hội việc làm, ...)', 10);
            $this->addCriteria($sub31, 'CT312', 'Thành viên CLB, đội xung kích, đội tình nguyện (cấp khoa trở lên)', 4);

            // 3.2. Tham gia các hoạt động văn hóa, thể thao
            $sub32 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'parent_id' => $section3->id,
                'code' => '3.2.',
                'title' => 'Tham gia các hoạt động văn hóa, thể thao (14 đ)',
                'max_points' => 14,
                'level' => 2,
                'sort_order' => 2,
            ]);

            $this->addCriteria($sub32, 'CT321', 'Tham gia (tổ chức, phục vụ, tham dự) các sự kiện văn hóa, thể thao do Trường, Khoa, Đoàn, Hội và các đơn vị hợp pháp...tổ chức', 10);
            $this->addCriteria($sub32, 'CT322', 'Tham gia biểu diễn/thi văn hóa, thể thao tại các sự kiện/cuộc thi văn hóa, thể thao (cấp khoa trở lên).', 8);
            $this->addCriteria($sub32, 'CT323', 'Thành viên CLB văn hóa, thể thao (cấp khoa trở lên)', 4);

            // SECTION 4: Đánh giá ý thức công dân trong quan hệ cộng đồng (20đ)
            $section4 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'code' => '4.',
                'title' => 'Đánh giá ý thức công dân trong quan hệ cộng đồng',
                'max_points' => 20,
                'level' => 1,
                'sort_order' => 4,
            ]);

            // 4.1. Chấp hành và tham gia tuyên truyền các chủ trương của Đảng, chính sách, pháp luật của Nhà nước
            $sub41 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'parent_id' => $section4->id,
                'code' => '4.1.',
                'title' => 'Chấp hành và tham gia tuyên truyền các chủ trương của Đảng, chính sách, pháp luật của Nhà nước (14 đ)',
                'max_points' => 14,
                'level' => 2,
                'sort_order' => 1,
            ]);

            $this->addCriteria($sub41, 'CT411', 'Hiểu biết, chấp hành chủ trương, đường lối của Đảng, chính sách, pháp luật của Nhà nước', 12);
            $this->addCriteria($sub41, 'CT412', 'Tham gia (tổ chức, phục vụ, tham dự) các cuộc thi tìm hiểu, các hoạt động tuyên truyền, các đợt học tập về chủ trương, đường lối của Đảng, chính sách, pháp luật của Nhà nước... (cấp khoa trở lên)', 10);

            // 4.2. Tham gia các hoạt động tình nguyện, vì cộng đồng
            $sub42 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'parent_id' => $section4->id,
                'code' => '4.2.',
                'title' => 'Tham gia các hoạt động tình nguyện, vì cộng ích, công tác xã hội, phòng chống tội phạm và các tệ nạn xã hội (14 đ)',
                'max_points' => 14,
                'level' => 2,
                'sort_order' => 2,
            ]);

            $this->addCriteria($sub42, 'CT421', 'Tham gia (tổ chức, phục vụ, tham dự) các hoạt động công ích, công tác xã hội (giữ gìn an ninh trật tự, cảnh quan môi trường, nếp sống văn minh nơi công cộng: hiến máu nhân đạo, giúp đỡ người có hoàn cảnh khó khăn ...)', 14);
            $this->addCriteria($sub42, 'CT422', 'Tham gia (tổ chức, phục vụ, tham dự, thực hiện) các cuộc thi tìm hiểu, các hoạt động tuyên truyền, phòng chống tội phạm, ma túy, các tệ nạn xã hội ...', 10);
            $this->addCriteria($sub42, 'CT423', 'Tham gia (tổ chức, phục vụ, tham dự, thực hiện) các hoạt động quảng bá hình ảnh của Trường, tư vấn tuyển sinh, các hoạt động khảo sát thống tin, ...khi được khoa,Đoàn, Hội trường và các cơ quan có thẩm quyền yêu cầu', 10);

            // SECTION 5: Đánh giá ý thức và kết quả phấn đấu trong học tập, rèn luyện (0đ - có tiêu chí âm)
            $section5 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'code' => '5.',
                'title' => 'Đánh giá ý thức và kết quả phấn đấu trong học tập, rèn luyện',
                'max_points' => 0,
                'level' => 1,
                'sort_order' => 5,
            ]);

            // 5.1. Cộng điểm vào tổng số điểm rèn luyện
            $sub51 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'parent_id' => $section5->id,
                'code' => '5.1.',
                'title' => 'Cộng điểm vào tổng số điểm rèn luyện (30 đ)',
                'max_points' => 30,
                'level' => 2,
                'sort_order' => 1,
            ]);

            $this->addCriteria($sub51, 'CT511', 'Có nỗ lực phấn đấu trong học tập (GPA bằng hoặc cao hơn đợt đánh giá trước; duy trì GPA ≥ 3.2; giảm mức cảnh báo học tập)', 5);
            $this->addCriteria($sub51, 'CT512', 'Đạt chuẩn đầu ra ngoại ngữ', 5);

            // 5.2. Có thành tích đặc biệt khác
            $sub52 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'parent_id' => $section5->id,
                'code' => '5.2.',
                'title' => 'Có thành tích đặc biệt khác (100 đ)',
                'max_points' => 100,
                'level' => 2,
                'sort_order' => 2,
            ]);

            // 5.3. Trừ điểm (âm điểm)
            $sub53 = FrameworkSection::create([
                'framework_id' => $fw->id,
                'parent_id' => $section5->id,
                'code' => '5.3.',
                'title' => 'Trừ điểm (-80 đ)',
                'max_points' => -80,
                'level' => 2,
                'sort_order' => 3,
            ]);

            $this->addCriteria($sub53, 'CT531A', 'Vi phạm quy chế thi bị khiển trách', -10);
            $this->addCriteria($sub53, 'CT531B', 'Vi phạm quy chế thi bị cảnh cáo', -15);
            $this->addCriteria($sub53, 'CT531C', 'Vi phạm quy chế thi bị đình chỉ thi 01 học phần', -20);
            $this->addCriteria($sub53, 'CT531D', 'Bị học hỏi, thi hỏi bị đình chỉ học tập có thời hạn', -30);
            $this->addCriteria($sub53, 'CT532A', 'Không tham dự các hoạt động chính trị - xã hội (phong trào Đoàn, Hội; Tuần sinh hoạt công dân - HSSV; Ngày hội việc làm, ...) khi được triệu tập', -10);
            $this->addCriteria($sub53, 'CT532B', 'Vi phạm quy định nơi cư trú/nơi quy ký túc xá...', -10);
            $this->addCriteria($sub53, 'CT532C', 'Không tham gia bảo hiểm y tế bắt buộc', -10);
            $this->addCriteria($sub53, 'CT532D', 'Không đóng học phí, lệ phí đúng theo quy định', -10);
            $this->addCriteria($sub53, 'CT532E', 'Để phương tiện giao thông không đúng nơi quy định trong Trường bị lập biên bản', -10);
            $this->addCriteria($sub53, 'CT532F', 'Vi phạm các quy định về trật tự an toàn giao thông khi tham gia giao thông', -10);
            $this->addCriteria($sub53, 'CT532G', 'Vi phạm các quy định về ăn ninh, an toàn thông tin trên không gian mạng', -10);
            $this->addCriteria($sub53, 'CT532H', 'Bị kỷ luật ở mức khiển trách', -10);
            $this->addCriteria($sub53, 'CT532I', 'Bị kỷ luật ở mức cảnh cáo', -15);
            $this->addCriteria($sub53, 'CT532J', 'Bị kỷ luật ở mức đình chỉ học tập có thời hạn', -30);
            $this->addCriteria($sub53, 'CT532K', 'Các vi phạm bị xử lý hình sự', -50);
            $this->addCriteria($sub53, 'CT532L', 'Tham gia đánh giá ĐRL trễ', -10);
        });
    }

    private function addCriteria($section, $code, $name, $maxPoints)
    {
        $criteria = Criteria::firstOrCreate(
            ['code' => $code],
            [
                'name' => $name,
                'requires_proof' => false,
                'status' => 'active',
            ]
        );

        FrameworkSectionItem::updateOrCreate(
            [
                'section_id' => $section->id,
                'criteria_id' => $criteria->id,
            ],
            [
                'max_points' => $maxPoints,
                'sort_order' => 0,
            ]
        );
    }
}
