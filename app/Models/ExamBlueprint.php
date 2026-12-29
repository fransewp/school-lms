<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamBlueprint extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'semester_id',
        'standard_link_id',
        'subject_id',
        'teacher_id',
        'title',
        'exam_category',
        'description',
        'indicators',
        'is_published',
    ];

    protected $casts = [
        'indicators' => 'array',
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

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function exams(): HasMany
    {
        return $this->hasMany(CbtExam::class, 'blueprint_id');
    }
}
