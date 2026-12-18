<?php

namespace App\Actions\Portal;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Checks a portal login code. A code works once, and is thrown away after a few wrong guesses.
 */
class VerifyLoginCode
{
    public const int MAX_ATTEMPTS = 5;

    public function handle(User $user, string $code): bool
    {
        $key = SendLoginCode::cacheKey($user);

        /** @var array{hash: string, attempts: int, expires_at: int}|null $pending */
        $pending = Cache::get($key);

        if ($pending === null) {
            return false;
        }

        if (Hash::check($code, $pending['hash'])) {
            Cache::forget($key);

            return true;
        }

        if (++$pending['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($key);
        } else {
            Cache::put($key, $pending, Carbon::createFromTimestamp($pending['expires_at']));
        }

        return false;
    }
}
