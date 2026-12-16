<?php

namespace App\Controller;

use App\Entity\Review;
use App\Entity\Startup;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(EntityManagerInterface $em): Response
    {
        $startups = $em->getRepository(Startup::class)->findBy([], ["score" => "DESC"]);
        $total = count($startups);
        $avg = $total > 0 ? array_sum(array_map(fn ($s) => $s->score, $startups)) / $total : 0.0;
        $top = array_slice($startups, 0, 3);

        $reviewStats = $em->createQuery(
            'SELECT r.status AS status, COUNT(r.id) AS cnt FROM ' . Review::class . ' r GROUP BY r.status'
        )->getArrayResult();

        $reviewTotal = $em->getRepository(Review::class)->count([]);

        return $this->render('dashboard/index.html.twig', [
            'total' => $total,
            'avg' => $avg,
            'top' => $top,
            'reviewStats' => $reviewStats,
            'reviewTotal' => $reviewTotal,
        ]);
    }
}
