<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    //

    public function __construct()
    {
        $this->middleware('auth:api', ['except' => ['login', 'register']]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|string|email',
            'password' => 'required|string|min:6',
        ]);
    
        $credentials = $request->only('email', 'password');
    
        if (!$token = auth()->guard('api')->attempt($credentials)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }
    
        $user = auth()->guard('api')->user();
    
        return response()->json([
            'success' => true,
            'data'    => $user
        ], 200)->withHeaders([
            'Auth' => $token
        ]);
        
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:users',
            'password' => 'required|string|min:6|confirmed',
            'phone' => 'nullable|string|max:20',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'phone'    => $request->phone,
        ]);

        $token = JWTAuth::fromUser($user);

        return response()->json([
            'success' => true ,
            'data' => $user
        ],200)->withHeaders([
            'Auth' => $token
        ]);
    }

    /**
     * Get the authenticated User.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function me()
    {
        /** @var \App\Models\User $user */
        return response()->json(auth()->user());
    }

    
    public function logout()
    {
        Auth::guard('api')->logout();

        return response()->json(['message' => 'User Successfully logged out']);
    }

    public function userProfile()
    {
        /** @var \App\Models\User $user */
        return response()->json(auth()->user());
    }
    public function updateProfile(Request $request)
    {
        $user = auth('api')->user();
    
        $request->validate([
            'name'  => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:6|confirmed',
        ]);
    
        if ($request->has('name')) {
            $user->name = $request->name;
        }
    
        if ($request->has('email')) {
            $user->email = $request->email;
        }
    
        if ($request->has('phone')) {
            $user->phone = $request->phone;
        }
    
        if ($request->has('password')) {
            $user->password = Hash::make($request->password);
        }
    
        $user->save();
    
        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data'    => $user->makeHidden(['password', 'remember_token']),
        ]);
    }
    

    protected function refresh()
    {
        /** @var \Tymon\JWTAuth\JWTGuard $auth */
        $auth = auth();

        return $this->createNewToken($auth->refresh());
    }

    protected function createNewToken($token)
    {
        $auth = auth('api');
        $user = $auth->user();
        if ($user) {
            $user->makeHidden(['password', 'remember_token']);
        }
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $auth->factory()->getTTL() * 60,
            'user' => $user,
        ]);
    }
    



}
