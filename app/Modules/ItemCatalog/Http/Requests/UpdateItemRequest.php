<?php

namespace App\Modules\ItemCatalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $item = $this->route('item');

        if (! $user) {
            return false;
        }

        return $user->isAdmin() || ($item && $item->user_id === $user->id);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:3', 'max:150'],
            'category' => ['sometimes', 'required', 'string', 'max:60'],
            'condition' => ['sometimes', Rule::in(['baru', 'bekas_seperti_baru', 'bekas_baik', 'bekas_layak'])],
            'description' => ['sometimes', 'required', 'string', 'min:10', 'max:2000'],
            'price' => ['sometimes', 'required', 'integer', 'min:1000', 'max:100000000'],
            'status' => ['sometimes', Rule::in(['available', 'sold', 'archived'])],
        ];
    }
}
