<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesQuestions;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// The questions of one visit. They can be changed only before the inspector starts it.
// question_id is null when the supervisor wrote the question for this visit only.
class VisitQuestionController extends Controller
{
    use ValidatesQuestions;

    public function index(Request $request, int $visit)
    {
        $visit = Visit::visibleTo($request->user())->findOrFail($visit);

        // questions() is ordered by position. visit_question_id decides when two positions are equal
        $questions = $visit->questions()->orderBy('visit_question_id')->paginate(50);

        return response()->json($questions);
    }

    public function store(Request $request, int $visit)
    {
        $question = DB::transaction(function () use ($request, $visit) {
            $visit = $this->lockVisitBeforeStart($request, $visit);
            $data = $this->validateNewQuestion($request);

            return $visit->questions()->create($data);
        });

        // read it again, so question_id, answer and answered_at are in the response
        return response()->json($question->refresh(), 201);
    }

    public function update(Request $request, int $visit, int $visitQuestion)
    {
        $question = DB::transaction(function () use ($request, $visit, $visitQuestion) {
            $visit = $this->lockVisitBeforeStart($request, $visit);
            $question = $visit->questions()->findOrFail($visitQuestion);

            if ($question->question_id === null) {
                $data = $this->validateQuestionEdit($request, $question->type);
            } else {
                // from the template: only its text and its place can change
                $data = $request->validate([
                    'text' => 'sometimes|required|string|max:1000',
                    'position' => 'sometimes|required|integer|between:1,1000',
                    'type' => 'missing',
                    'options' => 'missing',
                    'is_required' => 'missing',
                ]);
            }

            $question->update($data);

            return $question;
        });

        return response()->json($question);
    }

    public function destroy(Request $request, int $visit, int $visitQuestion)
    {
        DB::transaction(function () use ($request, $visit, $visitQuestion) {
            $visit = $this->lockVisitBeforeStart($request, $visit);
            $question = $visit->questions()->findOrFail($visitQuestion);

            $isFromTemplate = $question->question_id !== null;
            abort_if($isFromTemplate && $question->is_required, 409, 'A required template question cannot be deleted');

            $question->delete();
        });

        return response()->json(null, 204);
    }

    // Call it inside a transaction: the visit stays locked until the end,
    // so the inspector cannot start it while its questions are changing
    private function lockVisitBeforeStart(Request $request, int $visit): Visit
    {
        $visit = Visit::visibleTo($request->user())->lockForUpdate()->findOrFail($visit);
        $isBeforeStart = in_array($visit->status, ['scheduled', 'assigned']);
        abort_unless($isBeforeStart, 409, 'The questions of this visit can no longer be changed');

        return $visit;
    }
}
