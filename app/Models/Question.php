<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// The template: a question that every new visit of this activity type gets a copy of
class Question extends Model
{
    protected $primaryKey = 'question_id';
    protected $fillable = ['activity_type_id', 'text', 'type', 'options', 'is_required', 'position', 'is_active'];
    protected $casts = [
        'options' => 'array',
        'is_required' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function activityType(): BelongsTo
    {
        return $this->belongsTo(ActivityType::class, 'activity_type_id', 'activity_type_id');
    }

    public function visitQuestions(): HasMany
    {
        return $this->hasMany(VisitQuestion::class, 'question_id', 'question_id');
    }
}
