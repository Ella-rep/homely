<?php

namespace App\Command;

use App\Entity\RoomTask;
use App\Repository\FoyerRepository;
use App\Repository\RoomTaskRepository;
use App\Service\Dirtiness;
use App\Service\PushNotifier;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:push:overdue-tasks',
    description: 'Notifie les membres de chaque foyer des tâches en retard (à planifier une fois par jour).',
)]
final class PushOverdueTasksCommand extends Command
{
    private const MAX_LISTED = 3;

    public function __construct(
        private readonly FoyerRepository $foyerRepository,
        private readonly RoomTaskRepository $roomTaskRepository,
        private readonly PushNotifier $notifier,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Affiche ce qui serait envoyé sans rien envoyer.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');

        if (!$dryRun && !$this->notifier->isEnabled()) {
            $io->error('Clés VAPID manquantes (VAPID_PUBLIC_KEY / VAPID_PRIVATE_KEY / VAPID_SUBJECT).');

            return Command::FAILURE;
        }

        foreach ($this->foyerRepository->findAll() as $foyer) {
            $groups = Dirtiness::groupByStatus($this->roomTaskRepository->findByFoyer($foyer));
            /** @var RoomTask[] $overdue */
            $overdue = $groups[Dirtiness::STATUS_OVERDUE];
            if ($overdue === []) {
                continue;
            }

            $count = \count($overdue);
            $title = $count === 1 ? '1 tâche en retard' : sprintf('%d tâches en retard', $count);
            $listed = array_map(
                static fn (RoomTask $task): string => sprintf('%s : %s', $task->getRoom()?->getLabel() ?? '?', $task->getLabel()),
                \array_slice($overdue, 0, self::MAX_LISTED),
            );
            $body = implode(' · ', $listed).($count > self::MAX_LISTED ? ' …' : '');

            $io->writeln(sprintf('[%s] %s — %s', $foyer->getName(), $title, $body));

            if (!$dryRun) {
                $this->notifier->notify($foyer->getUsers(), $title, $body, '/', 'overdue-'.$foyer->getId());
            }
        }

        if (!$dryRun) {
            $io->success(sprintf('%d notification(s) envoyée(s).', $this->notifier->flush()));
        }

        return Command::SUCCESS;
    }
}
