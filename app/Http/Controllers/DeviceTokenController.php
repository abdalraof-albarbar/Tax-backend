<?php

namespace App\Http\Controllers;

use App\Models\DeviceToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceTokenController extends Controller
{
    // The app sends its Firebase token after every login, and when Firebase changes it
    public function store(Request $request)
    {
        $data = $request->validate(['token' => 'required|string|max:1000']);
        $user = $request->user();
        $login = $user->currentAccessToken();

        DB::transaction(function () use ($data, $user, $login) {
            // another inspector used this phone before: his notifications must not come here
            DeviceToken::where('token', $data['token'])
                ->where('personal_access_token_id', '!=', $login->id)
                ->delete();

            DeviceToken::updateOrCreate(
                ['personal_access_token_id' => $login->id],
                ['user_id' => $user->id, 'token' => $data['token']],
            );
        });

        return response()->noContent();
    }
}
