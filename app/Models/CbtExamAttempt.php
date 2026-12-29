<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CbtExamAttempt extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'school_id',
        'cbt_exam_id',
        'student_id',
        'attempt_number',
        'status',
        'started_at',
        'expires_at',
        'submitted_at',
        'total_points',
        'earned_points',
        'score',
        'submission_token',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
        'submitted_at' => 'datetime',
        'total_points' => 'float',
        'earned_points' => 'float',
        'score' => 'float',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(CbtExam::class, 'cbt_exam_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(CbtExamAnswer::class, 'attempt_id');
    }

    public function isExpired(): bool
    {
        return now()->greaterThanOrEqualTo($this->expires_at);
    }

    public function remainingSeconds(): int
    {
        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }
}
