<?php
declare(strict_types=1);

namespace App\Domain;

/**
 * Отзыв пользователя о стартапе.
 * Оценка — целое число от 1 до 5.
 */
final class Review
{
    public const MIN_RATING = 1;
    public const MAX_RATING = 5;

    public function __construct(
        public readonly int $id,
        public readonly int $startupId,
        public readonly int $userId,
        public readonly string $userName,
        public readonly int $rating,
        public readonly string $text,
        public readonly string $createdAt,
    ) {
    }

    public function excerpt(int $limit = 240): string
    {
        $text = trim($this->text);
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $limit)) . '…';
    }

    public static function validateRating(mixed $value): ?int
    {
        if (!is_numeric($value)) {
            return null;
        }
        $rating = (int) $value;
        return $rating >= self::MIN_RATING && $rating <= self::MAX_RATING ? $rating : null;
    }

    public static function validateText(string $text): ?string
    {
        $text = trim($text);
        $length = mb_strlen($text);
        if ($length < 10) {
            return 'Отзыв должен содержать не меньше 10 символов.';
        }
        if ($length > 1000) {
            return 'Отзыв не должен быть длиннее 1000 символов.';
        }
        return null;
    }
}
