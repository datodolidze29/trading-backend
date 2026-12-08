<?php
namespace App\Command;

use App\Repository\AlertRepository;
use App\Service\PriceStore; // NEW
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
        private PriceStore $prices,
    ) {
        // NEW
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $client = null;
        $prev = [];
        $active = [];
        $lastLoad = 0;
        $lastPing = time();

        while (true) {
            try {
                if ($client === null) {
                    $client = $this->connect();
                    $output->writeln("Connected");
                }

                if (time() - $lastLoad >= 5) {
                    $this->em->clear();
                    $active = $this->alerts->findBy(["triggered" => false]);
                    $lastLoad = time();
                }

                if (time() - $lastPing >= 30) {
                    $client->text(json_encode(["method" => "ping"]));
                    $lastPing = time();
                }

                $msg = json_decode($client->receive()->getContent(), true);
                if (($msg["channel"] ?? null) !== "trades") {
                    continue;
                }

                $trade = $msg["data"][0];
                $coin = $trade["coin"];
                $new = (float) $trade["px"];
                $old = $prev[$coin] ?? null;
                $prev[$coin] = $new;
                $this->prices->save($coin, $new); // NEW: share the live price via Redis
                if ($old === null) {
                    continue;
                }

                foreach ($active as $alert) {
                    if ($alert->getCoin() !== $coin || $alert->isTriggered()) {
                        continue;
                    }

                    $target = (float) $alert->getPrice();
                    $up = $alert->getDirection() === "above" && $old < $target && $new >= $target;
                    $down = $alert->getDirection() === "below" && $old > $target && $new <= $target;

                    if ($up || $down) {
                        $alert->setTriggered(true);
                        $this->em->flush();
                        $this->notifier->send(
                            "🚨 {$coin} crossed {$alert->getDirection()} {$alert->getPrice()} (now {$new})",
                        );
                        $output->writeln("Fired alert #{$alert->getId()}");
                    }
                }
            } catch (\Throwable $e) {
                $output->writeln("<error>Connection problem: {$e->getMessage()}. Retrying in 2s...</error>");
                $client = null;
                $prev = [];
                sleep(2);
            }
        }
    }

    private function connect(): Client
    {
        $client = new Client("wss://api.hyperliquid.xyz/ws");
        $client->setTimeout(30);
        foreach (["BTC", "ETH", "SOL"] as $coin) {
            $client->text(
                json_encode(["method" => "subscribe", "subscription" => ["type" => "trades", "coin" => $coin]]),
            );
        }
        return $client;
    }
}
