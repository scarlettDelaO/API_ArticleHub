<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

class ArticleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,
            'price'       => number_format($this->price, 2),
            'images' => $this->whenLoaded('images', function () {
                return $this->images->map(function ($image) {
                    return [
                        'id' => $image->id,
                        'url' => filter_var($image->url, FILTER_VALIDATE_URL)
                            ? $image->url
                            : URL::to($image->url),
                        'imageable_type' => $image->imageable_type,
                        'imageable_id' => $image->imageable_id,
                        'created_at' => $image->created_at,
                        'updated_at' => $image->updated_at,
                    ];
                });
            }),
            'created_at'  => $this->created_at->toDateTimeString(),
            'updated_at'  => $this->updated_at->toDateTimeString(),
        ];
    }
}
