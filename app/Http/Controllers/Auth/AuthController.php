<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenExpiredException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenInvalidException;

class AuthController extends Controller
{
    public function login(Request $request)
    {

        $credentials = $request->only('email', 'password');

        try {
            if (!$token = JWTAuth::attempt($credentials)) {
                return response()->json(['error' =>
                'Incorrect email or password'], 401);
            }
        } catch (JWTException $e) {
            return response()->json(['error' => 'Could not create token'], 500);
        }

        return response()->json([
            'token' => $token,
        ]);
    }

    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
            return response()->json(['message' => 'Successfully logged out']);
        } catch (JWTException $e) {
            return response()->json(['error' => 'Failed to logout'], 500);
        }
    }

    public function refresh()
    {
        try {
            $token = JWTAuth::getToken();
            try {
                JWTAuth::checkOrFail();
                $newToken = JWTAuth::refresh($token);
                return response()->json([
                    'token' => $newToken,
                ]);
            } catch (TokenExpiredException $e) {
                try {
                    $newToken = JWTAuth::refresh($token);
                    return response()->json([
                        'token' => $newToken,
                    ]);
                } catch (JWTException $e) {
                    return response()->json(['error' => 'Token cannot be refreshed'], 400);
                }
            }
        } catch (TokenInvalidException $e) {
            return response()->json(['error' => 'Invalid token'], 401);
        } catch (JWTException $e) {
            return response()->json(['error' => 'Token refresh failed'], 500);
        }
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:6|confirmed',
        ], [
            'current_password.required' => 'Please enter your current password.',

            'new_password.required' => 'Please enter your new password.',

            'new_password.min' => 'Your new password must be at least 6 characters long.',

            'new_password.confirmed' => 'Your new password and confirmation do not match.',
        ]);


        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['error' => 'The current password is incorrect'], 400);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json(['message' =>
        'Password changed successfully']);
    }



    public function Me()
    {
        $user = Auth::guard('api')->user();
        return response()->json($user);
    }
}
