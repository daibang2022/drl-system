<?php

// app/Http/Requests/ActivateDepartmentRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ActivateDepartmentRequest extends FormRequest
{
    public function authorize(): bool {
        $deptId = (int) $this->route('department');
        return $this->user()->can('activate-period', $deptId);
    }
    public function rules(): array {
        return [
          'is_active'        => 'required|boolean',
          'local_start_date' => 'nullable|date',
          'local_end_date'   => 'nullable|date|after_or_equal:local_start_date',
        ];
    }
}
