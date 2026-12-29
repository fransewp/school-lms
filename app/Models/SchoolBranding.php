<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolBranding extends Model
{
    protected $fillable = [
        'school_id',
        'portal_title',
        'school_logo',
        'favicon',
        'primary_color',
        'secondary_color',
        'login_background',
        'welcome_message',
        'description',
        'address',
        'phone',
        'email',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    public function safePrimaryColor(): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', (string) $this->primary_color)
            ? $this->primary_color
            : '#2563eb';
    }

    public function safeSecondaryColor(): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', (string) $this->secondary_color)
            ? $this->secondary_color
            : '#0f172a';
    }
}
