<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;

class KycResource extends JsonResource {
    public function toArray($r): array {
        return ['id'=>$this->id,'user_id'=>$this->user_id,'email_verified'=>$this->email_verified,'phone_verified'=>$this->phone_verified,'phone_number'=>$this->phone_number,'id_type'=>$this->id_type,'id_number'=>$this->id_number,'id_verification_status'=>$this->id_verification_status,'id_document_url'=>$this->id_document_url,'selfie_url'=>$this->selfie_url,'address_proof_url'=>$this->address_proof_url,'kyc_level'=>$this->kyc_level,'id_verified_at'=>$this->id_verified_at,'id_rejected_reason'=>$this->id_rejected_reason,'updated_at'=>$this->updated_at];
    }
}
