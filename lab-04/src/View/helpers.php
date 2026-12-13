<?php
declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function grade_class(string $grade): string
{
    return match ($grade) {
        'A' => 'text-bg-success',
        'B' => 'text-bg-primary',
        'C' => 'text-bg-warning',
        default => 'text-bg-secondary',
    };
}
