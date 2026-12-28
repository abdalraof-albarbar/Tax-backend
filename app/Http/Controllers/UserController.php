<?php

namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        // المشرف يشوف مفتشينه بس
        if ($request->user()->role === 'supervisor') {
            $query->whereIn('id', Employee::visibleTo($request->user())->select('user_id'));
        }

        $users = $query->orderBy('id')->paginate(20);

        return response()->json($users);
    }
   
    public function registerInspector(Request $request)
    {
        return $this->createUser($request, 'inspector');
    }

    public function registerSupervisor(Request $request)
    {
        return $this->createUser($request, 'supervisor');
    }

    private function createUser(Request $request, string $role)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
        ]);

        $user = new User($data);
        $user->role = $role;
        $user->save();

        return response()->json($user, 201);
    }
  
    public function show(User $user)
    {
        Gate::authorize('view', $user);

        return response()->json($user, 200); 
    }


    public function update(Request $request, User $user)
    {
        Gate::authorize('update', $user);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'sometimes|string|min:8',
            'role' => 'missing',  
            'is_active' => 'sometimes|boolean',
            'must_change_password' => 'sometimes|boolean',
        ]);

       
        $isMyAccount  = $request->user()->is($user);
        $wantsDisable = isset($data['is_active']) && ! $data['is_active'];

        if ($isMyAccount && $wantsDisable) {
            return response()->json(['message' => 'You cannot disable your own account'], 403);
        }

        // a password the admin sets for someone else is temporary
        if (isset($data['password']) && ! $isMyAccount) {
            $data['must_change_password'] = true;
        }

        $user->forceFill($data)->save();

        if (array_key_exists('password', $data) || ! $user->is_active) {
            $user->tokens()->delete();
        }

        return response()->json($user, 200);
    }

    
    public function destroy(User $user)
    {
        Gate::authorize('delete', $user);
        if(Employee::where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'this is linked to an employment,Disable the user instead'], 403);
        }
       DB::transaction(function () use ($user) {
    $user->tokens()->delete();
    $user->delete();
});

        return response()->noContent();
    }
    public function loginInspector(Request $request)
    {
        return $this->loginAs($request, 'flutter', ['inspector']);
    }

    public function loginSupervisor(Request $request)
    {
        return $this->loginAs($request, 'react', ['supervisor', 'admin']);
    }

    private function loginAs(Request $request, string $app, array $roles)
    {
        $data = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        // Unknown email: do the same slow hashing work as a password check,
        // so the response time does not reveal whether the email exists.
        if (! $user) {
            Hash::make($data['password']);
        }

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid login credentials'], 401);
        }

        // الحالة والدور يتفحصوا بعد كلمة السر، باش اللي ما يعرفهاش ما يعرفش حالة الحساب
        if (! $user->is_active) {
            return response()->json(['message' => 'Account disabled'], 403);
        }

        if (! in_array($user->role, $roles, true)) {
            return response()->json(['message' => 'Not allowed in this app'], 403);
        }

        // جهاز واحد لكل تطبيق: التوكن القديم لنفس التطبيق يتمسح
        $user->tokens()->where('name', $app)->delete();
        $token = $user->createToken($app, [$user->role])->plainTextToken;
        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
            'message' => 'Login successful',
        ], 200);
    }
   
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully'], 200);
    }

    public function me(Request $request)
    {
        return response()->json($request->user(), 200);
    }

    // PUT /me/password: the signed-in person changes their own password
    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string|current_password',
            'password' => 'required|string|min:8|confirmed|different:current_password',
        ]);

        // the "hashed" cast in User hashes the password before it is saved
        $request->user()->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
        ])->save();

        // sign out every other device, and keep this one
        $currentToken = $request->user()->currentAccessToken();
        $request->user()->tokens()->where('id', '!=', $currentToken->id)->delete();

        return response()->json(['message' => 'Password changed'], 200);
    }

}
