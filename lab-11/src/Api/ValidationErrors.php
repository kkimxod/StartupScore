<?php
declare(strict_types=1);

namespace App\Api;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\ConstraintViolationListInterface;

final class ValidationErrors
{
    public static function toResponse(ConstraintViolationListInterface $list): JsonResponse
    {
        $errors = [];
        foreach ($list as $violation) {
            $errors[] = [
                'field' => $violation->getPropertyPath(),
                'message' => $violation->getMessage(),
            ];
        }
        return ApiError::response(422, 'Validation Failed', 'Проверьте поля запроса.', $errors);
    }
}
