<?php

// app/Http/Requests/FrameworkRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FrameworkRequest extends FormRequest {
  public function authorize(): bool { return auth()->check(); }
  public function rules(): array {
    return [
      'name' => ['required','string','max:255'],
      'description' => ['nullable','string','max:500'],
      'total_score' => ['required','integer','min:1','max:1000'],
      'academic_year' => ['nullable','string','max:20'],
      'semester' => ['nullable','integer','min:1','max:3'],
      'status' => ['required','in:draft,active,archived'],
    ];
  }
}
