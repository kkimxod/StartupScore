<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class FrontendSandboxController extends AbstractController
{
    #[Route('/sandbox/ajax', name: 'sandbox_ajax', methods: ['GET'])]
    public function index(): Response
    {
        $response = $this->render('sandbox/ajax.html.twig');

        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
