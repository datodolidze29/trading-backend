<?php
namespace App\Service;

use Predis\Client;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class PriceStore
{
    private Client $redis;

    public function __construct(#[Autowire("%env(REDIS_URL)%")] private string $redisUrl)
    {
        $this->redis = new Client($redisUrl);
    }

    public function save(string $coin, float $price): void
    {
        $data = json_encode(["coin" => $coin, "price" => $price, "time" => time()]);
        $this->redis->set("price:{$coin}", $data);
        $this->redis->publish("prices", $data);
    }

    public function get(string $coin): ?array
    {
        $data = $this->redis->get("price:{$coin}");
        return $data ? json_decode($data, true) : null;
    }

    // NEW: calls $onPrice for every published price, until $onPrice returns false
    public function listen(callable $onPrice): void
    {
        // A subscribed connection can't run other commands, so it gets its own client.
        // read_write_timeout=0 means "wait forever for the next message".
        $client = new Client($this->redisUrl . "?read_write_timeout=0");
        $loop = $client->pubSubLoop();
        $loop->subscribe("prices");

        foreach ($loop as $message) {
            if ($message->kind !== "message") {
                continue;
            } // skip the "subscribed" confirmation
            if ($onPrice($message->payload) === false) {
                $loop->stop(); // the browser left, so stop listening
                break;
            }
        }
    }
}
