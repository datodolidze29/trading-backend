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
    // EntityManager = Doctrine's door to the database
    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    // Declare the 3 arguments: app:alert-add BTC 95000 above
    protected function configure(): void
    {
        $this->addArgument("coin", InputArgument::REQUIRED);
        $this->addArgument("price", InputArgument::REQUIRED);
        $this->addArgument("direction", InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $alert = new Alert();
        $alert->setCoin(strtoupper($input->getArgument("coin"))); // "btc" -> "BTC"
        $alert->setPrice($input->getArgument("price")); // decimal = string, no casting
        $alert->setDirection($input->getArgument("direction"));
        $alert->setTriggered(false);
        $alert->setCreatedAt(new \DateTimeImmutable());

        $this->em->persist($alert); // "Doctrine, track this object"
        $this->em->flush(); // actually runs the INSERT

        $output->writeln("Saved alert #{$alert->getId()}");
        return Command::SUCCESS;
    }
}
