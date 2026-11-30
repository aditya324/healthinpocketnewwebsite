<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BestSellingPackageResource extends JsonResource
{
    /**
     * @return array{
     *     uuid: string,
     *     name: string,
     *     slug: string,
     *     short_description: ?string,
     *     price: string,
     *     compare_price: ?string,
     *     price_suffix: ?string,
     *     billing_type: ?string,
     *     rating: string,
     *     review_count: int,
     *     image_url: ?string,
     *     url: string,
     *     category: ?array{name: string, slug: string}
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'price' => $this->price,
            'compare_price' => $this->compare_price,
            'price_suffix' => $this->price_suffix,
            'billing_type' => $this->billing_type,
            'rating' => $this->rating,
            'review_count' => $this->review_count,
            'image_url' => $this->image ? asset('assets/services/'.$this->image) : null,
            'url' => route('services.show', $this->resource),
            'category' => $this->category === null ? null : [
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ],
        ];
    }
}
