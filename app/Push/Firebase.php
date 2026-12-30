<?php

namespace App\Push;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends push notifications through Firebase Cloud Messaging (HTTP v1).
 *
 * The Firebase service account key is a file the team uploads to storage/app (as
 * firebase-service-account.json, or under the name Firebase gives it), so the secret never
 * goes through the admin or the code. Without it nothing is sent and the store works as before.
 * Sending happens during the request because the host does not run scheduled jobs.
 */
class Firebase
{
    /**
     * Where the service account key is kept.
     */
    public const KEY_FILE = 'app/firebase-service-account.json';

    /**
     * Result for a token Firebase no longer knows, so it can be removed.
     */
    public const GONE = 'gone';

    /**
     * The service account key, or null when it has not been uploaded.
     */
    public function credentials(): ?array
    {
        $path = storage_path(self::KEY_FILE);

        if (! is_file($path)) {
            $path = collect(glob(storage_path('app/*-firebase-adminsdk-*.json')) ?: [])->sort()->last();
        }

        if (! $path || ! is_file($path)) {
            return null;
        }

        $key = json_decode((string) file_get_contents($path), true);

        return is_array($key) && ! empty($key['project_id']) && ! empty($key['client_email']) && ! empty($key['private_key'])
            ? $key
            : null;
    }

    /**
     * Whether push notifications can be sent.
     */
    public function configured(): bool
    {
        return $this->credentials() !== null;
    }

    /**
     * Send to one phone. Returns true when delivered to Firebase, GONE when the token is dead.
     */
    public function toToken(string $token, string $title, string $body, array $data = [], ?string $image = null): bool|string
    {
        return $this->send(['token' => $token], $title, $body, $data, $image);
    }

    /**
     * Send to every phone subscribed to a topic.
     */
    public function toTopic(string $topic, string $title, string $body, array $data = [], ?string $image = null): bool
    {
        return $this->send(['topic' => $topic], $title, $body, $data, $image) === true;
    }

    /**
     * Build and post one message.
     */
    protected function send(array $target, string $title, string $body, array $data, ?string $image): bool|string
    {
        $key = $this->credentials();

        if (! $key) {
            return false;
        }

        $notification = array_filter(['title' => $title, 'body' => $body, 'image' => $image]);

        $message = $target + [
            'notification' => $notification,
            'data' => array_map('strval', array_filter($data, fn ($value) => $value !== null && $value !== '')),
            'android' => ['priority' => 'HIGH', 'notification' => ['color' => '#F5B301']],
        ];

        if (empty($message['data'])) {
            unset($message['data']);
        }

        try {
            $response = Http::withToken($this->accessToken($key))
                ->timeout(8)
                ->post('https://fcm.googleapis.com/v1/projects/'.$key['project_id'].'/messages:send', ['message' => $message]);

            if ($response->successful()) {
                return true;
            }

            if (in_array($response->status(), [400, 404], true)
                && isset($target['token'])
                && preg_match('/UNREGISTERED|registration token is not a valid/i', $response->body())) {
                return self::GONE;
            }

            Log::warning('HarbourEdge push failed', ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);
        } catch (Throwable $exception) {
            Log::warning('HarbourEdge push failed', ['error' => $exception->getMessage()]);
        }

        return false;
    }

    /**
     * A short-lived Google access token, signed with the service account key and cached.
     */
    protected function accessToken(array $key): string
    {
        return Cache::remember('harbouredge.fcm.token.'.md5($key['client_email']), now()->addMinutes(50), function () use ($key) {
            $now = time();

            $encode = fn (string $value) => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');

            $unsigned = $encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$encode(json_encode([
                'iss' => $key['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => $key['token_uri'] ?? 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            openssl_sign($unsigned, $signature, $key['private_key'], OPENSSL_ALGO_SHA256);

            return (string) Http::asForm()
                ->timeout(8)
                ->post($key['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $unsigned.'.'.$encode($signature),
                ])
                ->throw()
                ->json('access_token');
        });
    }
}
