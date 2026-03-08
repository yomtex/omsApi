<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'         => $this->id,
            'email'      => $this->email,
            'full_name'  => $this->full_name,
            'user_type'  => $this->user_type,
            'created_at' => $this->created_at,
            'profile'    => $this->whenLoaded('profile', fn () => new ProfileResource($this->profile)),
            'kyc'        => $this->whenLoaded('kycVerification', fn () => new KycResource($this->kycVerification)),
            'seller_plan'=> $this->whenLoaded('sellerPlan', fn () => new SellerPlanResource($this->sellerPlan)),
            'roles'      => $this->whenLoaded('roles', fn () => $this->roles->pluck('role')),
            'is_admin' => $this->whenLoaded(
                'roles',
                fn () => $this->roles->contains('role', 'admin'),  // roles already loaded → check collection
                fn () => $this->isAdmin(),                          // roles not loaded → hits DB
            ),
        ];
    }
}
