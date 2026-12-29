<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradeCategory extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'standard_link_id',
        'subject_id',
        'name',
        'weight',
        'max_score',
        'order_no',
        'created_by',
    ];

    protected $casts = [
        'weight' => 'float',
        'max_score' => 'float',
    ];

    public function standardLink(): BelongsTo
    {
        return $this->belongsTo(StandardLink::class, 'standard_link_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(StudentGrade::class, 'grade_category_id');
    }
}
