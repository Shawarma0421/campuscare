<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DepartmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'name'      => $this->name,
            'email'     => $this->email,
            'sla_hours' => $this->sla_hours,
            'head'      => $this->whenLoaded('head', fn () => $this->head?->only(['id', 'name'])),
            // Only included for staff/admin with ?with_staff=1 (used by the "assign issue" dropdown)
            'staff'     => $this->whenLoaded('users', fn () => $this->users->map->only(['id', 'name'])),
        ];
    }
}