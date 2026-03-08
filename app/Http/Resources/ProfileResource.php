<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource {
    public function toArray($request): array {
        return [
            'id'               => $this->id,
            'user_id'          => $this->user_id,
            'full_name'        => $this->full_name,
            'avatar_url'       => $this->avatar_url,
            'phone'            => $this->phone,
            'location'         => $this->location,
            'is_seller'        => $this->is_seller,
            'user_type'        => $this->user_type,
            'is_suspended'     => $this->is_suspended,
            'is_blocked'       => $this->is_blocked,
            'suspended_reason' => $this->when($this->is_suspended, $this->suspended_reason),
            'created_at'       => $this->created_at,
        ];
    }
}
