<?php

namespace App\Http\Controllers;
    use Illuminate\Http\Request;
use App\Models\User;  
use Illuminate\Support\Facades\Auth;
class UserController extends Controller
{
  
    public function index()
    {
    $users = User::all();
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

    // الـ role يحدده الرابط من الباك اند، مش من الـ request
    private function createUser(Request $request, string $role)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role'     => 'prohibited',
        ]);

        $user = new User($data);
        $user->role = $role;
        $user->save();

        return response()->json($user->fresh(), 201);
    }

  
    public function show(int $id)
    {
        $user = User::find($id);
        return response()->json($user, 200); 
    }


    public function update(Request $request, int $id)
    {
        $request->validate([
            'name'=> 'string|max:255',
            'email'=> 'string|email|max:255|unique:users',
            'password'=> 'string|min:8',
            'role'=> 'string|in:supervisor,admin,user',
            'is_active'=> 'boolean',
            'must_change_password'=> 'boolean',
            

        ]);
        $user = User::find($id);
        $user->update($request->all());
        return response()->json($user, 200);
    }

    
    public function destroy(int $id)
    {
        $user = User::find($id);
        $user->delete();
        return response()->json(['message' =>
         'User deleted successfully',
         'User' => $user], 204);
    }
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);
        if (Auth::attempt($request->only('email', 'password'))) {
            /** @var \App\Models\User $user */
            $user = Auth::user();
            //the same as User::where('email', $request->email)->firstOrFail();

            $token = $user->createToken('auth_token')->plainTextToken;
            return response()->json([
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => $user,
                "message" => 'Login successful',
                
                ],200);
            
            
        }
        return response()->json(['message'=> 'Invalid login credentials'], 401);
    }
   
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully'], 200);
    }
 
}
