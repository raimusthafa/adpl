<?php

namespace App\Modules\ItemCatalog\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Typed API Resource for Item entities.
 *
 * Ensures Dedoc Scramble generates precise OpenAPI 3.1.0 schemas (Maintainability trade-off mitigation).
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $slug
 * @property string $category
 * @property string $condition
 * @property string $description
 * @property int $price
 * @property string|null $photo_path
 * @property string $status
 */
class ItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'user_id' => (int) $this->user_id,
            'name' => (string) $this->name,
            'slug' => (string) $this->slug,
            'category' => (string) $this->category,
            'condition' => (string) $this->condition,
            'description' => (string) $this->description,
            'price' => (int) $this->price,
            'photo_path' => $this->photo_path,
            'status' => (string) $this->status,
            'seller' => $this->whenLoaded('seller', fn () => [
                'id' => (int) $this->seller->id,
                'name' => (string) $this->seller->name,
                'nim' => $this->seller->nim,
                'reputation_badge' => (string) $this->seller->reputation_badge,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
