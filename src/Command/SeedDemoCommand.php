<?php

namespace App\Command;

use App\DataFixtures\AppFixtures;
use App\Entity\Category;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\When;

#[When(env: 'dev')]
#[AsCommand(name: 'app:seed-demo', description: 'Create demo accounts and products only in an empty store.')]
final class SeedDemoCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private AppFixtures $fixtures)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        foreach ([User::class, Category::class, Product::class] as $entity) {
            if ($this->em->getRepository($entity)->count([]) > 0) {
                $output->writeln('Existing store detected. Skipping demo data.');

                return Command::SUCCESS;
            }
        }

        $this->fixtures->load($this->em);
        $output->writeln('Created the MusicStore demo catalog and accounts.');

        return Command::SUCCESS;
    }
}
