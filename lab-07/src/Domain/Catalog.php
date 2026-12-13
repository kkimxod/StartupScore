<?php
declare(strict_types=1);

namespace App\Domain;

/**
 * Поиск, сортировка и постраничный вывод.
 * Все методы чистые: получают список и возвращают новый список, ничего не меняя снаружи.
 */
final class Catalog
{
    /**
     * Поиск по названию без учёта регистра.
     * Пустой запрос возвращает список без изменений.
     */
    public function filter(array $rows, string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return array_values($rows);
        }

        return array_values(array_filter(
            $rows,
            static fn (array $row) => mb_stripos((string) $row['name'], $query) !== false,
        ));
    }

    /**
     * Сортировка списка.
     * Допустимые варианты: score_desc, score_asc, name, year_desc.
     * Неизвестный ключ заменяется на score_desc.
     */
    public function sort(array $rows, string $key): array
    {
        $rows = array_values($rows);
        usort($rows, static function (array $a, array $b) use ($key): int {
            return match ($key) {
                'score_asc' => $a['score'] <=> $b['score'],
                'name' => strcasecmp((string) $a['name'], (string) $b['name']),
                'year_desc' => $b['founded_year'] <=> $a['founded_year'],
                default => $b['score'] <=> $a['score'],
            };
        });
        return $rows;
    }

    /**
     * Делит список на страницы.
     * Возвращает: элементы текущей страницы, общее число, номер страницы и всего страниц.
     * Номер страницы всегда в допустимых пределах (от 1 до pages).
     */
    public function paginate(array $rows, int $page, int $perPage = 6): array
    {
        $perPage = max(1, $perPage);
        $total = count($rows);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        return [
            'items' => array_slice($rows, $offset, $perPage),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'perPage' => $perPage,
        ];
    }
}
