<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource {
    public function toArray($r): array {
        return [
            'id'                => $this->id,
            'amount'            => $this->amount,
            'status'            => $this->status,
            'payment_reference' => $this->payment_reference,
            'created_at'        => $this->created_at,
            'product'           => $this->whenLoaded('product', fn () => new ProductResource($this->product)),
            'buyer'             => $this->whenLoaded('buyer', fn () => ['id'=>$this->buyer->id,'full_name'=>$this->buyer->profile?->full_name]),
            'seller'            => $this->whenLoaded('seller', fn () => ['id'=>$this->seller->id,'full_name'=>$this->seller->profile?->full_name]),
        ];
    }
}
