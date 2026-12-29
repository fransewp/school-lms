<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsAssignmentSubmission extends Model
{
    use BelongsToTenant;

    protected $table = 'lms_assignment_submissions';

    protected $fillable = [
        'school_id',
        'lms_assignment_id',
        'student_id',
        'notes',
        'file_path',
        'file_name',
        'file_mime',
        'file_size',
        'submitted_at',
        'is_late',
        'score',
        'teacher_feedback',
        'graded_by',
        'graded_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'graded_at' => 'datetime',
        'is_late' => 'boolean',
        'score' => 'float',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(LmsAssignment::class, 'lms_assignment_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
