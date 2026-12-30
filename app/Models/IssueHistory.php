<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IssueHistory extends Model
{
    protected $table = 'issue_history'; // Laravel would guess "issue_histories"

    const UPDATED_AT = null;

    protected $fillable = [
        'issue_id',
        'changed_by',
        'old_status',
        'new_status',
        'note',
    ];

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
