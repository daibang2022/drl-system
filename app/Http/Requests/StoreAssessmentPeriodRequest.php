<?php
// app/Http/Requests/StoreAssessmentPeriodRequest.php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssessmentPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    // app/Http/Requests/StoreAssessmentPeriodRequest.php
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'semester' => 'required|in:1,2,3',
            'academic_year' => [
                'required',
                'string',
                'max:20',
                // Kiểm tra unique: không cho phép trùng academic_year + semester
                \Illuminate\Validation\Rule::unique('assessment_periods')->where(function ($query) {
                    $query->where('academic_year', $this->academic_year)
                        ->where('semester', $this->semester);
                })
            ],
            'framework_id' => 'nullable|integer|exists:criteria_frameworks,id',
            'department_id' => 'nullable|integer|exists:departments,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'required|in:draft,open,closed,not_started',  // Thêm not_started
            'description' => 'nullable|string',
            'confirm_required' => 'boolean',
            'confirm_start' => 'nullable|date',
            'confirm_end' => 'nullable|date|after_or_equal:confirm_start',
        ];
    }


    public function messages(): array
    {
        return [
            'academic_year.unique' => 'Kỳ học này đã tồn tại! Không thể tạo trùng năm học và học kỳ.',
        ];
    }

    public function withValidator($v)
    {
        $v->after(function ($v) {
            $data = $this->all();
            // Kiểm tra nếu 'confirm_required' là true mà không có 'confirm_start' hoặc 'confirm_end'
            if (!empty($data['confirm_required'])) {
                if (empty($data['confirm_start']) || empty($data['confirm_end'])) {
                    $v->errors()->add('confirm_start', 'Bật xác nhận thì phải có confirm_start/confirm_end.');
                }
            }
        });
    }

}
