<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvitationTemplate extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['schema' => 'array', 'is_premium' => 'boolean', 'is_published' => 'boolean'];
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(WeddingInvitation::class, 'template_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(TemplateRevision::class, 'template_id')->latest();
    }
}
