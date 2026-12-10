<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeddingInvitation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'sections' => 'array',
            'blocks' => 'array',
            'design_settings' => 'array',
            'template_snapshot' => 'array',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(InvitationTemplate::class, 'template_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(InvitationRecipient::class, 'wedding_invitation_id');
    }

    public function getUrlAttribute(): string
    {
        return url('/i/'.$this->slug);
    }
}
