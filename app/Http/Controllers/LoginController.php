<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
   public function login(LoginRequest $request){
        $credentials = $request->validated();

        $user = User::where('email', $credentials['email'])->first();

        if(!$user || !Hash::check($credentials['password'], $user->password)){
            return response()->json([
                'message' => 'Invalid credentials, try again'
            ],401);
        }

        $token = $user->createToken('auth-Token')->plainTextToken;

        return response()->json([
            'message' => 'Logged in successfully',
            'user' =>$user,
            'token' => $token
            ]);        
    }

    public function logout(Request $request){
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully'
        ]);
    }
}
