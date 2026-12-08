<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use App\Service\TelegramNotifier;

#[AsCommand(name: "app:telegram-test", description: "Sends a test message to Telegram")]
class TelegramTestCommand extends Command
{
    // Symfony injects these automatically (dependency injection)
    public function __construct(private TelegramNotifier $notifier)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Telegram's sendMessage API; getContent() throws if Telegram returns an error
        $this->notifier->send("hello from service");

        $output->writeln("Sent!");
        return Command::SUCCESS;
    }
}
