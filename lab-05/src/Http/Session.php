<?php
declare(strict_types=1);

namespace App\Http;

/**
 * Обёртка над сессией PHP.
 * Здесь хранятся: CSRF-токен, flash-сообщения и id вошедшего пользователя.
 */
final class Session
{
    private array $data;

    public function __construct(array &$data)
    {
        $this->data = &$data;
    }

    public function token(): string
    {
        if (!isset($this->data['csrf']) || !is_string($this->data['csrf'])) {
            $this->data['csrf'] = bin2hex(random_bytes(32));
        }
        return $this->data['csrf'];
    }

    public function isValidToken(mixed $token): bool
    {
        return is_string($token)
            && isset($this->data['csrf'])
            && is_string($this->data['csrf'])
            && hash_equals($this->data['csrf'], $token);
    }

    public function flash(string $type, string $message): void
    {
        $this->data['flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return list<array{type:string,message:string}> */
    public function pullFlash(): array
    {
        $flash = $this->data['flash'] ?? [];
        unset($this->data['flash']);
        return $flash;
    }

    // Простые методы для хранения любых значений, например user_id.

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function get(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }
}
