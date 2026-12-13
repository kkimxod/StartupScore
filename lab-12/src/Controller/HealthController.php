<?php

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class HealthController
{
    #[Route('/health', methods: ['GET'])]
    public function health(Connection $db): JsonResponse
    {
        $dbOk = true;
        try {
            $db->executeQuery('SELECT 1');
        } catch (\Throwable) {
            $dbOk = false;
        }

        return new JsonResponse([
            'status' => $dbOk ? 'ok' : 'error',
            'checks' => ['app' => 'ok', 'database' => $dbOk ? 'ok' : 'fail'],
        ], $dbOk ? 200 : 503);
    }
}
