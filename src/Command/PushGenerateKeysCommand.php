<?php

namespace App\Command;

use Minishlink\WebPush\VAPID;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:push:generate-keys',
    description: 'Génère une paire de clés VAPID pour les notifications push (à copier dans .env.local).',
)]
final class PushGenerateKeysCommand extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $keys = VAPID::createVapidKeys();

        $io->writeln('# À ajouter dans .env.local sur le serveur (ne jamais committer la clé privée)');
        $io->writeln('VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $io->writeln('VAPID_PRIVATE_KEY='.$keys['privateKey']);
        $io->writeln('VAPID_SUBJECT=mailto:ton@email.fr');
        $io->newLine();
        $io->note('Changer ces clés plus tard invalide tous les abonnements existants (chaque appareil doit se réabonner).');

        return Command::SUCCESS;
    }
}
