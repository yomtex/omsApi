<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletTransactionResource extends JsonResource {
    public function toArray($r): array {
        return ['id'=>$this->id,'type'=>$this->type,'amount'=>$this->amount,'balance_before'=>$this->balance_before,'balance_after'=>$this->balance_after,'description'=>$this->description,'reference'=>$this->reference,'status'=>$this->status,'created_at'=>$this->created_at];
    }
}
