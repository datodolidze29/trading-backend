<?php
namespace App\Controller;

use App\Entity\Alert;
use App\Repository\AlertRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route; // every route below starts with /api/alerts

#[Route("/api/alerts")]
class AlertController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private AlertRepository $alerts) {}

    // GET /api/alerts -> list all alerts, newest first
    #[Route("", methods: ["GET"])]
    public function list(): JsonResponse
    {
        $all = $this->alerts->findBy([], ["id" => "DESC"]);
        return $this->json(array_map(fn(Alert $a) => $this->toArray($a), $all));
    }

    // POST /api/alerts  body: {"coin":"BTC","price":47500,"direction":"above"}
    #[Route("", methods: ["POST"])]
    public function create(Request $request): JsonResponse
    {
        $body = json_decode($request->getContent(), true) ?? [];
        $coin = strtoupper($body["coin"] ?? "");
        $price = (string) ($body["price"] ?? "");
        $direction = $body["direction"] ?? "";

        // Never trust input from the browser: same checks as your command
        if ($coin === "" || !is_numeric($price) || !in_array($direction, ["above", "below"], true)) {
            return $this->json(["error" => "Invalid alert"], 400); // 400 = bad request
        }

        $alert = new Alert();
        $alert->setCoin($coin);
        $alert->setPrice($price);
        $alert->setDirection($direction);
        $alert->setTriggered(false);
        $alert->setCreatedAt(new \DateTimeImmutable());
        $this->em->persist($alert);
        $this->em->flush();

        return $this->json($this->toArray($alert), 201); // 201 = created
    }

    // DELETE /api/alerts/5 -> Symfony finds Alert #5 for you from {id}
    #[Route("/{id}", methods: ["DELETE"])]
    public function delete(Alert $alert): JsonResponse
    {
        $this->em->remove($alert);
        $this->em->flush();
        return new JsonResponse(null, 204); // 204 = done, nothing to return
    }

    // Turns an entity into plain JSON-friendly data
    private function toArray(Alert $a): array
    {
        return [
            "id" => $a->getId(),
            "coin" => $a->getCoin(),
            "price" => (float) $a->getPrice(), // number for the frontend
            "direction" => $a->getDirection(),
            "triggered" => $a->isTriggered(),
        ];
    }
}
