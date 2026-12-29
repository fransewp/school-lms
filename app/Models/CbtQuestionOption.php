<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CbtQuestionOption extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'school_id',
        'cbt_question_id',
        'label',
        'option_text',
        'is_correct',
        'order_no',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    protected $hidden = ['is_correct'];

    public function question(): BelongsTo
    {
        return $this->belongsTo(CbtQuestion::class, 'cbt_question_id');
    }
}
