<?php
namespace App\Command;

use App\Entity\Alert;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: "app:alert-add", description: "Saves a price alert")]
class AlertAddCommand extends Command
{
    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument("coin", InputArgument::REQUIRED);
        $this->addArgument("price", InputArgument::REQUIRED);
        $this->addArgument("direction", InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $coin = $input->getArgument("coin");
        $price = $input->getArgument("price");
        $direction = $input->getArgument("direction");

        // NEW: one call, same rules as the API
        if ($error = Alert::validate($coin, $price, $direction)) {
            $output->writeln("<error>{$error}</error>");
            return Command::INVALID;
        }

        $alert = new Alert();
        $alert->setCoin(strtoupper($coin));
        $alert->setPrice($price);
        $alert->setDirection(strtolower($direction));
        $alert->setTriggered(false);
        $alert->setCreatedAt(new \DateTimeImmutable());

        $this->em->persist($alert);
        $this->em->flush();

        $output->writeln("<info>Saved alert #{$alert->getId()}</info>");
        return Command::SUCCESS;
    }
}
