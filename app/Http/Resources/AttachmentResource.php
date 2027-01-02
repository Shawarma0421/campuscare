<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class AttachmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'filename'   => $this->filename,
            'file_type'  => $this->file_type,
            'file_size'  => $this->file_size,
            // Files live in storage/app/private (not public); this link expires after 30 minutes
            'url'        => Storage::disk('local')->temporaryUrl($this->filepath, now()->addMinutes(30)),
            'created_at' => $this->created_at,
        ];
    }
}