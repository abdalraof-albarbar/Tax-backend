<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FindsInspectorEmployee;
use App\Models\VisitQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Flutter: the inspector reads the questions of their own visit and answers them.
class InspectorQuestionAnswerController extends Controller
{
    use FindsInspectorEmployee;

    public function index(Request $request, int $visit)
    {
        $visit = $this->employee($request)->visits()->findOrFail($visit);

        // questions() is ordered by position. visit_question_id decides when two positions are equal
        $questions = $visit->questions()->orderBy('visit_question_id')->paginate(50);

        return response()->json($questions);
    }

    // All the answers come in one request. If one of them is wrong, none is saved.
    // A question that is not sent keeps the answer it has.
    public function saveAnswers(Request $request, int $visit)
    {
        DB::transaction(function () use ($request, $visit) {
            // the visit stays locked until the end, so a cancel at the same moment waits
            $visit = $this->employee($request)->visits()->lockForUpdate()->findOrFail($visit);
            abort_if($visit->status !== 'started', 409, 'This visit is not started');

            $questions = $visit->questions()->get()->keyBy('visit_question_id');

            // first: every id is a question of this visit, and it is sent once
            $request->validate([
                'answers' => 'required|list|max:200',
                'answers.*.visit_question_id' => ['required', 'integer', 'distinct', Rule::in($questions->keys())],
            ]);

            // then: every answer fits the type of its question
            $rules = [];
            foreach ($request->input('answers') as $index => $sent) {
                $question = $questions[$sent['visit_question_id']];
                $rules["answers.$index.answer"] = $this->answerRules($question);
            }
            $request->validate($rules);

            foreach ($request->input('answers') as $sent) {
                $question = $questions[$sent['visit_question_id']];
                $question->update([
                    'answer' => $sent['answer'],
                    // null removes the answer, so there is no answer time
                    'answered_at' => $sent['answer'] === null ? null : now(),
                ]);
            }
        });

        return response()->json(null, 204);
    }

    // What the inspector can send depends on the type of the question
    private function answerRules(VisitQuestion $question): array
    {
        $typeRules = match ($question->type) {
            'yes_no' => ['string', 'in:yes,no'],
            'number' => ['numeric', 'decimal:0,3'],
            'choice' => ['string', Rule::in($question->options)],
            'text' => ['string', 'max:1000'],
        };

        return ['present', 'nullable', ...$typeRules];
    }
}
