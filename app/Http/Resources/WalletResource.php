<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletResource extends JsonResource {
    public function toArray($r): array {
        return ['id'=>$this->id,'user_id'=>$this->user_id,'balance'=>$this->balance,'currency'=>$this->currency,'is_frozen'=>$this->is_frozen,'updated_at'=>$this->updated_at];
    }
}
