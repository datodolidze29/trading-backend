<?php
namespace App\Controller;

use App\Service\PriceStore;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;

class StreamController extends AbstractController
{
    // GET /api/stream -> keeps the connection open and pushes every price
    #[Route("/api/stream", methods: ["GET"])]
    public function prices(PriceStore $prices): StreamedResponse
    {
        $response = new StreamedResponse(function () use ($prices) {
            set_time_limit(0); // this request runs as long as the browser stays
            $prices->listen(function (string $payload) {
                echo "data: {$payload}\n\n"; // the SSE format: "data: ..." plus a blank line
                @ob_flush();
                flush(); // send it NOW, don't buffer it
                return !connection_aborted(); // false = browser closed, so stop
            });
        });

        $response->headers->set("Content-Type", "text/event-stream"); // tells the browser it's SSE
        $response->headers->set("Cache-Control", "no-cache");
        return $response;
    }
}
