<?php
declare(strict_types=1);

namespace App\Controller;

use App\Entity\Startup;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $startups = $em->createQueryBuilder()
            ->select('s')
            ->from(Startup::class, 's')
            ->orderBy('s.score', 'DESC')
            ->addOrderBy('s.name', 'ASC')
            ->getQuery()
            ->getResult();

        $avg = $em->createQuery('SELECT AVG(s.score) FROM ' . Startup::class . ' s')
            ->getSingleScalarResult();

        return $this->render('home/index.html.twig', [
            'startups' => $startups,
            'total' => count($startups),
            'averageScore' => round((float) $avg, 2),
        ]);
    }
}
