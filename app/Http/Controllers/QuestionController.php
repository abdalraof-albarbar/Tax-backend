<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesQuestions;
use App\Models\ActivityType;
use App\Models\Question;
use Illuminate\Http\Request;

// The template questions of an activity type. A question is stopped (is_active = false), not deleted.
class QuestionController extends Controller
{
    use ValidatesQuestions;

    public function index(ActivityType $activityType)
    {
        // questions() is ordered by position. question_id decides when two positions are equal
        $questions = $activityType->questions()->orderBy('question_id')->paginate(50);

        return response()->json($questions);
    }

    public function store(Request $request, ActivityType $activityType)
    {
        $data = $this->validateNewQuestion($request);

        $question = $activityType->questions()->create($data);

        // read it again: is_active comes from the database default
        return response()->json($question->refresh(), 201);
    }

    public function update(Request $request, Question $question)
    {
        $data = $this->validateQuestionEdit($request, $question->type, [
            'is_active' => 'sometimes|required|boolean',
        ]);

        $question->update($data);

        return response()->json($question);
    }
}
