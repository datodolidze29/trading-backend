<?php
namespace App\Service;

use Predis\Client;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// One place that knows how prices are stored in Redis
class PriceStore
{
    private Client $redis;

    public function __construct(#[Autowire("%env(REDIS_URL)%")] string $redisUrl)
    {
        $this->redis = new Client($redisUrl);
    }

    // Called by the worker on every trade
    public function save(string $coin, float $price): void
    {
        $data = json_encode(["coin" => $coin, "price" => $price, "time" => time()]);
        $this->redis->set("price:{$coin}", $data); // latest price, anyone can GET it
        $this->redis->publish("prices", $data); // broadcast to anyone listening right now
    }

    // Called by the API; null if the worker never saved this coin
    public function get(string $coin): ?array
    {
        $data = $this->redis->get("price:{$coin}");
        return $data ? json_decode($data, true) : null;
    }
}
