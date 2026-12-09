<?php
namespace App\Controller;

use App\Entity\Alert;
use App\Repository\AlertRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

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
        $coin = (string) ($body["coin"] ?? "");
        $price = (string) ($body["price"] ?? "");
        $direction = (string) ($body["direction"] ?? "");

        // NEW: same rules as the command, written once in Alert::validate()
        if ($error = Alert::validate($coin, $price, $direction)) {
            return $this->json(["error" => $error], 400); // NEW: the real reason, not just "Invalid alert"
        }

        $alert = new Alert();
        $alert->setCoin(strtoupper($coin)); // NEW: normalize after validating
        $alert->setPrice($price);
        $alert->setDirection(strtolower($direction)); // NEW
        $alert->setTriggered(false);
        $alert->setCreatedAt(new \DateTimeImmutable());
        $this->em->persist($alert);
        $this->em->flush();

        return $this->json($this->toArray($alert), 201);
    }

    // DELETE /api/alerts/5
    #[Route("/{id}", methods: ["DELETE"])]
    public function delete(Alert $alert): JsonResponse
    {
        $this->em->remove($alert);
        $this->em->flush();
        return new JsonResponse(null, 204);
    }

    private function toArray(Alert $a): array
    {
        return [
            "id" => $a->getId(),
            "coin" => $a->getCoin(),
            "price" => (float) $a->getPrice(),
            "direction" => $a->getDirection(),
            "triggered" => $a->isTriggered(),
        ];
    }
}
