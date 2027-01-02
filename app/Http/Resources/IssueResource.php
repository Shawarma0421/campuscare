<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IssueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'priority'    => $this->priority,
            'status'      => $this->status,
            'location'    => [
                'building' => $this->location_building,
                'floor'    => $this->location_floor,
                'room'     => $this->location_room,
            ],
            'category'    => $this->whenLoaded('category', fn () => $this->category?->only(['id', 'name', 'icon', 'color_code'])),
            'reporter'    => $this->whenLoaded('reporter', fn () => $this->reporter?->only(['id', 'name'])),
            'assignee'    => $this->whenLoaded('assignee', fn () => $this->assignee?->only(['id', 'name'])),
            'department'  => $this->whenLoaded('department', fn () => $this->department?->only(['id', 'name'])),
            'attachments' => AttachmentResource::collection($this->whenLoaded('attachments')),
            'history'     => $this->whenLoaded('history', fn () => $this->history->map(fn ($h) => [
                'old_status' => $h->old_status,
                'new_status' => $h->new_status,
                'note'       => $h->note,
                'changed_by' => $h->changedBy?->only(['id', 'name']),
                'created_at' => $h->created_at,
            ])),
            // Tells the Vue frontend which buttons to show for the logged-in user
            'can'         => [
                'update'        => (bool) $user?->can('update', $this->resource),
                'update_status' => (bool) $user?->can('updateStatus', $this->resource),
                'assign'        => (bool) $user?->can('assign', $this->resource),
                'delete'        => (bool) $user?->can('delete', $this->resource),
            ],
            'resolved_at' => $this->resolved_at,
            'created_at'  => $this->created_at,
            'updated_at'  => $this->updated_at,
        ];
    }
}