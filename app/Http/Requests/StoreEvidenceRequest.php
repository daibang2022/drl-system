// app/Http/Requests/StoreEvidenceRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEvidenceRequest extends FormRequest
{
    public function authorize(): bool { return auth()->check(); }

    public function rules(): array {
        return [
            'file' => ['required','file','max:10240'], // 10MB
            'description' => ['nullable','string','max:1000'],
            'is_primary' => ['nullable','boolean'],
        ];
    }
}
