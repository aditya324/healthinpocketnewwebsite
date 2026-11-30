<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    /**
     * @return array{
     *     uuid: string,
     *     name: string,
     *     slug: string,
     *     tagline: ?string,
     *     image_url: ?string,
     *     show_in_nav: bool,
     *     show_on_home: bool,
     *     sort_order: int,
     *     parent: ?array{name: string, slug: string}
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'slug' => $this->slug,
            'tagline' => $this->tagline,
            'image_url' => $this->image ? asset('assets/categories/'.$this->image) : null,
            'show_in_nav' => $this->show_in_nav,
            'show_on_home' => $this->show_on_home,
            'sort_order' => $this->sort_order,
            'parent' => $this->parent === null ? null : [
                'name' => $this->parent->name,
                'slug' => $this->parent->slug,
            ],
        ];
    }
}
