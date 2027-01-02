<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'email'      => $this->email,
            'role'       => $this->role,
            'status'     => $this->status,
            'phone'      => $this->phone,
            'department' => $this->whenLoaded('department', fn () => $this->department?->only(['id', 'name'])),
            'created_at' => $this->created_at,
        ];
    }
}