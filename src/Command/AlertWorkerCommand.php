<?php
namespace App\Command;

use App\Repository\AlertRepository;
use App\Service\TelegramNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use WebSocket\Client;

#[AsCommand(name: "app:alert-worker", description: "Streams prices and fires Telegram alerts")]
class AlertWorkerCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private AlertRepository $alerts,
        private TelegramNotifier $notifier,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Same socket and subscribe messages as the frontend, just in PHP
        $client = new Client("wss://api.hyperliquid.xyz/ws");
        $client->setTimeout(30);
        foreach (["BTC", "ETH", "SOL"] as $coin) {
            $client->text(
                json_encode(["method" => "subscribe", "subscription" => ["type" => "trades", "coin" => $coin]]),
            );
        }
        $output->writeln("Worker started");

        $prev = []; // last price per coin, like prevPriceRef
        $active = []; // untriggered alerts, reloaded every 5s
        $lastLoad = 0;
        $lastPing = time();

        while (true) {
            // Reload alerts every 5s, so new ones from app:alert-add get picked up
            if (time() - $lastLoad >= 5) {
                $this->em->clear(); // forget cached objects, or Doctrine returns stale data
                $active = $this->alerts->findBy(["triggered" => false]);
                $lastLoad = time();
            }

            // Hyperliquid closes connections that send nothing for 60s, so ping every 30s
            if (time() - $lastPing >= 30) {
                $client->text(json_encode(["method" => "ping"]));
                $lastPing = time();
            }

            // Wait for the next message (this line blocks until one arrives)
            $msg = json_decode($client->receive()->getContent(), true);
            if (($msg["channel"] ?? null) !== "trades") {
                continue;
            } // skip pong, subscriptionResponse

            $trade = $msg["data"][0];
            $coin = $trade["coin"];
            $new = (float) $trade["px"];
            $old = $prev[$coin] ?? null;
            $prev[$coin] = $new;
            if ($old === null) {
                continue;
            } // first trade for this coin, nothing to compare yet

            // Same crossing logic as Alerts.tsx
            foreach ($active as $alert) {
                if ($alert->getCoin() !== $coin || $alert->isTriggered()) {
                    continue;
                }

                $target = (float) $alert->getPrice();
                $up = $alert->getDirection() === "above" && $old < $target && $new >= $target;
                $down = $alert->getDirection() === "below" && $old > $target && $new <= $target;

                if ($up || $down) {
                    $alert->setTriggered(true);
                    $this->em->flush(); // save triggered = 1, so it never fires again
                    $this->notifier->send(
                        "🚨 {$coin} crossed {$alert->getDirection()} {$alert->getPrice()} (now {$new})",
                    );
                    $output->writeln("Fired alert #{$alert->getId()}");
                }
            }
        }
    }
}
