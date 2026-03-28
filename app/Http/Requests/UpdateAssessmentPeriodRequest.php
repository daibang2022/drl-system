<?php
// app/Http/Requests/UpdateAssessmentPeriodRequest.php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateAssessmentPeriodRequest extends StoreAssessmentPeriodRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        // Override academic_year validation để ignore record hiện tại
        $rules['academic_year'] = [
            'required',
            'string',
            'max:20',
            // Kiểm tra unique nhưng ignore ID hiện tại
            Rule::unique('assessment_periods')->where(function ($query) {
                $query->where('academic_year', $this->academic_year)
                    ->where('semester', $this->semester);
            })->ignore($this->route('period')->id)
        ];

        return $rules;
    }
}