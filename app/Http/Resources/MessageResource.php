<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
class MessageResource extends JsonResource {
    public function toArray($r): array {
        return ['id'=>$this->id,'conversation_id'=>$this->conversation_id,'sender_id'=>$this->sender_id,'content'=>$this->content,'read_at'=>$this->read_at,'created_at'=>$this->created_at,
            'sender'=>$this->whenLoaded('sender',fn()=>['id'=>$this->sender->id,'full_name'=>$this->sender->profile?->full_name,'avatar_url'=>$this->sender->profile?->avatar_url])];
    }
}
