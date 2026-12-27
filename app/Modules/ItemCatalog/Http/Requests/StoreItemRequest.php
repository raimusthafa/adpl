<?php

namespace App\Modules\ItemCatalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'category' => ['required', 'string', 'max:60'],
            'condition' => ['nullable', Rule::in(['baru', 'bekas_seperti_baru', 'bekas_baik', 'bekas_layak'])],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'price' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'photo_path' => ['nullable', 'string', 'max:255'],
        ];
    }
}
