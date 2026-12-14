<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    // ?activity_type_id=1 lists only the tasks of that activity type
    public function index(Request $request)
    {
        $request->validate(['activity_type_id' => 'sometimes|integer']);

        $tasks = Task::query()
            ->when($request->query('activity_type_id'), fn ($q, $id) => $q->where('activity_type_id', $id))
            ->orderBy('task_id')
            ->paginate(20);

        return response()->json($tasks);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'activity_type_id' => 'required|exists:activity_types,activity_type_id',
        ]);

        return response()->json(Task::create($data), 201);
    }

    public function show(Task $task)
    {
        return response()->json($task->load('activityType'));
    }

    public function update(Request $request, Task $task)
    {
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'activity_type_id' => 'sometimes|required|exists:activity_types,activity_type_id',
        ]);
        $task->update($data);

        return response()->json($task);
    }

    public function destroy(Task $task)
    {
        abort_if($task->visits()->exists(), 409, 'This task is already used in visits');

        $task->delete();

        return response()->json(null, 204);
    }
}
