<?php
declare(strict_types=1);

namespace App\Controller;

use App\Domain\Catalog;
use App\Domain\Criterion;
use App\Domain\ScoreCalculator;
use App\Http\Session;
use App\Security\Auth;
use App\Repository\ReviewRepositoryInterface;
use App\Repository\StartupRepositoryInterface;
use App\Validation\StartupValidator;
use App\View\View;

final class StartupController extends AbstractController
{
    public function __construct(
        View $view,
        Session $session,
        private readonly StartupRepositoryInterface $startups,
        ?Auth $auth = null,
        private readonly StartupValidator $validator = new StartupValidator(),
        private readonly ?ReviewRepositoryInterface $reviews = null,
    ) {
        parent::__construct($view, $session, $auth);
    }

    /** Добавлять и редактировать стартапы может только вошедший пользователь. */
    private function requireLogin(): ?array
    {
        if ($this->auth?->check() === true) {
            return null;
        }
        return $this->error(403, 'Войдите в систему, чтобы изменять стартапы.');
    }

    /** Удалять стартапы может только администратор. */
    private function requireAdmin(): ?array
    {
        if ($this->auth?->isAdmin() === true) {
            return null;
        }
        return $this->error(403, 'Удалять стартапы может только администратор.');
    }

    public function home(array $params, array $query, array $post): array
    {
        $all = $this->startups->ranking();
        $categories = array_values(array_unique(array_column($all, 'category')));
        sort($categories);

        // Читаем параметры из адреса: категория, поиск, сортировка, номер страницы.
        $selected = isset($query['category']) && is_string($query['category']) ? $query['category'] : '';
        $search = isset($query['q']) && is_string($query['q']) ? trim($query['q']) : '';
        $sort = isset($query['sort']) && is_string($query['sort']) ? $query['sort'] : 'score_desc';
        $page = isset($query['page']) ? (int) $query['page'] : 1;

        $catalog = new Catalog();

        // Сначала отбираем по категории, потом по слову, затем сортируем и делим на страницы.
        $rows = $selected === ''
            ? $all
            : array_values(array_filter($all, static fn (array $r) => $r['category'] === $selected));
        $rows = $catalog->filter($rows, $search);
        $rows = $catalog->sort($rows, $sort);
        $pagination = $catalog->paginate($rows, $page, 6);

        $count = count($all);
        $stats = [
            'count' => $count,
            'average' => $count > 0 ? round(array_sum(array_column($all, 'score')) / $count, 2) : 0.0,
            'top' => $count > 0 ? $all[0] : null,
            'categories' => count($categories),
        ];

        return $this->render('Рейтинг стартапов', 'home', [
            'rows' => $pagination['items'],
            'pagination' => $pagination,
            'categories' => $categories,
            'selected' => $selected,
            'search' => $search,
            'sort' => $sort,
            'stats' => $stats,
        ]);
    }

    public function show(array $params, array $query, array $post): array
    {
        $row = $this->startups->find((int) $params['id']);
        if ($row === null) {
            return $this->error(404, 'Стартап не найден.');
        }
        $calc = (new ScoreCalculator())->calculate($row);

        // Отзывы: средняя оценка пользователей и признак «уже оставлял».
        $reviews = [];
        $average = 0.0;
        $canReview = false;
        if ($this->reviews !== null) {
            $reviews = $this->reviews->forStartup($row['id']);
            $average = $this->reviews->average($row['id']);
            $user = $this->auth?->user();
            $canReview = $user !== null
                && $this->reviews->findByUser($row['id'], (int) $user['id']) === null;
        }

        return $this->render($row['name'], 'startup', [
            'startup' => $row,
            'calc' => $calc,
            'reviews' => $reviews,
            'reviewAverage' => $average,
            'canReview' => $canReview,
        ]);
    }

    public function newForm(array $params, array $query, array $post): array
    {
        if (($denied = $this->requireLogin()) !== null) {
            return $denied;
        }
        $values = ['name' => '', 'category_id' => '', 'description' => '', 'founded_year' => date('Y'), 'website' => 'https://'];
        foreach (Criterion::cases() as $c) {
            $values[$c->value] = '50';
        }
        return $this->form('Новый стартап', '/startups', false, $values, []);
    }

    public function create(array $params, array $query, array $post): array
    {
        if (($denied = $this->requireLogin()) !== null) {
            return $denied;
        }
        if (!$this->session->isValidToken($post['_csrf'] ?? null)) {
            return $this->error(403, 'Недействительный CSRF-токен. Обновите страницу и повторите действие.');
        }
        $result = $this->check($post, null);
        if ($result['errors'] !== []) {
            return $this->form('Новый стартап', '/startups', false, $post, $result['errors'], 422);
        }
        $id = $this->startups->create($this->withScore($result['data']));
        $this->session->flash('success', 'Стартап добавлен, оценка рассчитана автоматически.');

        return $this->redirect('/startups/' . $id);
    }

    public function editForm(array $params, array $query, array $post): array
    {
        if (($denied = $this->requireLogin()) !== null) {
            return $denied;
        }
        $id = (int) $params['id'];
        $row = $this->startups->find($id);
        if ($row === null) {
            return $this->error(404, 'Стартап не найден.');
        }
        $values = [
            'name' => $row['name'], 'category_id' => (string) $row['category_id'], 'description' => $row['description'],
            'founded_year' => (string) $row['founded_year'], 'website' => $row['website'],
        ];
        foreach (Criterion::cases() as $c) {
            $values[$c->value] = (string) $row[$c->value];
        }
        return $this->form('Редактирование: ' . $row['name'], "/startups/{$id}/edit", true, $values, []);
    }

    public function update(array $params, array $query, array $post): array
    {
        if (($denied = $this->requireLogin()) !== null) {
            return $denied;
        }
        $id = (int) $params['id'];
        if (!$this->session->isValidToken($post['_csrf'] ?? null)) {
            return $this->error(403, 'Недействительный CSRF-токен. Обновите страницу и повторите действие.');
        }
        if ($this->startups->find($id) === null) {
            return $this->error(404, 'Стартап не найден.');
        }
        $result = $this->check($post, $id);
        if ($result['errors'] !== []) {
            return $this->form('Редактирование стартапа', "/startups/{$id}/edit", true, $post, $result['errors'], 422);
        }
        $this->startups->update($id, $this->withScore($result['data']));
        $this->session->flash('success', 'Изменения сохранены, оценка пересчитана.');

        return $this->redirect('/startups/' . $id);
    }

    public function delete(array $params, array $query, array $post): array
    {
        if (($denied = $this->requireAdmin()) !== null) {
            return $denied;
        }
        $id = (int) $params['id'];
        if (!$this->session->isValidToken($post['_csrf'] ?? null)) {
            return $this->error(403, 'Недействительный CSRF-токен. Обновите страницу и повторите действие.');
        }
        if ($this->startups->find($id) === null) {
            return $this->error(404, 'Стартап не найден.');
        }
        $this->startups->delete($id);
        $this->session->flash('success', 'Стартап удалён.');

        return $this->redirect('/');
    }

    public function apiList(array $params, array $query, array $post): array
    {
        return $this->json(200, ['data' => $this->startups->ranking()]);
    }

    public function apiShow(array $params, array $query, array $post): array
    {
        $row = $this->startups->find((int) $params['id']);
        return $row === null
            ? $this->json(404, ['error' => 'Стартап не найден'])
            : $this->json(200, ['data' => $row]);
    }

    /** @return array{data:array<string,mixed>,errors:array<string,string>} */
    private function check(array $post, ?int $exceptId): array
    {
        $ids = array_map(static fn (array $c) => (int) $c['id'], $this->startups->categories());
        $result = $this->validator->validate($post, $ids, (int) date('Y'));
        if (!isset($result['errors']['name']) && $this->startups->nameExists($result['data']['name'], $exceptId)) {
            $result['errors']['name'] = 'Стартап с таким названием уже существует.';
        }
        return $result;
    }

    /** @param array<string,mixed> $data */
    private function withScore(array $data): array
    {
        $calc = (new ScoreCalculator())->calculate($data);
        return $data + ['score' => $calc['score'], 'rating' => $calc['rating']];
    }

    /** @param array<string,mixed> $values @param array<string,string> $errors */
    private function form(string $title, string $action, bool $isEdit, array $values, array $errors, int $status = 200): array
    {
        return $this->render($title, 'form', [
            'heading' => $title,
            'action' => $action,
            'isEdit' => $isEdit,
            'values' => $values,
            'errors' => $errors,
            'categories' => $this->startups->categories(),
        ], $status);
    }
}
