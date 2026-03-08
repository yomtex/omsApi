<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
class ConversationResource extends JsonResource {
    public function toArray($r): array {
        return ['id'=>$this->id,'buyer_id'=>$this->buyer_id,'seller_id'=>$this->seller_id,'product_id'=>$this->product_id,'last_message_at'=>$this->last_message_at,'created_at'=>$this->created_at,
            'buyer'=>$this->whenLoaded('buyer',fn()=>['id'=>$this->buyer->id,'full_name'=>$this->buyer->profile?->full_name,'avatar_url'=>$this->buyer->profile?->avatar_url]),
            'seller'=>$this->whenLoaded('seller',fn()=>['id'=>$this->seller->id,'full_name'=>$this->seller->profile?->full_name,'avatar_url'=>$this->seller->profile?->avatar_url]),
            'product'=>$this->whenLoaded('product',fn()=>$this->product?new ProductResource($this->product):null)];
    }
}
