<?php

// app/Http/Requests/StoreSelfAssessmentDraftRequest.php
namespace App\Http\Requests;

use App\Models\AssessmentPeriod;
use App\Models\Criteria;
use App\Models\CriteriaFrameworkItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSelfAssessmentDraftRequest extends FormRequest
{
    protected ?AssessmentPeriod $period = null;
    protected array $limits = [];        // [criteria_id => max_points]
    protected array $allowedCriteria = []; // criteria ids thuộc framework

    public function authorize(): bool
    {
        // Đoàn viên (đã đăng nhập) được lưu nháp bản thân; kiểm soát chi tiết ở Controller/Policy
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'gpa' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.criteria_id' => ['required', 'integer', 'exists:criteria,id'],
            'items.*.self_score' => ['required', 'integer', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Chưa có dữ liệu tự đánh giá.',
            'items.*.criteria_id.*' => 'Tiêu chí không hợp lệ.',
            'items.*.self_score.*' => 'Điểm tự chấm không hợp lệ.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Lấy kỳ từ route param {period}
        $periodId = (int) $this->route('period');
        $this->period = AssessmentPeriod::with('framework')->find($periodId);

        // Chuẩn hoá items về mảng
        $items = $this->input('items', []);
        if (!is_array($items)) {
            $this->merge(['items' => []]);
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            // 1) Kỳ phải tồn tại
            if (!$this->period) {
                $v->errors()->add('period', 'Kỳ đánh giá không tồn tại.');
                return;
            }

            // 2) Kỳ phải đang mở (tùy yêu cầu: lưu nháp có thể cho phép luôn; nếu muốn nới lỏng, bỏ check này)
            if (!in_array($this->period->status, ['open', 'draft'], true)) {
                $v->errors()->add('period', 'Kỳ đánh giá hiện không mở để lưu nháp.');
                return;
            }

            // 3) Tiêu chí phải thuộc framework của kỳ
            $frameworkId = $this->period->framework_id;
            if (!$frameworkId) {
                $v->errors()->add('period', 'Kỳ chưa gắn khung tiêu chí.');
                return;
            }

            $items = CriteriaFrameworkItem::where('framework_id', $frameworkId)->get(['criteria_id', 'max_points']);
            if ($items->isEmpty()) {
                $v->errors()->add('period', 'Khung tiêu chí chưa được cấu hình.');
                return;
            }

            $this->limits = $items->pluck('max_points', 'criteria_id')->toArray();
            $this->allowedCriteria = array_map('intval', array_keys($this->limits));

            $rows = (array) $this->input('items', []);
            $seen = [];

            foreach ($rows as $idx => $row) {
                $criteriaId = (int) ($row['criteria_id'] ?? 0);
                $score = (int) ($row['self_score'] ?? -1);

                // 3.a) criteria_id phải thuộc framework
                if (!in_array($criteriaId, $this->allowedCriteria, true)) {
                    $v->errors()->add("items.$idx.criteria_id", "Tiêu chí không thuộc khung của kỳ.");
                    continue;
                }

                // 3.b) Điểm phải ≤ max_points của item
                $max = (int) ($this->limits[$criteriaId] ?? 100);
                if ($score < 0 || $score > $max) {
                    $v->errors()->add("items.$idx.self_score", "Điểm tối đa cho tiêu chí này là {$max}.");
                }

                // 3.c) Không trùng tiêu chí
                if (isset($seen[$criteriaId])) {
                    $v->errors()->add("items.$idx.criteria_id", "Tiêu chí bị nhập trùng.");
                } else {
                    $seen[$criteriaId] = true;
                }
            }
        });
    }

    /**
     * Trả về map [criteria_id => max_points] đã tính sẵn
     */
    public function limits(): array
    {
        return $this->limits;
    }

    /**
     * Kỳ đã nạp sẵn
     */
    public function period(): ?AssessmentPeriod
    {
        return $this->period;
    }
}
