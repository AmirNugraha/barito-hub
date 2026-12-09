<?php

namespace App\Modules\Hub\Auth;

use App\Shared\Models\User;
use Illuminate\Contracts\Session\Session;

/**
 * Pengguna yang identitasnya sudah diterima tetapi belum memasukkan kode TOTP.
 * Pengguna belum login selama tahap ini; data di sesi kedaluwarsa 5 menit.
 */
final class PendingTwoFactorLogin
{
    public const SESSION_KEY = 'hub.mfa.pending';

    private const TTL_SECONDS = 300;

    public function __construct(private readonly Session $session) {}

    public function start(User $user, LoginMethod $method): void
    {
        $this->session->put(self::SESSION_KEY, [
            'user_id' => $user->id,
            'method' => $method->value,
            'expires_at' => now()->addSeconds(self::TTL_SECONDS)->getTimestamp(),
        ]);
    }

    public function exists(): bool
    {
        return $this->session->has(self::SESSION_KEY);
    }

    public function user(): ?User
    {
        $data = $this->data();

        if ($data === null || $data['expires_at'] < now()->getTimestamp()) {
            return null;
        }

        return User::query()->whereKey($data['user_id'])->where('is_active', true)->first();
    }

    public function method(): LoginMethod
    {
        return LoginMethod::tryFrom((string) ($this->data()['method'] ?? '')) ?? LoginMethod::Google;
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    /**
     * @return array{user_id: int, method: string, expires_at: int}|null
     */
    private function data(): ?array
    {
        $data = $this->session->get(self::SESSION_KEY);

        return is_array($data) && isset($data['user_id'], $data['method'], $data['expires_at']) ? $data : null;
    }
}
