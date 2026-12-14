<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WhatsappMessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lead_id' => $this->lead_id,
            'lead' => $this->when($this->relationLoaded('lead'), [
                'id' => $this->lead?->id,
                'full_name' => $this->lead?->full_name,
                'phone' => $this->lead?->phone,
            ]),
            'user_id' => $this->user_id,
            'user' => $this->when($this->relationLoaded('user'), [
                'id' => $this->user?->id,
                'name' => $this->user?->name,
            ]),
            'message_type' => $this->message_type,
            'template_name' => $this->template_name,
            'variables' => $this->variables,
            'message_content' => $this->message_content,
            'media_url' => $this->media_url,
            'status' => $this->status,
            'delivery_status' => $this->delivery_status,
            'delivered_at' => $this->delivered_at?->format('Y-m-d H:i:s'),
            'read_at' => $this->read_at?->format('Y-m-d H:i:s'),
            'external_message_id' => $this->external_message_id,
            'error_message' => $this->error_message,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
