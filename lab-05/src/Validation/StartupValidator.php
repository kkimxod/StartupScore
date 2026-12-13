<?php
declare(strict_types=1);

namespace App\Validation;

use App\Domain\Criterion;

final class StartupValidator
{
    /**
     * @param array<string,mixed> $input
     * @param list<int> $categoryIds
     * @return array{data:array<string,mixed>,errors:array<string,string>}
     */
    public function validate(array $input, array $categoryIds, int $currentYear): array
    {
        $errors = [];
        $data = [];

        $name = trim((string) ($input['name'] ?? ''));
        $len = mb_strlen($name);
        if ($len < 2 || $len > 150) {
            $errors['name'] = 'Название: от 2 до 150 символов.';
        }
        $data['name'] = $name;

        $category = filter_var($input['category_id'] ?? null, FILTER_VALIDATE_INT);
        if ($category === false || !in_array($category, $categoryIds, true)) {
            $errors['category_id'] = 'Выберите категорию из списка.';
            $category = 0;
        }
        $data['category_id'] = $category;

        $description = trim((string) ($input['description'] ?? ''));
        $len = mb_strlen($description);
        if ($len < 10 || $len > 2000) {
            $errors['description'] = 'Описание: от 10 до 2000 символов.';
        }
        $data['description'] = $description;

        $year = filter_var($input['founded_year'] ?? null, FILTER_VALIDATE_INT);
        if ($year === false || $year < 1990 || $year > $currentYear) {
            $errors['founded_year'] = "Год основания: от 1990 до {$currentYear}.";
            $year = 0;
        }
        $data['founded_year'] = $year;

        $website = trim((string) ($input['website'] ?? ''));
        $scheme = strtolower((string) parse_url($website, PHP_URL_SCHEME));
        if (mb_strlen($website) > 255 || filter_var($website, FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
            $errors['website'] = 'Укажите корректный адрес сайта (http:// или https://).';
        }
        $data['website'] = $website;

        foreach (Criterion::cases() as $c) {
            $raw = str_replace(',', '.', trim((string) ($input[$c->value] ?? '')));
            if ($raw === '' || !is_numeric($raw) || (float) $raw < 0 || (float) $raw > 100) {
                $errors[$c->value] = $c->label() . ': число от 0 до 100.';
                $data[$c->value] = 0.0;
                continue;
            }
            $data[$c->value] = (float) $raw;
        }

        return ['data' => $data, 'errors' => $errors];
    }
}
