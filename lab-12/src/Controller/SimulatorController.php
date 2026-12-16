<?php

namespace App\Controller;

use App\Service\WeightedScoreService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SimulatorController extends AbstractController
{
    #[Route('/simulator', name: 'app_simulator')]
    public function index(Request $request, WeightedScoreService $scoreService): Response
    {
        $criteria = ["Команда", "Рынок", "Продукт", "Трекшн"];

        $scores = $request->query->all("scores");
        $weights = $request->query->all("weights");

        if (count($scores) !== count($criteria)) {
            $scores = [8, 7, 9, 6];
        }
        if (count($weights) !== count($criteria)) {
            $weights = [30, 25, 25, 20];
        }

        $result = null;
        if ($request->query->has("run")) {
            $result = $scoreService->weightedAverage(
                array_map("floatval", $scores),
                array_map("floatval", $weights)
            );
        }

        return $this->render('simulator/index.html.twig', [
            'criteria' => $criteria,
            'scores' => $scores,
            'weights' => $weights,
            'result' => $result,
        ]);
    }
}
