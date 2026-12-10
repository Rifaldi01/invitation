<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvitationRecipient extends Model
{
    protected $fillable = [
        'wedding_invitation_id',
        'name',
        'token',
    ];

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(WeddingInvitation::class, 'wedding_invitation_id');
    }

    public function getUrlAttribute(): string
    {
        return route('invitation.guest', [
            'slug' => $this->invitation->slug,
            'token' => $this->token,
        ]);
    }
}
