<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FindsInspectorEmployee;
use Illuminate\Http\Request;

// Flutter: the inspector marks a task of his own visit as done (or not done).
class InspectorTaskController extends Controller
{
    use FindsInspectorEmployee;

    public function update(Request $request, int $visit, int $task)
    {
        $found = $this->employee($request)->visits()->findOrFail($visit);

        // a task that is not attached to this visit is simply not found
        $found->tasks()->where('tasks.task_id', $task)->firstOrFail();

        $request->validate(['is_done' => 'required|boolean']);
        $isDone = $request->boolean('is_done');

        $found->tasks()->updateExistingPivot($task, [
            'is_done' => $isDone,
            'done_at' => $isDone ? now() : null,
        ]);

        return response()->json($found->tasks()->where('tasks.task_id', $task)->first());
    }
}
