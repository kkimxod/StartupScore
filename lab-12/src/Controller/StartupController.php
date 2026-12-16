<?php

namespace App\Controller;

use App\Entity\Review;
use App\Entity\Startup;
use App\Service\WeightedScoreService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class StartupController extends AbstractController
{
    #[Route('/startup/{id}', name: 'app_startup_show', requirements: ['id' => '\d+'])]
    public function show(int $id, EntityManagerInterface $em, WeightedScoreService $scoreService): Response
    {
        $startup = $em->getRepository(Startup::class)->find($id);

        if (!$startup) {
            throw $this->createNotFoundException('Стартап не найден');
        }

        $reviews = $em->getRepository(Review::class)->findBy(
            ['startup' => $startup],
            ['createdAt' => 'DESC']
        );

        $calculated = $scoreService->calculateForReviews($reviews);
        $displayScore = $calculated > 0.0 ? $calculated : $startup->score;

        return $this->render('startup/show.html.twig', [
            'startup' => $startup,
            'reviews' => $reviews,
            'calculatedScore' => $calculated,
            'displayScore' => $displayScore,
        ]);
    }
}
