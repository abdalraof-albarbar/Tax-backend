<?php

namespace App\Http\Controllers;

use App\Models\ActivityType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityTypeController extends Controller
{
    public function index()
    {
        return response()->json(ActivityType::query()->orderBy('name')->paginate(50));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:activity_types,name',
        ]);

        return response()->json(ActivityType::create($data), 201);
    }

    public function show(ActivityType $activityType)
    {
        return response()->json($activityType);
    }

    public function update(Request $request, ActivityType $activityType)
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('activity_types', 'name')->ignore($activityType->activity_type_id, 'activity_type_id'),
            ],
        ]);
        $activityType->update($data);

        return response()->json($activityType);
    }

    public function destroy(ActivityType $activityType)
    {
        abort_if($activityType->businesses()->exists(), 409, 'This activity type still has businesses');
        abort_if($activityType->questions()->exists(), 409, 'This activity type still has questions');

        $activityType->delete();

        return response()->json(null, 204);
    }
}
