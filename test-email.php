<?php
require_once 'vendor/autoload.php';

use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mime\Email;

$dsn = 'gmail+smtp://louay.owllabs@gmail.com:hfjasqhlwwlxokui@default';

try {
    $transport = Transport::fromDsn($dsn);
    $mailer = new Mailer($transport);

    $email = (new Email())
        ->from('louay.owllabs@gmail.com')
        ->to('louay.owllabs@gmail.com')
        ->subject('Test Direct')
        ->text('Si vous recevez ceci, ça fonctionne!');

    $mailer->send($email);
    echo "✅ Email envoyé avec succès!\n";
} catch (\Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}