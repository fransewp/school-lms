<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CbtQuestion extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'school_id',
        'cbt_exam_id',
        'question_type',
        'question_text',
        'image_path',
        'explanation',
        'points',
        'order_no',
    ];

    protected $casts = [
        'points' => 'float',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(CbtExam::class, 'cbt_exam_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(CbtQuestionOption::class, 'cbt_question_id')->orderBy('order_no');
    }
}
