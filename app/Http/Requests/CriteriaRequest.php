<?php

// app/Http/Requests/CriteriaRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CriteriaRequest extends FormRequest {
  public function authorize(): bool { return auth()->check(); }
  public function rules(): array {
    $id = $this->route('criteria')?->id ?? null;
    return [
      'code' => ['required','string','max:20','unique:criteria,code,'.($id ?? 'NULL').',id'],
      'name' => ['required','string','max:500'],
      'category' => ['nullable','string','max:10'],
      'requires_proof' => ['boolean'],
      'status' => ['required','in:active,inactive'],
      'is_automatic' => ['boolean'],
      'auto_method' => ['nullable','string','max:50'],
      'auto_config' => ['nullable','array'],
      'auto_max_points' => ['nullable','integer','min:0','max:100'],
      'sort_order' => ['nullable','integer','min:0','max:10000'],
    ];
  }
}
