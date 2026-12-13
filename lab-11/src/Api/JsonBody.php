<?php
declare(strict_types=1);

namespace App\Api;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final class JsonBody
{
    /** @return array<string,mixed>|JsonResponse */
    public static function read(Request $request): array|JsonResponse
    {
        $type = (string) $request->headers->get('Content-Type', '');
        if ($type !== '' && !str_contains(mb_strtolower($type), 'application/json')) {
            return ApiError::response(400, 'Bad Request', 'Ожидается Content-Type: application/json.');
        }

        $raw = $request->getContent();
        if (trim($raw) === '') {
            return ApiError::badRequest('Тело запроса пустое.');
        }
        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return ApiError::badRequest('Некорректный JSON.');
        }
        if (!is_array($data) || array_is_list($data)) {
            return ApiError::badRequest('Ожидается JSON-объект.');
        }
        return $data;
    }
}
