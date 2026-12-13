<?php
declare(strict_types=1);

namespace App\Controller;

use App\Domain\Review;
use App\Repository\ReviewRepositoryInterface;
use App\Repository\StartupRepositoryInterface;
use App\Security\Auth;

final class ReviewController extends AbstractController
{
    public function __construct(
        \App\View\View $view,
        \App\Http\Session $session,
        private readonly ReviewRepositoryInterface $reviews,
        private readonly StartupRepositoryInterface $startups,
        Auth $auth,
    ) {
        parent::__construct($view, $session, $auth);
    }

    /** POST /startups/{id}/reviews */
    public function create(array $params, array $query, array $post): array
    {
        $user = $this->auth->user();
        if ($user === null) {
            return $this->redirect('/login');
        }
        if (!$this->session->isValidToken($post['_csrf'] ?? null)) {
            return $this->render('Ошибка', 'error', ['message' => 'Неверный CSRF-токен.'], 419);
        }

        $id = (int) ($params['id'] ?? 0);
        $startup = $this->startups->find($id);
        if ($startup === null) {
            return $this->render('Не найдено', 'error', ['message' => 'Стартап не найден.'], 404);
        }

        $rating = Review::validateRating($post['rating'] ?? null);
        $text = is_string($post['text'] ?? null) ? $post['text'] : '';
        $error = $rating === null ? 'Поставьте оценку от 1 до 5.' : Review::validateText($text);
        if ($error !== null) {
            $this->session->flash('error', $error);
            return $this->redirect('/startups/' . $id . '#reviews');
        }
        if ($this->reviews->findByUser($id, (int) $user['id']) !== null) {
            $this->session->flash('error', 'Вы уже оставляли отзыв об этом стартапе.');
            return $this->redirect('/startups/' . $id . '#reviews');
        }

        $this->reviews->create($id, (int) $user['id'], $rating, trim($text));
        $this->session->flash('success', 'Спасибо, отзыв опубликован.');
        return $this->redirect('/startups/' . $id . '#reviews');
    }

    /** POST /reviews/{id}/delete */
    public function delete(array $params, array $query, array $post): array
    {
        $user = $this->auth->user();
        if ($user === null) {
            return $this->redirect('/login');
        }
        if (!$this->session->isValidToken($post['_csrf'] ?? null)) {
            return $this->render('Ошибка', 'error', ['message' => 'Неверный CSRF-токен.'], 419);
        }

        $review = $this->reviews->find((int) ($params['id'] ?? 0));
        if ($review === null) {
            return $this->render('Не найдено', 'error', ['message' => 'Отзыв не найден.'], 404);
        }
        $isAdmin = ($user['role'] ?? '') === 'admin';
        if (!$isAdmin && (int) $user['id'] !== $review->userId) {
            return $this->render('Запрещено', 'error', ['message' => 'Можно удалять только свои отзывы.'], 403);
        }

        $this->reviews->delete($review->id);
        $this->session->flash('success', 'Отзыв удалён.');
        return $this->redirect('/startups/' . $review->startupId . '#reviews');
    }
}