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

    public function answer(Request $request, int $visit, int $visitQuestion)
    {
        $question = DB::transaction(function () use ($request, $visit, $visitQuestion) {
            // the visit stays locked until the end, so a request-review or a cancel at the same moment waits
            $visit = $this->employee($request)->visits()->lockForUpdate()->findOrFail($visit);
            abort_if($visit->status !== 'started', 409, 'This visit is not started');

            $question = $visit->questions()->findOrFail($visitQuestion);
            $data = $request->validate([
                'answer' => $this->answerRules($question),
            ]);

            $question->update([
                'answer' => $data['answer'],
                // null removes the answer, so there is no answer time
                'answered_at' => $data['answer'] === null ? null : now(),
            ]);

            return $question;
        });

        // read it again, so the answer is text in the response, as it is in the list
        return response()->json($question->refresh());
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
