<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
class ProductQnaResource extends JsonResource {
    public function toArray($r): array {
        return ['id'=>$this->id,'product_id'=>$this->product_id,'question'=>$this->question,'answer'=>$this->answer,'is_ai_generated'=>$this->is_ai_generated,'is_verified_by_seller'=>$this->is_verified_by_seller,'is_approved'=>$this->is_approved,'sort_order'=>$this->sort_order,'created_at'=>$this->created_at];
    }
}
