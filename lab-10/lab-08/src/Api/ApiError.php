<?php
declare(strict_types=1);

namespace App\Api;

use Symfony\Component\HttpFoundation\JsonResponse;

/** Единый формат ошибок API: type, title, status, detail, errors. */
final class ApiError
{
    public static function response(int $status, string $title, string $detail = '', array $errors = []): JsonResponse
    {
        return new JsonResponse([
            'type' => 'https://startupscore.local/errors/' . $status,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'errors' => $errors,
        ], $status);
    }

    public static function badRequest(string $detail): JsonResponse
    {
        return self::response(400, 'Bad Request', $detail);
    }

    public static function notFound(string $detail = 'Ресурс не найден.'): JsonResponse
    {
        return self::response(404, 'Not Found', $detail);
    }
}
