<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource {
    public function toArray($request): array {
        return [
            'id'              => $this->id,
            'title'           => $this->title,
            'description'     => $this->description,
            'category'        => $this->category,
            'subcategory'     => $this->subcategory,
            'price'           => $this->price,
            'condition'       => $this->condition,
            'location'        => $this->location,
            'images'          => $this->images ?? [],
            'features'        => $this->features ?? [],
            'status'          => $this->status,
            'approval_status' => $this->approval_status,
            'views'           => $this->views,
            'rejection_reason'=> $this->when($this->approval_status === 'rejected', $this->rejection_reason),
            'approved_at'     => $this->approved_at,
            'created_at'      => $this->created_at,
            'updated_at'      => $this->updated_at,
            'seller'          => $this->whenLoaded('seller', fn () => [
                'id'           => $this->seller->id,
                'full_name'    => $this->seller->profile?->full_name,
                'avatar_url'   => $this->seller->profile?->avatar_url,
                'location'     => $this->seller->profile?->location,
                'trust_score'  => $this->seller->sellerVerification?->trust_score,
                'badges'       => $this->seller->sellerVerification?->badges ?? [],
                'verified_level' => $this->seller->sellerVerification?->verification_level,
            ]),
        ];
    }
}
