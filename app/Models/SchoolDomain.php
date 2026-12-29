<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolDomain extends Model
{
    protected $fillable = [
        'school_id',
        'domain',
        'is_primary',
        'is_custom',
        'verified_at',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_custom' => 'boolean',
        'verified_at' => 'datetime',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class, 'school_id');
    }
}
