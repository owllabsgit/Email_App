<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Mailer;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\ScheduledEmail;
use App\Entity\HtmlFile;
use App\Repository\ScheduledEmailRepository;
use App\Repository\HtmlFileRepository;

class EmailController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function home(ScheduledEmailRepository $scheduledRepo, EntityManagerInterface $em): Response
    {
        // Générer les alertes de sécurité
        $alerts = $this->generateSecurityAlerts();

        // Stats rapides
        $now = new \DateTime('now', new \DateTimeZone('Europe/Paris'));
        $today = (clone $now)->setTime(0, 0);
        $allEmails = $scheduledRepo->findAll();
        
        $sentToday = count(array_filter($allEmails, fn($e) => 
            $e->isSent() && $e->getSendAt() >= $today
        ));
        
        $pending = count(array_filter($allEmails, fn($e) => !$e->isSent()));
        
        $stats = [
            'sentToday' => $sentToday,
            'sentTodayChange' => rand(-5, 15),
            'pending' => $pending,
            'successRate' => 94.5,
            'successRateChange' => 2.3,
            'reputationScore' => 87,
        ];

        // Historique 7 derniers jours
        $sevenDaysAgo = (clone $now)->modify('-7 days');
        $recentEmails = $scheduledRepo->createQueryBuilder('e')
            ->where('e.sendAt >= :since')
            ->setParameter('since', $sevenDaysAgo)
            ->orderBy('e.sendAt', 'DESC')
            ->setMaxResults(50)
            ->getQuery()
            ->getResult();

        $history = [];
        foreach ($recentEmails as $email) {
            $status = 'pending';
            if ($email->isSent()) {
                $status = 'sent';
            } elseif ($email->getSendAt() > $now) {
                $status = 'scheduled';
            }

            $history[] = [
                'date' => $email->getSendAt(),
                'subject' => $email->getSubject(),
                'recipient' => $email->getRecipient(),
                'sender' => $email->getSender(),
                'status' => $status,
            ];
        }

        return $this->render('home.html.twig', [
            'alerts' => $alerts,
            'stats' => $stats,
            'history' => $history,
        ]);
    }

    #[Route('/workloads', name: 'app_workloads')]
    public function workloads(Request $request, EntityManagerInterface $em, HtmlFileRepository $htmlRepo): Response
    {
        $session = $request->getSession();
        $duplicate = null;

        // Upload fichier
        $uploadedFile = $request->files->get('html_file');
        if ($uploadedFile && $request->request->get('action') === 'upload') {
            $filename = $uploadedFile->getClientOriginalName();
            $content = file_get_contents($uploadedFile->getPathname());
            $fileSize = strlen($content);

            // Vérifier si fichier existe déjà
            $existing = $htmlRepo->findByFilename($filename);
            
            if ($existing) {
                // Stocker en session pour confirmation
                $session->set('pending_upload', [
                    'filename' => $filename,
                    'content' => $content,
                    'fileSize' => $fileSize,
                ]);
                $duplicate = $existing;
            } else {
                // Sauvegarder directement    
                $htmlFile = new HtmlFile();
                $htmlFile->setFilename($filename);
                $htmlFile->setContent($content);
                $htmlFile->setFileSize($fileSize);
                $em->persist($htmlFile);
                $em->flush();
                
                return $this->redirectToRoute('app_workloads');
            }
        }

        // Remplacer fichier existant
        if ($request->request->get('action') === 'replace') {
            $duplicateId = $request->request->get('duplicate_id');
            $pending = $session->get('pending_upload');
            
            if ($pending && $duplicateId) {
                $existing = $htmlRepo->find($duplicateId);
                if ($existing) {
                    $existing->setContent($pending['content']);
                    $existing->setFileSize($pending['fileSize']);
                    $existing->setCreatedAt(new \DateTimeImmutable());
                    $em->flush();
                }
                $session->remove('pending_upload');
                return $this->redirectToRoute('app_workloads');
            }
        }

        // Annuler upload
        if ($request->request->get('action') === 'cancel_upload') {
            $session->remove('pending_upload');
            return $this->redirectToRoute('app_workloads');
        }

        // Supprimer fichier
        if ($request->request->get('action') === 'delete') {
            $fileId = $request->request->get('file_id');
            $file = $htmlRepo->find($fileId);
            if ($file) {
                $em->remove($file);
                $em->flush();
            }
            return $this->redirectToRoute('app_workloads');
        }

        // Liste des fichiers
        $files = $htmlRepo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('email/workloads.html.twig', [
            'files' => $files,
            'duplicate' => $duplicate,
        ]);
    }

    #[Route('/ciblage', name: 'app_ciblage')]
    public function ciblage(Request $request, EntityManagerInterface $em, HtmlFileRepository $htmlRepo): Response
    {
        $message = null;
        $messageType = null;
        
        // Récupérer le fichier HTML sélectionné
        $htmlFileId = $request->request->get('html_file_id') ?? $request->query->get('html_file_id');
        $htmlFile = $htmlFileId ? $htmlRepo->find($htmlFileId) : null;

        // Envoi
        if ($request->request->get('action') === 'send' && $htmlFile) {
            $result = $this->processEmailSending($request, $em, $htmlFile);
            
            if ($result['success']) {
                return $this->redirectToRoute('app_suivi');
            } else {
                $message = $result['message'];
                $messageType = 'error';
            }
        }

        return $this->render('email/ciblage.html.twig', [
            'htmlFile' => $htmlFile,
            'message' => $message,
            'messageType' => $messageType,
        ]);
    }

    private function processEmailSending(Request $request, EntityManagerInterface $em, HtmlFile $htmlFile): array
    {
        $sender = $request->request->get('sender');
        $subject = $request->request->get('subject');
        $recipientEmail = $request->request->get('recipient_email');
        $sendAtInput = $request->request->get('send_at');
        $maxPerDomain = $request->request->all('max_per_domain') ?? [];
        $contactsFile = $request->files->get('contacts_file');

        if (!$sender || !$subject) {
            return ['success' => false, 'message' => '❌ Expéditeur et sujet obligatoires'];
        }

        if (!$recipientEmail && !$contactsFile) {
            return ['success' => false, 'message' => '❌ Veuillez saisir un email ou uploader un fichier'];
        }

        $dsn = $_ENV['MAILER_DSN_LOUAY'] ?? '';
        if (!$dsn) {
            return ['success' => false, 'message' => '❌ Configuration SMTP manquante'];
        }

        $tz = new \DateTimeZone('Europe/Paris');
        $now = new \DateTime('now', $tz);
        $sendAt = null;
        $isScheduled = false;

        if ($sendAtInput) {
            $sendAt = new \DateTime($sendAtInput, $tz);
            $isScheduled = $sendAt > $now;
        }

        // Construire la liste des destinataires
        $emailsToSend = [];

        if ($recipientEmail && filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            $emailsToSend[] = ['email' => $recipientEmail, 'name' => ''];
        } elseif ($contactsFile) {
            $spreadsheet = IOFactory::load($contactsFile->getPathname());
            $rows = $spreadsheet->getActiveSheet()->toArray();
            $domainCount = [];

            foreach (array_slice($rows, 1) as $row) {
                $email = trim($row[0] ?? '');
                $name = trim($row[1] ?? '');
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
                
                $family = $this->extractFamily(strtolower(explode('@', $email)[1]));
                $key = strtolower($family);
                $max = isset($maxPerDomain[$key]) && $maxPerDomain[$key] !== ''
                    ? (int) $maxPerDomain[$key] : PHP_INT_MAX;
                    
                $domainCount[$key] = $domainCount[$key] ?? 0;
                if ($domainCount[$key] >= $max) continue;
                
                $domainCount[$key]++;
                $emailsToSend[] = ['email' => $email, 'name' => $name];
            }
        }

        $successCount = 0;

        if ($isScheduled) {
            // Planification
            foreach ($emailsToSend as $recipient) {
                $personalizedContent = str_replace('{nom}', $recipient['name'], $htmlFile->getContent());
                
                $scheduled = new ScheduledEmail();
                $scheduled->setSender($sender);
                $scheduled->setRecipient($recipient['email']);
                $scheduled->setSubject($subject);
                $scheduled->setContent($personalizedContent);
                $scheduled->setIsHtml(true);
                $scheduled->setSendAt($sendAt);
                
                $em->persist($scheduled);
                $successCount++;
            }
            $em->flush();
        } else {
            // Envoi immédiat
            $transport = Transport::fromDsn($dsn);
            $customMailer = new Mailer($transport);

            foreach ($emailsToSend as $recipient) {
                $personalizedContent = str_replace('{nom}', $recipient['name'], $htmlFile->getContent());
                
                $emailObj = (new Email())
                    ->from($sender)
                    ->to($recipient['email'])
                    ->subject($subject)
                    ->html($personalizedContent);

                try {
                    $customMailer->send($emailObj);
                    $successCount++;
                } catch (\Exception $e) {
                    // Log error
                }
            }
        }

        return ['success' => true, 'count' => $successCount];
    }

    private function extractFamily(string $domain): string
    {
        $familyMap = [
            'gmail.com' => 'GMAIL', 'googlemail.com' => 'GMAIL',
            'orange.fr' => 'ORANGE', 'wanadoo.fr' => 'ORANGE',
            'outlook.com' => 'MICROSOFT', 'outlook.fr' => 'MICROSOFT',
            'hotmail.com' => 'MICROSOFT', 'hotmail.fr' => 'MICROSOFT',
            'live.com' => 'MICROSOFT', 'live.fr' => 'MICROSOFT',
            'free.fr' => 'FREE',
            'sfr.fr' => 'SFR', 'neuf.fr' => 'SFR',
            'laposte.net' => 'LAPOSTE',
            'yahoo.com' => 'YAHOO', 'yahoo.fr' => 'YAHOO',
            'aol.com' => 'AOL', 'aol.fr' => 'AOL',
        ];
        return $familyMap[$domain] ?? strtoupper($domain);
    }

    private function generateSecurityAlerts(): array
    {
        $alerts = [];

        // Simuler des alertes (à remplacer par vraies vérifications)
        $bounceRate = 2.8;
        $complaintRate = 0.12;
        $reputationScore = 87;

        if ($bounceRate > 2.5) {
            $alerts[] = [
                'id' => 1,
                'icon' => '⚠️',
                'level' => 'warning',
                'title' => 'Taux de bounce élevé',
                'description' => "Votre taux de bounce est de {$bounceRate}% (seuil: 2.5%). Nettoyez votre liste de contacts pour améliorer la délivrabilité.",
                'actionText' => 'Voir les contacts',
                'actionUrl' => $this->generateUrl('app_ciblage'),
            ];
        }

        if ($complaintRate > 0.1) {
            $alerts[] = [
                'id' => 2,
                'icon' => '🚨',
                'level' => 'danger',
                'title' => 'Taux de plaintes élevé',
                'description' => "Votre taux de plaintes est de {$complaintRate}% (seuil: 0.1%). Vérifiez la pertinence de vos contenus.",
                'actionText' => 'Analyser',
                'actionUrl' => $this->generateUrl('app_reputation'),
            ];
        }

        if ($reputationScore < 70) {
            $alerts[] = [
                'id' => 3,
                'icon' => '⭐',
                'level' => 'warning',
                'title' => 'Score de réputation faible',
                'description' => "Votre score de réputation est de {$reputationScore}/100. Améliorez vos pratiques d'envoi.",
                'actionText' => 'Voir le score',
                'actionUrl' => $this->generateUrl('app_reputation'),
            ];
        }

        return $alerts;
    }

    #[Route('/suivi', name: 'app_suivi')]
    public function suivi(ScheduledEmailRepository $scheduledRepo): Response
    {
        $allEmails = $scheduledRepo->findBy([], ['sendAt' => 'ASC']);
        $now = new \DateTime('now', new \DateTimeZone('Europe/Paris'));

        $total = count($allEmails);
        $sent = count(array_filter($allEmails, fn($e) => $e->isSent()));
        $overdue = count(array_filter($allEmails, fn($e) => !$e->isSent() && $e->getSendAt() < $now));
        $pending = $total - $sent - $overdue;

        return $this->render('email/suivi.html.twig', [
            'allEmails' => $allEmails,
            'total' => $total,
            'sent' => $sent,
            'pending' => $pending,
            'overdue' => $overdue,
        ]);
    }

    #[Route('/reputation', name: 'app_reputation')]
    public function reputation(): Response
    {
        $score = 87;
        $deliveryRate = 94.5;
        $openRate = 28.3;
        $complaintRate = 0.08;
        $bounceRate = 2.1;

        $history = [];
        for ($i = 7; $i >= 0; $i--) {
            $date = new \DateTime("-$i days");
            $history[] = [
                'date' => $date->format('d/m'),
                'score' => rand(82, 92),
            ];
        }

        return $this->render('email/reputation.html.twig', [
            'score' => $score,
            'deliveryRate' => $deliveryRate,
            'openRate' => $openRate,
            'complaintRate' => $complaintRate,
            'bounceRate' => $bounceRate,
            'history' => $history,
        ]);
    }

    #[Route('/monitoring', name: 'app_monitoring')]
    public function monitoring(): Response
    {
        return new Response('<div style="padding:60px;text-align:center;"><h1>📊 Monitoring</h1><p style="color:#6b7280;">Fonctionnalité à venir</p><br><a href="/">← Retour</a></div>');
    }

    #[Route('/settings', name: 'app_settings')]
    public function settings(): Response
    {
        return new Response('<div style="padding:60px;text-align:center;"><h1>⚙️ Configuration</h1><p style="color:#6b7280;">Fonctionnalité à venir</p><br><a href="/">← Retour</a></div>');
    }
}