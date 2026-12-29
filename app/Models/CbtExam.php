<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CbtExam extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'semester_id',
        'standard_link_id',
        'subject_id',
        'blueprint_id',
        'teacher_id',
        'title',
        'type',
        'instructions',
        'duration_minutes',
        'passing_score',
        'max_attempts',
        'shuffle_questions',
        'shuffle_options',
        'show_result_immediately',
        'starts_at',
        'ends_at',
        'is_published',
    ];

    protected $casts = [
        'passing_score' => 'float',
        'shuffle_questions' => 'boolean',
        'shuffle_options' => 'boolean',
        'show_result_immediately' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_published' => 'boolean',
    ];

    public function standardLink(): BelongsTo
    {
        return $this->belongsTo(StandardLink::class, 'standard_link_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function blueprint(): BelongsTo
    {
        return $this->belongsTo(ExamBlueprint::class, 'blueprint_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(CbtQuestion::class, 'cbt_exam_id')->orderBy('order_no');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(CbtExamAttempt::class, 'cbt_exam_id');
    }

    public function isAvailableNow(): bool
    {
        if (! $this->is_published) {
            return false;
        }

        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }

        return true;
    }
}
