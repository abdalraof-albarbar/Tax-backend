<?php

namespace App\Http\Controllers;

use App\Models\ActivityType;
use App\Models\Question;
use Illuminate\Http\Request;

// The template questions of an activity type. A question is stopped (is_active = false), not deleted.
class QuestionController extends Controller
{
    public function index(ActivityType $activityType)
    {
        // questions() is ordered by position. question_id decides when two positions are equal
        $questions = $activityType->questions()->orderBy('question_id')->paginate(50);

        return response()->json($questions);
    }

    public function store(Request $request, ActivityType $activityType)
    {
        $data = $request->validate([
            'text' => 'required|string|max:1000',
            'type' => 'required|in:yes_no,text,number,choice',
            // the answers to choose from: only for a "choice" question
            'options' => 'required_if:type,choice|prohibited_unless:type,choice|list|min:2',
            'options.*' => 'required|string|max:255|distinct',
            'is_required' => 'required|boolean',
            'position' => 'required|integer|between:1,1000',
        ]);

        $question = $activityType->questions()->create($data);

        // read it again: is_active comes from the database default
        return response()->json($question->refresh(), 201);
    }

    public function update(Request $request, Question $question)
    {
        $rules = [
            'text' => 'sometimes|required|string|max:1000',
            // the type is chosen once. For another type: stop this question and add a new one
            'type' => 'missing',
            'is_required' => 'sometimes|required|boolean',
            'position' => 'sometimes|required|integer|between:1,1000',
            'is_active' => 'sometimes|required|boolean',
        ];

        if ($question->type === 'choice') {
            $rules['options'] = 'sometimes|required|list|min:2';
            $rules['options.*'] = 'required|string|max:255|distinct';
        } else {
            $rules['options'] = 'missing';
        }

        $question->update($request->validate($rules));

        return response()->json($question);
    }
}
