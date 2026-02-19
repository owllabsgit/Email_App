<?php

namespace App\Command;

use App\Repository\ScheduledEmailRepository;
use App\Service\DynamicMailerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Lock\LockFactory;

#[AsCommand(
    name: 'app:send-scheduled-emails',
    description: 'Envoie les emails planifiés'
)]
class SendScheduledEmailsCommand extends Command
{
    public function __construct(
        private ScheduledEmailRepository $repository,
        private EntityManagerInterface $em,
        private DynamicMailerService $mailer,
        private LockFactory $lockFactory
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $lock = $this->lockFactory->createLock('send_scheduled_emails');

        if (!$lock->acquire()) {
            $output->writeln('⚠️ Commande déjà en cours.');
            return Command::SUCCESS;
        }

        $emails = $this->repository->findPendingEmails(100);

        if (!$emails) {
            $output->writeln('✅ Aucun email à envoyer.');
            return Command::SUCCESS;
        }

        $output->writeln('📧 ' . count($emails) . ' emails à traiter...');

        $success = 0;
        $failed  = 0;

        foreach ($emails as $scheduledEmail) {

            try {

                $this->mailer->send(
                    $scheduledEmail->getSender(),
                    $scheduledEmail->getRecipient(),
                    $scheduledEmail->getSubject(),
                    $scheduledEmail->getContent(),
                    $scheduledEmail->isHtml()
                );

                $scheduledEmail->setStatus('sent');
                $scheduledEmail->setSentAt(new \DateTime());
                $success++;

            } catch (\Exception $e) {

                $scheduledEmail->setStatus('failed');
                $scheduledEmail->setErrorMessage($e->getMessage());
                $failed++;
            }
        }

        $this->em->flush();

        $output->writeln("🎉 Terminé : $success envoyé(s), $failed erreur(s)");

        $lock->release();

        return Command::SUCCESS;
    }
}
