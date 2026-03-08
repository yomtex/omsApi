<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
class SellerVerificationResource extends JsonResource {
    public function toArray($r): array {
        return ['id'=>$this->id,'user_id'=>$this->user_id,'phone_verified'=>$this->phone_verified,'email_verified'=>$this->email_verified,'id_verified'=>$this->id_verified,'business_verified'=>$this->business_verified,'total_sales'=>$this->total_sales,'trust_score'=>$this->trust_score,'verification_level'=>$this->verification_level,'badges'=>$this->badges??[],'verified_at'=>$this->verified_at];
    }
}
