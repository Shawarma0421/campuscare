<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'name'             => $this->name,
            'description'      => $this->description,
            'icon'             => $this->icon,
            'color_code'       => $this->color_code,
            'default_priority' => $this->default_priority,
            'is_active'        => $this->is_active,
        ];
    }
}