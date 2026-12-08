<?php
// src/Service/TelegramNotifier.php
namespace App\Service;

// TODO: the use lines you need (look at the command's imports)
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
class TelegramNotifier
{
    public function __construct(
        private HttpClientInterface $http,
        #[Autowire("%env(TELEGRAM_BOT_TOKEN)%")] private string $token,
        #[Autowire("%env(TELEGRAM_CHAT_ID)%")] private string $chatId,
    ) {}

    public function send(string $text): void
    {
        // TODO: the request() call from the command, with $text instead of the hardcoded message
        $this->http
            ->request("POST", "https://api.telegram.org/bot{$this->token}/sendMessage", [
                "json" => ["chat_id" => $this->chatId, "text" => $text],
            ])
            ->getContent();
    }
}
