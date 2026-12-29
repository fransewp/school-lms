<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CbtExamAnswer extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'school_id',
        'attempt_id',
        'question_id',
        'selected_option_id',
        'essay_answer',
        'is_correct',
        'points_awarded',
        'teacher_feedback',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
        'points_awarded' => 'float',
    ];

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(CbtExamAttempt::class, 'attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(CbtQuestion::class, 'question_id');
    }

    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(CbtQuestionOption::class, 'selected_option_id');
    }
}
