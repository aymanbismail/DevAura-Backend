<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\VerifyEmailMailable;
use App\Models\WebsiteUser;
use App\Models\EmailVerificationToken;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use Laravel\Socialite\Facades\Socialite;

class WebsiteAuthController extends Controller
{
    /**
     * Register
     */
    public function register(Request $request)
    {
        try {
            Log::info('Registration attempt', ['email' => $request->email]);

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|min:3',
                'email' => 'required|string|email|max:255|unique:website_users',
                'password' => [
                    'required',
                    'string',
                    'min:8',
                    'confirmed',
                    // تم تعديل الـ regex ليسمح بأي أحرف
                    'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#]).*$/'
                ],
            ], [
                'name.required' => 'Name is required',
                'name.min' => 'Name must be at least 3 characters',
                'email.required' => 'Email is required',
                'email.email' => 'Please enter a valid email address',
                'email.unique' => 'This email is already registered',
                'password.required' => 'Password is required',
                'password.min' => 'Password must be at least 8 characters',
                'password.confirmed' => 'Passwords do not match',
                'password.regex' => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character (@$!%*?&#)',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $userData = [
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'provider' => 'email',
                'status' => 'active',
            ];

            // Upload avatar
            if ($request->hasFile('avatar')) {
                $file = $request->file('avatar');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $file->move(public_path('uploads/avatars'), $fileName);
                $userData['avatar'] = 'uploads/avatars/' . $fileName;
            }

            $user = WebsiteUser::create($userData);

            // Generate verification token
            $token = EmailVerificationToken::generateToken();

            EmailVerificationToken::create([
                'email' => $user->email,
                'token' => $token,
                'expires_at' => now()->addMinutes(15),
            ]);

            // Send verification email
            $user->notify(new VerifyEmailNotification($token));

            Log::info('User registered successfully', ['user_id' => $user->id]);

            return response()->json([
                'success' => true,
                'message' => 'Account created successfully. Please check your email for verification code.',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->avatar_url,
                ],
                'requires_verification' => true,
            ], 201);
        } catch (\Exception $e) {
            Log::error('Registration error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Registration failed. Please try again later.'
            ], 500);
        }
    }

    /**
     * Verify Email
     */
    public function verifyEmail(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'token' => 'required|string|size:6',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Delete expired tokens
            EmailVerificationToken::deleteExpired();

            $verificationToken = EmailVerificationToken::where('email', $request->email)
                ->where('token', $request->token)
                ->first();

            if (!$verificationToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid verification code'
                ], 400);
            }

            if ($verificationToken->isExpired()) {
                $verificationToken->delete();
                return response()->json([
                    'success' => false,
                    'message' => 'Verification code has expired'
                ], 400);
            }

            $user = WebsiteUser::where('email', $request->email)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            $user->update(['email_verified_at' => now()]);
            $verificationToken->delete();

            // Create token
            $token = JWTAuth::fromUser($user);

            Log::info('Email verified successfully', ['user_id' => $user->id]);

            return response()->json([
                'success' => true,
                'message' => 'Email verified successfully',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->avatar_url,
                ],
                'token' => $token,
            ]);
        } catch (\Exception $e) {
            Log::error('Email verification error', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Verification failed'
            ], 500);
        }
    }

    /**
     * Resend Verification Code
     */
    public function resendVerificationCode(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:website_users,email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = WebsiteUser::where('email', $request->email)->first();

            if ($user->email_verified_at) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email is already verified'
                ], 400);
            }

            // Delete old tokens
            EmailVerificationToken::where('email', $request->email)->delete();

            // Generate new token
            $token = EmailVerificationToken::generateToken();

            EmailVerificationToken::create([
                'email' => $user->email,
                'token' => $token,
                'expires_at' => now()->addMinutes(15),
            ]);

            // Send verification email
           Mail::to($user->email)->send(new VerifyEmailMailable($user->name, $token));

            return response()->json([
                'success' => true,
                'message' => 'Verification code sent successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Resend verification error', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to resend verification code'
            ], 500);
        }
    }

    /**
     * Login
     */
    public function login(Request $request)
    {
        try {
            Log::info('Login attempt', ['email' => $request->email]);

            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'password' => 'required|string|min:6',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $credentials = $request->only('email', 'password');

            if (!$token = Auth::guard('website')->attempt($credentials)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid email or password'
                ], 401);
            }

            $user = Auth::guard('website')->user();

            // Check if email is verified (only for email provider)
            if ($user->provider === 'email' && !$user->email_verified_at) {
                Auth::guard('website')->logout();
                return response()->json([
                    'success' => false,
                    'message' => 'Please verify your email first',
                    'requires_verification' => true
                ], 403);
            }

            // Check account status
            if (!$user->isActive()) {
                Auth::guard('website')->logout();
                return response()->json([
                    'success' => false,
                    'message' => 'Your account is not active'
                ], 403);
            }

            // Update last login
            $user->updateLastLogin();

            Log::info('User logged in successfully', ['user_id' => $user->id]);

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->avatar_url,
                ],
                'token' => $token,
            ]);
        } catch (JWTException $e) {
            Log::error('JWT error during login', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create token'
            ], 500);
        } catch (\Exception $e) {
            Log::error('Login error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Login failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Google OAuth - Redirect
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Google OAuth - Handle Callback
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            $user = WebsiteUser::where('email', $googleUser->email)
                ->orWhere('google_id', $googleUser->id)
                ->first();

            if ($user) {
                if (!$user->google_id) {
                    $user->update([
                        'google_id' => $googleUser->id,
                        'provider' => 'google',
                    ]);
                }

                // Don't update avatar from Google if local file exists
                if (!$user->avatar && $googleUser->avatar) {
                    $user->update(['avatar' => $googleUser->avatar]);
                }
            } else {
                $user = WebsiteUser::create([
                    'name' => $googleUser->name,
                    'email' => $googleUser->email,
                    'google_id' => $googleUser->id,
                    'avatar' => $googleUser->avatar,
                    'provider' => 'google',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]);
            }

            if (!$user->isActive()) {
                $frontendUrl = env('FRONTEND_URL', 'https://dev-aura-two.vercel.app');
                return redirect()->away("{$frontendUrl}/login?error=account_inactive");
            }

            $user->updateLastLogin();
            $token = JWTAuth::fromUser($user);

            $frontendUrl = env('FRONTEND_URL', 'https://dev-aura-two.vercel.app');
            return redirect()->away("{$frontendUrl}/auth/callback?token={$token}");
        } catch (\Exception $e) {
            Log::error('Google auth error', ['message' => $e->getMessage()]);
            $frontendUrl = env('FRONTEND_URL', 'https://dev-aura-two.vercel.app');
            return redirect()->away("{$frontendUrl}/login?error=google_auth_failed");
        }
    }

    /**
     * Logout
     */
    public function logout()
    {
        try {
            Auth::guard('website')->logout();
            JWTAuth::invalidate(JWTAuth::getToken());

            return response()->json([
                'success' => true,
                'message' => 'Logout successful'
            ]);
        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Logout failed'
            ], 500);
        }
    }

    /**
     * Get current user
     */
    public function me()
    {
        try {
            $user = Auth::guard('website')->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->avatar_url,
                    'phone' => $user->phone,
                    'status' => $user->status,
                    'provider' => $user->provider,
                    'email_verified' => $user->email_verified_at !== null,
                    'last_login' => $user->last_login_at,
                    'created_at' => $user->created_at,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Get user error', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to get user data'
            ], 500);
        }
    }

    /**
     * Update profile
     */
    public function updateProfile(Request $request)
    {
        try {
            $user = Auth::guard('website')->user();

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255',
                'phone' => 'sometimes|nullable|string|max:20',
                'avatar' => 'nullable|image|max:2048|dimensions:min_width=100,min_height=100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            $oldAvatar = $user->avatar;
            $updateData = $request->except('avatar');

            // Upload avatar
            if ($request->hasFile('avatar')) {
                $file = $request->file('avatar');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $file->move(public_path('uploads/avatars'), $fileName);
                $updateData['avatar'] = 'uploads/avatars/' . $fileName;

                // Delete old avatar if it exists and is not a Google URL
                if ($oldAvatar && !filter_var($oldAvatar, FILTER_VALIDATE_URL)) {
                    if (file_exists(public_path($oldAvatar))) {
                        unlink(public_path($oldAvatar));
                    }
                }
            }

            $user->update($updateData);

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => $user->avatar_url,
                    'phone' => $user->phone,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Update profile error', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update profile'
            ], 500);
        }
    }

    /**
     * Change password
     */
    public function changePassword(Request $request)
    {
        try {
            $user = Auth::guard('website')->user();

            if (!$user->password) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot change password for Google account'
                ], 400);
            }

            $validator = Validator::make($request->all(), [
                'current_password' => 'required',
                'new_password' => 'required|min:6|confirmed',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Current password is incorrect'
                ], 400);
            }

            $user->update([
                'password' => Hash::make($request->new_password)
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Password changed successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Change password error', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to change password'
            ], 500);
        }
    }

    /**
     * Refresh token
     */
    public function refresh()
    {
        try {
            $newToken = Auth::guard('website')->refresh();

            return response()->json([
                'success' => true,
                'token' => $newToken,
            ]);
        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to refresh token'
            ], 500);
        }
    }

    /**
     * Get user's favorites (liked resources and tracks)
     */
    public function getFavorites(Request $request)
    {
        try {
            $user = Auth::guard('website')->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please login first'
                ], 401);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'resources' => $user->likedResources()
                        ->with('category')
                        ->latest('resource_likes.created_at')
                        ->take(10)
                        ->get(),
                    'tracks' => $user->likedTracks()
                        ->latest('track_likes.created_at')
                        ->take(10)
                        ->get(),
                    'statistics' => [
                        'total_liked_resources' => $user->likedResources()->count(),
                        'total_liked_tracks' => $user->likedTracks()->count(),
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Get favorites error', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get favorites'
            ], 500);
        }
    }

    /**
     * Get user's liked resources only
     */
    public function getLikedResources(Request $request)
    {
        try {
            $user = Auth::guard('website')->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please login first'
                ], 401);
            }

            $resources = $user->likedResources()
                ->with('category')
                ->latest('resource_likes.created_at')
                ->paginate(15);

            return response()->json([
                'success' => true,
                'data' => $resources
            ]);
        } catch (\Exception $e) {
            Log::error('Get liked resources error', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get liked resources'
            ], 500);
        }
    }

    /**
     * Get user's liked tracks only
     */
    public function getLikedTracks(Request $request)
    {
        try {
            $user = Auth::guard('website')->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please login first'
                ], 401);
            }

            $tracks = $user->likedTracks()
                ->latest('track_likes.created_at')
                ->paginate(15);

            return response()->json([
                'success' => true,
                'data' => $tracks
            ]);
        } catch (\Exception $e) {
            Log::error('Get liked tracks error', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get liked tracks'
            ], 500);
        }
    }
}
