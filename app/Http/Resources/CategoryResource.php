<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource {
   public function toArray($r): array {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'slug'           => $this->slug,
            'icon'           => $this->icon,
            'description'    => $this->description,
            'subcategories'  => $this->subcategories ?? [],
            'sort_order'     => $this->sort_order,
            'is_active'      => $this->is_active,
            'product_count'  => $this->product_count ?? 0,  // <- add this
        ];
    }
}
