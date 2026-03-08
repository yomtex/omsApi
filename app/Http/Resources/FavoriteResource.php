<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
class FavoriteResource extends JsonResource {
    public function toArray($r): array {
        return ['id'=>$this->id,'user_id'=>$this->user_id,'product_id'=>$this->product_id,'created_at'=>$this->created_at,
            'product'=>$this->whenLoaded('product',fn()=>new ProductResource($this->product))];
    }
}
