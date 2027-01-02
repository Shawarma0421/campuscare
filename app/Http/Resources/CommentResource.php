<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'is_internal' => $this->is_internal,
            'is_hidden' => $this->hidden_at !== null, // only admins ever receive hidden comments
            'user' => $this->whenLoaded('user', fn () => $this->user?->only(['id', 'name', 'role'])),
            'can' => [
                'delete' => (bool) $request->user()?->can('delete', $this->resource),
            ],
            'created_at' => $this->created_at,
        ];
    }
}
