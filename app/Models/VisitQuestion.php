<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// A question of one visit, with the inspector's answer
class VisitQuestion extends Model
{
    protected $primaryKey = 'visit_question_id';
    protected $fillable = ['visit_id', 'question_id', 'text', 'type', 'options', 'is_required', 'position', 'answer', 'answered_at'];
    protected $casts = [
        'options' => 'array',
        'is_required' => 'boolean',
        'answered_at' => 'datetime',
    ];

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'visit_id', 'visit_id');
    }

    // null when the supervisor wrote the question for this visit only
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'question_id', 'question_id');
    }
}
