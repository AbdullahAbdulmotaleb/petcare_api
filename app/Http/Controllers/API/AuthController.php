<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\EnableTwoFactorRequest;
use App\Http\Requests\API\LoginRequest;
use App\Http\Requests\API\RegisterRequest;
use App\Http\Requests\API\TwoFactorRequest;
use App\Http\Resources\API\V1\UserResource;
use App\Models\User;
use App\Services\TwoFactorAuthService;
use App\Traits\ApiResponses;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    use ApiResponses;

    protected TwoFactorAuthService $twoFactorService;

    // Rate limiting settings
    private const MAX_ATTEMPTS_PER_MINUTE = 5;
    private const DECAY_MINUTES = 60; // 1 minute in seconds
    private const GLOBAL_MAX_ATTEMPTS = 20;
    private const GLOBAL_DECAY_MINUTES = 60; // 1 minute in seconds

    public function __construct(TwoFactorAuthService $twoFactorService)
    {
        $this->twoFactorService = $twoFactorService;
    }

    public function register(RegisterRequest $request)
    {
        $validatedData = $request->validated();

        try {
            // 1. Create User & Token (Database Transaction)
            $result = \DB::transaction(function () use ($validatedData, $request) {
                
                $validatedData['password'] = Hash::make($validatedData['password']);
                $validatedData['email_verified_at'] = null; // Ensure unverified
                $validatedData['created_at'] = now();

                // Handle avatar upload
                if ($request->hasFile('avatar')) {
                    $avatarPath = $request->file('avatar')->store('avatars', 'public');
                    $validatedData['avatar'] = $avatarPath;
                }

                // Create user
                $user = User::create($validatedData);

                // Create access token
                $deviceName = $request->device_name ?? 'mobile';
                $token = $user->createToken($deviceName)->plainTextToken;

                return ['user' => $user, 'token' => $token];
            });

            $user = $result['user'];
            $token = $result['token'];

            // 2. Send Verification Email (Outside Transaction)
            // If this fails/times out, the user is still created!
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Exception $e) {
                Log::error('Failed to send verification email: ' . $e->getMessage());
                // We don't fail the request, just log it. Client can request resend.
            }

            // Log success
            Log::info('User registered successfully', [
                'user_id' => $user->id,
                'email' => $user->email,
                'role' => $user->role,
                'ip' => $request->ip()
            ]);

            return $this->success([
                'user' => $user,
                'token' => $token
            ], 'User registered successfully');

        } catch (AuthenticationException $e) {
            return $this->error('Authentication failed', 403);
        } catch (\Exception $e) {
            Log::error('Registration failed', [
                'error' => $e->getMessage(),
                'email' => $validatedData['email'] ?? null,
                'ip' => $request->ip()
            ]);
            return $this->error('Registration failed: ' . $e->getMessage(), 500);
        }
    }

    public function login(LoginRequest $request)
    {

        $validatedData = $request->validated();

        try {
            $identifier = $validatedData['identifier'];

            // Decide whether this is an email or username
            $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'name';

            // Find user by email or username (including soft deleted)
            $user = User::withTrashed()
                ->where($field, $identifier)
                ->first();

            // Check if user exists and password matches
            if (!$user || !Hash::check($validatedData['password'], $user->password)) {
                throw new AuthenticationException('Invalid credentials');
            }

            if ($user->is_locked) {
                return response()->json([
                    'message' => 'Your account has been locked. Please contact support.',
                ], 403);
            }

            if ($user->deleted_at) {
                if ($user->isWithinDeletionGracePeriod()) {
                    $user->restore();

                    Log::info('User account restored within grace period', [
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'deleted_at' => $user->deleted_at,
                        'grace_period_ends_at' => $user->deletion_grace_period_ends_at
                    ]);

                } else {
                    $user->forceDelete();
                    Log::warning('User account permanently deleted due to expired grace period', [
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'grace_period_ends_at' => $user->deletion_grace_period_ends_at
                    ]);

                    throw new AuthenticationException('Account has been permanently deleted due to inactivity');
                }
            }

            // Check if email is verified
            if (is_null($user->email_verified_at)) {
                Log::warning('Login attempt with unverified email', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'ip' => $request->ip()
                ]);

                return $this->error('Please verify your email address before logging in. Check your inbox for the verification email or request a new one.', 403);
            }

            // Check if 2FA is enabled
            if ($this->twoFactorService->isTwoFactorEnabled($user)) {
                // Generate 2FA code
                $code = $this->twoFactorService->generateCode($user);

                // Here you would typically send the code via SMS, email, or authenticator app
                // For now, we'll just return that 2FA is required
                return $this->success([
                    'requires_two_factor' => true,
                    'message' => 'Two-factor authentication required',
                    'expires_at' => $user->two_factor_expires_at
                ], 'Two-factor authentication required', 200);
            }

            // Update last login info
            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip()
            ]);

            // Create access token with abilities
            $deviceName = $request->device_name ?? 'mobile';
            //$abilities = $request->user()->currentAccessToken()->abilities;

            $token = $user->createToken($deviceName)->plainTextToken;

            // Log successful login
            Log::info('User logged in successfully', [
                'user_id' => $user->id,
                'email' => $user->email,
                'device_name' => $deviceName,
                'role' => $user->role,
                'ip' => $request->ip()
            ]);

            return $this->success([
                'user' => new UserResource($user),
                'token' => $token
            ], 'User logged in successfully');

        } catch (AuthenticationException $e) {
            Log::warning('Login attempt failed', [
                'identifier' => $identifier ?? null,
                'ip' => $request->ip(),
                'reason' => $e->getMessage()
            ]);
            return $this->error('Authentication failed', 403);
        }

    }

    /**
     * Verify two-factor authentication code
     */
    public function verifyTwoFactor(TwoFactorRequest $request)
    {
        $validatedData = $request->validated();

        try {
            $user = auth()->user();

            if (!$user) {
                return $this->error('User not authenticated', 401);
            }

            // Verify the 2FA code or backup code
            $codeVerified = false;

            if (!empty($validatedData['code'])) {
                $codeVerified = $this->twoFactorService->verifyCode($user, $validatedData['code']);
            } elseif (!empty($validatedData['backup_code'])) {
                $codeVerified = $this->twoFactorService->verifyBackupCode($user, $validatedData['backup_code']);
            }

            if (!$codeVerified) {
                return $this->error('Invalid two-factor authentication code', 403);
            }

            // Update last login info
            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip()
            ]);

            // Create access token
            $deviceName = $request->device_name ?? 'mobile';
            $token = $user->createToken($deviceName)->plainTextToken;

            Log::info('User logged in with two-factor authentication', [
                'user_id' => $user->id,
                'email' => $user->email,
                'device_name' => $deviceName,
                'ip' => $request->ip()
            ]);

            return $this->success([
                'user' => UserResource::collection([$user]),
                'token' => $token
            ], 'Two-factor authentication successful');

        } catch (\Exception $e) {
            Log::error('Two-factor authentication verification failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id() ?? null
            ]);
            return $this->error('Two-factor authentication verification failed', 500);
        }
    }

    /**
     * Enable two-factor authentication
     */
    public function enableTwoFactor(EnableTwoFactorRequest $request)
    {
        try {
            $user = auth()->user();

            if (!$user) {
                return $this->error('User not authenticated', 401);
            }

            if ($this->twoFactorService->isTwoFactorEnabled($user)) {
                return $this->error('Two-factor authentication is already enabled', 400);
            }

            // Enable 2FA and get the setup data
            $setupData = $this->twoFactorService->enableTwoFactor($user);

            Log::info('Two-factor authentication enabled', [
                'user_id' => $user->id,
                'email' => $user->email
            ]);

            return $this->success([
                'message' => 'Two-factor authentication enabled successfully',
                'backup_codes' => $setupData['backup_codes'],
                'expires_at' => $setupData['expires_at']
            ], 'Two-factor authentication enabled');

        } catch (\Exception $e) {
            Log::error('Failed to enable two-factor authentication', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id() ?? null
            ]);
            return $this->error('Failed to enable two-factor authentication', 500);
        }
    }

    /**
     * Disable two-factor authentication
     */
    public function disableTwoFactor(Request $request)
    {
        try {
            $user = auth()->user();

            if (!$user) {
                return $this->error('User not authenticated', 401);
            }

            if (!$this->twoFactorService->isTwoFactorEnabled($user)) {
                return $this->error('Two-factor authentication is not enabled', 400);
            }

            // Verify password before disabling
            if (!Hash::check($request->password, $user->password)) {
                return $this->error('Invalid password', 403);
            }

            $this->twoFactorService->disableTwoFactor($user);

            Log::info('Two-factor authentication disabled', [
                'user_id' => $user->id,
                'email' => $user->email
            ]);

            return $this->success([], 'Two-factor authentication disabled successfully');

        } catch (\Exception $e) {
            Log::error('Failed to disable two-factor authentication', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id() ?? null
            ]);
            return $this->error('Failed to disable two-factor authentication', 500);
        }
    }

    /**
     * Get two-factor authentication status
     */
    public function twoFactorStatus()
    {
        try {
            $user = auth()->user();

            if (!$user) {
                return $this->error('User not authenticated', 401);
            }

            return $this->success([
                'two_factor_enabled' => $this->twoFactorService->isTwoFactorEnabled($user),
                'backup_codes_remaining' => count($user->two_factor_backup_codes ?? []),
            ], 'Two-factor authentication status retrieved');

        } catch (\Exception $e) {
            Log::error('Failed to get two-factor authentication status', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id() ?? null
            ]);
            return $this->error('Failed to get two-factor authentication status', 500);
        }
    }

    /**
     * Verify email address
     */
    public function verifyEmail(Request $request, $id, $hash)
    {
        try {
            $user = User::findOrFail($id);

            // Check if email is already verified
            if ($user->hasVerifiedEmail()) {
                return $this->success([], 'Email already verified', 200);
            }

            // Verify the hash matches the email
            if (!hash_equals(sha1($user->getEmailForVerification()), $hash)) {
                return $this->error('Invalid verification link', 403);
            }

            // Mark email as verified
            if ($user->markEmailAsVerified()) {
                Log::info('Email verified successfully', [
                    'user_id' => $user->id,
                    'email' => $user->email
                ]);

                return $this->success([
                    'message' => 'Email verified successfully',
                    'email' => $user->email
                ], 'Email verified', 200);
            }

            return $this->error('Failed to verify email', 500);

        } catch (\Exception $e) {
            Log::error('Email verification failed', [
                'error' => $e->getMessage(),
                'user_id' => $id ?? null,
                'hash' => $hash ?? null
            ]);
            return $this->error('Email verification failed', 500);
        }
    }

    /**
     * Resend verification email
     */
    public function resendVerificationEmail(Request $request)
    {
        try {
            $user = auth()->user();

            if (!$user) {
                return $this->error('User not authenticated', 401);
            }

            if ($user->hasVerifiedEmail()) {
                return $this->error('Email already verified', 400);
            }

            // Resend verification email
            $user->sendEmailVerificationNotification();

            Log::info('Verification email resent', [
                'user_id' => $user->id,
                'email' => $user->email
            ]);

            return $this->success([], 'Verification email sent', 200);

        } catch (\Exception $e) {
            Log::error('Failed to resend verification email', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id() ?? null
            ]);
            return $this->error('Failed to resend verification email', 500);
        }
    }
}