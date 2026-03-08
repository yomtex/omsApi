<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;

class SellerReviewResource extends JsonResource {
    public function toArray($r): array {
        return ['id'=>$this->id,'seller_id'=>$this->seller_id,'rating'=>$this->rating,'review_text'=>$this->review_text,'created_at'=>$this->created_at,
            'reviewer'=>$this->whenLoaded('reviewer',fn()=>['id'=>$this->reviewer->id,'full_name'=>$this->reviewer->profile?->full_name])];
    }
}
