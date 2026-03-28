<?php

// app/Http/Requests/FrameworkItemRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FrameworkItemRequest extends FormRequest {
  public function authorize(): bool { return auth()->check(); }
  public function rules(): array {
    return [
      'criteria_id' => ['required','integer','exists:criteria,id'],
      'max_points'  => ['required','integer','min:0','max:100'],
      'sort_order'  => ['nullable','integer','min:0','max:10000'],
      'unit_points' => ['nullable','integer','min:1','max:100'],
      'unit_limit'  => ['nullable','integer','min:1','max:100'],
      'right_note'  => ['nullable','string','max:255'],
    ];
  }
}

