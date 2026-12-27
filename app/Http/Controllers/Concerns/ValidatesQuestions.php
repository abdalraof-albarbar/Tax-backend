<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

// The same rules for a template question and for a question of one visit.
trait ValidatesQuestions
{
    private function validateNewQuestion(Request $request): array
    {
        return $request->validate([
            'text' => 'required|string|max:1000',
            'type' => 'required|in:yes_no,text,number,choice',
            // the answers to choose from: only for a "choice" question
            'options' => 'required_if:type,choice|prohibited_unless:type,choice|list|min:2',
            'options.*' => 'required|string|max:255|distinct',
            'is_required' => 'required|boolean',
            'position' => 'required|integer|between:1,1000',
        ]);
    }

    private function validateQuestionEdit(Request $request, string $currentType, array $moreRules = []): array
    {
        // the type after this request: the new one, or the current one when it is not sent
        $newType = $request->input('type', $currentType);

        $rules = [
            'text' => 'sometimes|required|string|max:1000',
            'type' => 'sometimes|required|in:yes_no,text,number,choice',
            'is_required' => 'sometimes|required|boolean',
            'position' => 'sometimes|required|integer|between:1,1000',
        ];

        if ($newType !== 'choice') {
            $rules['options'] = 'missing';
        } elseif ($currentType === 'choice') {
            $rules['options'] = 'sometimes|required|list|min:2';
        } else {
            // the question becomes a "choice" question: it has no options yet
            $rules['options'] = 'required|list|min:2';
        }
        $rules['options.*'] = 'required|string|max:255|distinct';

        $data = $request->validate($rules + $moreRules);

        // the old options have no meaning for another type
        if ($newType !== 'choice') {
            $data['options'] = null;
        }

        return $data;
    }
}
