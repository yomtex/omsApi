<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
class SellerPlanResource extends JsonResource {
    public function toArray($r): array {
        return ['id'=>$this->id,'plan_type'=>$this->plan_type,'max_listings'=>$this->max_listings,'listings_used'=>$this->listings_used,'can_upload_docs'=>$this->can_upload_docs,'featured_listings'=>$this->featured_listings,'is_active'=>$this->is_active,'expires_at'=>$this->expires_at,'listings_remaining'=>max(0,$this->max_listings-$this->listings_used)];
    }
}
