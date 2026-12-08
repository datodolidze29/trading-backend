<?php
namespace App\Controller;

use App\Service\PriceStore;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class PriceController extends AbstractController
{
    // GET /api/prices -> all coins at once, read from Redis
    #[Route("/api/prices", methods: ["GET"])]
    public function all(PriceStore $prices): JsonResponse
    {
        $result = [];
        foreach (["BTC", "ETH", "SOL"] as $coin) {
            $result[$coin] = $prices->get($coin); // adds one key per loop: BTC, ETH, SOL
        }
        return $this->json($result);
    }

    // GET /api/prices/BTC -> one coin's latest price, read from Redis
    #[Route("/api/prices/{coin}", methods: ["GET"])]
    public function show(string $coin, PriceStore $prices): JsonResponse
    {
        $price = $prices->get(strtoupper($coin));
        if ($price === null) {
            return $this->json(["error" => "No price yet. Is the worker running?"], 404);
        }
        return $this->json($price);
    }
}
