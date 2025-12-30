<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TwoFactorAuthService
{
    private const CODE_LENGTH = 6;
    private const CODE_EXPIRY_MINUTES = 15;
    private const BACKUP_CODES_COUNT = 8;
    private const MAX_ATTEMPTS = 5;
    private const ATTEMPT_DECAY_MINUTES = 60;

    /**
     * Generate a 2FA code and store it
     */
    public function generateCode(User $user): string
    {
        $this->clearAttempts($user);

        $code = $this->generateRandomCode();

        $user->update([
            'two_factor_code' => Hash::make($code),
            'two_factor_expires_at' => now()->addMinutes(self::CODE_EXPIRY_MINUTES),
        ]);

        // Send the code via notification
        $user->notify(new TwoFactorCodeNotification($code, $user->two_factor_expires_at->format('Y-m-d H:i:s')));

        return $code;
    }

    /**
     * Verify a 2FA code
     */
    public function verifyCode(User $user, string $code): bool
    {
        if ($this->hasTooManyAttempts($user)) {
            return false;
        }

        $this->incrementAttempts($user);

        if (!$user->two_factor_code || !$user->two_factor_expires_at) {
            return false;
        }

        if (now()->gt($user->two_factor_expires_at)) {
            return false;
        }

        if (!Hash::check($code, $user->two_factor_code)) {
            return false;
        }

        $this->clearAttempts($user);
        $this->clearCode($user);

        return true;
    }

    /**
     * Generate backup codes
     */
    public function generateBackupCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < self::BACKUP_CODES_COUNT; $i++) {
            $codes[] = $this->generateBackupCode();
        }

        return $codes;
    }

    /**
     * Verify a backup code
     */
    public function verifyBackupCode(User $user, string $code): bool
    {
        $backupCodes = $user->two_factor_backup_codes ?? [];

        if (empty($backupCodes)) {
            return false;
        }

        $codeIndex = array_search($code, $backupCodes);

        if ($codeIndex === false) {
            return false;
        }

        // Remove the used backup code
        unset($backupCodes[$codeIndex]);
        $user->update([
            'two_factor_backup_codes' => array_values($backupCodes)
        ]);

        return true;
    }

    /**
     * Enable 2FA for user
     */
    public function enableTwoFactor(User $user): array
    {
        $code = $this->generateCode($user);
        $backupCodes = $this->generateBackupCodes();

        $user->update([
            'two_factor_enabled' => true,
            'two_factor_backup_codes' => $backupCodes,
        ]);

        return [
            'code' => $code,
            'backup_codes' => $backupCodes,
            'expires_at' => $user->two_factor_expires_at,
        ];
    }

    /**
     * Disable 2FA for user
     */
    public function disableTwoFactor(User $user): void
    {
        $user->update([
            'two_factor_enabled' => false,
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
            'two_factor_backup_codes' => null,
        ]);

        $this->clearAttempts($user);
    }

    /**
     * Clear 2FA code
     */
    public function clearCode(User $user): void
    {
        $user->update([
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
        ]);
    }

    /**
     * Check if user has 2FA enabled
     */
    public function isTwoFactorEnabled(User $user): bool
    {
        return $user->two_factor_enabled;
    }

    /**
     * Generate random 6-digit code
     */
    private function generateRandomCode(): string
    {
        return str_pad((string) random_int(0, 999999), self::CODE_LENGTH, '0', STR_PAD_LEFT);
    }

    /**
     * Generate backup code
     */
    private function generateBackupCode(): string
    {
        return strtoupper(Str::random(8));
    }

    /**
     * Check if user has too many failed attempts
     */
    private function hasTooManyAttempts(User $user): bool
    {
        $attempts = Cache::get($this->getAttemptKey($user), 0);
        return $attempts >= self::MAX_ATTEMPTS;
    }

    /**
     * Increment failed attempts
     */
    private function incrementAttempts(User $user): void
    {
        $key = $this->getAttemptKey($user);
        $attempts = Cache::get($key, 0) + 1;

        Cache::put($key, $attempts, now()->addMinutes(self::ATTEMPT_DECAY_MINUTES));
    }

    /**
     * Clear failed attempts
     */
    private function clearAttempts(User $user): void
    {
        Cache::forget($this->getAttemptKey($user));
    }

    /**
     * Get attempt cache key
     */
    private function getAttemptKey(User $user): string
    {
        return '2fa_attempts_' . $user->id;
    }
}