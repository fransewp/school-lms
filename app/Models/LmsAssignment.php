<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsAssignment extends Model
{
    use BelongsToTenant;

    protected $table = 'lms_assignments';

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'standard_link_id',
        'subject_id',
        'teacher_id',
        'title',
        'description',
        'attachment_path',
        'attachment_name',
        'due_at',
        'max_score',
        'is_published',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'max_score' => 'float',
        'is_published' => 'boolean',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function standardLink(): BelongsTo
    {
        return $this->belongsTo(StandardLink::class, 'standard_link_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(LmsAssignmentSubmission::class, 'lms_assignment_id');
    }

    public function isPastDue(): bool
    {
        return $this->due_at !== null && now()->gt($this->due_at);
    }
}
