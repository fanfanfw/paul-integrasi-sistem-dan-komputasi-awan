<?php

namespace Cotton;

use DomainException;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT as Library;
use Firebase\JWT\Key;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;
use UnexpectedValueException;

final class Jwt
{
    public const TTL = 3600;

    private const ISSUER = 'about-cotton';

    public static function user(int $id, string $role): string
    {
        return self::issue((string) $id, $role, 'cotton-api', self::TTL);
    }

    public static function forJubelio(): string
    {
        return self::issue('inventory-service', 'service', 'jubelio-sync', 60);
    }

    public static function verify(?string $token, bool $allowSync = false): object
    {
        abort_if($token === null || $token === '', 401, 'Token Bearer diperlukan', ['WWW-Authenticate' => 'Bearer']);
        try {
            $claims = Library::decode($token, new Key(self::key(), 'HS256'));
        } catch (ExpiredException) {
            abort(401, 'Sesi kedaluwarsa. Silakan masuk kembali.', ['WWW-Authenticate' => 'Bearer']);
        } catch (UnexpectedValueException|DomainException) {
            abort(401, 'Token tidak valid', ['WWW-Authenticate' => 'Bearer']);
        }

        $user = ($claims->aud ?? null) === 'cotton-api'
            && in_array($claims->role ?? null, ['admin', 'staf'], true)
            && is_string($claims->sub ?? null) && ctype_digit($claims->sub) && (int) $claims->sub > 0;
        $sync = $allowSync && ($claims->aud ?? null) === 'jubelio-sync'
            && ($claims->role ?? null) === 'service' && ($claims->sub ?? null) === 'inventory-service';
        abort_unless(($user || $sync) && ($claims->iss ?? null) === self::ISSUER
            && is_string($claims->jti ?? null) && Str::isUuid($claims->jti)
            && is_int($claims->exp ?? null), 401, 'Token tidak valid', ['WWW-Authenticate' => 'Bearer']);

        if ($user) {
            abort_if(self::blacklist()->has($claims->jti), 401, 'Sesi sudah ditutup', ['WWW-Authenticate' => 'Bearer']);
        }

        return $claims;
    }

    public static function revoke(object $claims): void
    {
        $remaining = $claims->exp - time();
        if ($remaining > 0 && ! self::blacklist()->put($claims->jti, true, $remaining)) {
            throw new RuntimeException('Tidak dapat menyimpan pencabutan sesi.');
        }
    }

    private static function issue(string $subject, string $role, string $audience, int $ttl): string
    {
        $issued = time();

        return Library::encode([
            'iss' => self::ISSUER,
            'aud' => $audience,
            'sub' => $subject,
            'role' => $role,
            'jti' => (string) Str::uuid(),
            'iat' => $issued,
            'exp' => $issued + $ttl,
        ], self::key(), 'HS256');
    }

    private static function key(): string
    {
        $secret = config('jwt.secret');
        if (! is_string($secret) || strlen($secret) < 32) {
            throw new RuntimeException('JWT_SECRET belum diatur dengan panjang minimal 32 byte.');
        }

        return $secret;
    }

    private static function blacklist(): Repository
    {
        // shortcut: direktori bersama hanya untuk satu host Compose; gunakan penyimpanan bersama jika multi-host.
        if (config('cache.stores.jwt.driver') === 'file' && ! is_writable(config('cache.stores.jwt.path'))) {
            throw new RuntimeException('Penyimpanan pencabutan sesi tidak dapat diakses.');
        }

        return Cache::store('jwt');
    }
}
