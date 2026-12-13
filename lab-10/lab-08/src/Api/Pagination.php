<?php
declare(strict_types=1);

namespace App\Api;

use Symfony\Component\HttpFoundation\Request;

/** Разбирает page и limit и проверяет границы. */
final class Pagination
{
    public function __construct(public readonly int $page, public readonly int $limit)
    {
    }

    public static function fromRequest(Request $request): self|string
    {
        $page = $request->query->get('page', '1');
        $limit = $request->query->get('limit', '20');

        if (!ctype_digit((string) $page) || (int) $page < 1) {
            return 'Параметр page должен быть целым числом от 1.';
        }
        if (!ctype_digit((string) $limit) || (int) $limit < 1 || (int) $limit > 100) {
            return 'Параметр limit должен быть от 1 до 100.';
        }

        return new self((int) $page, (int) $limit);
    }
}
