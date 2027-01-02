<?php

namespace App\Models;

use App\Notifications\VisitChanged;
use App\Notifications\VisitPush;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Visit extends Model
{
    use SoftDeletes;

    // how close the inspector must be to the business to start the visit
    public const START_RADIUS_METERS = 50;

    protected $primaryKey = 'visit_id';
    protected $fillable = ['visit_date', 'status', 'risk_level', 'notes', 'tax_number', 'employee_no', 'supervisor_no'];
    protected $hidden = ['start_location'];

    // Adds the start point as two numbers. Both are null before the visit is started.
    public function scopeWithStartPoint(Builder $query): Builder
    {
        return $query->select('visits.*')->selectRaw(
            'ST_Y(start_location::geometry) as latitude, ST_X(start_location::geometry) as longitude'
        );
    }

    // start_radius_meters: the app draws it on the map
    public function getStartRadiusMetersAttribute(): int
    {
        return self::START_RADIUS_METERS;
    }

    // The supervisor and the inspector of this visit get the notification,
    // except the one who made the change.
    // Call it inside the same transaction as the change, so one is never saved without the other
    public function notifyPeople(string $change, User $changedBy): void
    {
        $employeeNumbers = [$this->supervisor_no, $this->employee_no];
        $userIds = Employee::whereIn('employee_no', $employeeNumbers)->select('user_id');

        $people = User::whereIn('id', $userIds)
            ->where('id', '!=', $changedBy->id)
            ->get();

        foreach ($people as $person) {
            $person->notify(new VisitChanged($this, $change, $changedBy));

            // only the inspector gets a push on the phone
            if ($person->role === 'inspector') {
                $person->notify(new VisitPush($this->visit_id, $this->status, $change));
            }
        }
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'tax_number', 'tax_number');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_no', 'employee_no');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_no', 'employee_no');
    }

    public function report(): HasOne
    {
        return $this->hasOne(Report::class, 'visit_id', 'visit_id');
    }

    // this visit's questions and answers, in the order they are shown
    public function questions(): HasMany
    {
        return $this->hasMany(VisitQuestion::class, 'visit_id', 'visit_id')->orderBy('position');
    }

    // Gives the visit its own copy of the questions of the business's activity type
    public function copyTemplateQuestions(): void
    {
        $questions = Question::where('activity_type_id', $this->business()->value('activity_type_id'))
            ->where('is_active', true)
            ->orderBy('position')
            ->orderBy('question_id') // the same order as the template, also when two positions are equal
            ->get();

        $copies = [];
        foreach ($questions as $question) {
            $copies[] = [
                'visit_id' => $this->visit_id,
                'question_id' => $question->question_id,
                'text' => $question->text,
                'type' => $question->type,
                'options' => $question->getRawOriginal('options'), // already JSON text, as the column needs
                'is_required' => $question->is_required,
                'position' => $question->position,
                'created_at' => now(), // insert() does not fill the timestamps
                'updated_at' => now(),
            ];
        }

        VisitQuestion::insert($copies); // one query for all of them
    }

    // Call it after the visit moves to another business. The questions the supervisor wrote stay
    public function replaceTemplateQuestions(): void
    {
        // compare with the questions themselves: the old business may have changed its activity type since the copy
        $copiedQuestion = $this->questions()->whereNotNull('question_id')->first();
        $oldActivityType = $copiedQuestion?->question->activity_type_id;
        $newActivityType = $this->business()->value('activity_type_id');

        if ($oldActivityType === $newActivityType) {
            return;
        }

        $this->questions()->whereNotNull('question_id')->delete();
        $this->copyTemplateQuestions();
    }

    /**
     * Admin sees every visit. A supervisor sees visits he owns (visits.supervisor_no),
     * before an inspector is assigned and after an inspector moves to another supervisor.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->role === 'admin') {
            return $query;
        }

        $employee = $user->employee;
        abort_if(! $employee, 403, 'This account has no employee record');

        return $query->where('supervisor_no', $employee->employee_no);
    }
}
