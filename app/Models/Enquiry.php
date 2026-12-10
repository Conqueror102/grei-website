<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Enquiry extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['meta' => 'array', 'follow_up_at' => 'datetime', 'lock_version' => 'integer', 'assigned_to' => 'integer', 'notification_sent_at' => 'datetime'];

    public function notes(): HasMany
    {
        return $this->hasMany(EnquiryNote::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
