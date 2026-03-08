<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
class ProductDocumentResource extends JsonResource {
    public function toArray($r): array {
        return ['id'=>$this->id,'product_id'=>$this->product_id,'document_name'=>$this->document_name,'document_type'=>$this->document_type,'document_url'=>$this->document_url,'is_verified'=>$this->is_verified,'verified_at'=>$this->verified_at,'created_at'=>$this->created_at];
    }
}
