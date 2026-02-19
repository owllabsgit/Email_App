<?php
require_once 'vendor/autoload.php';

use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mime\Email;

// Remplacez par votre vrai mot de passe d'application (sans espaces)
$dsn = 'smtp://louay.owllabs@gmail.com:hfjasqhlwwlxokui@smtp.gmail.com:587';

try {
    echo "🔄 Connexion au serveur SMTP...\n";
    $transport = Transport::fromDsn($dsn);
    $mailer = new Mailer($transport);

    echo "📧 Création de l'email...\n";
    $email = (new Email())
        ->from('louay.owllabs@gmail.com')
        ->to('louay@owllabs.pro')  // Envoi à vous-même
        ->subject('Test Email Direct - Symfony')
        ->text('Si vous recevez ce message, l\'envoi d\'email fonctionne parfaitement!')
        ->html('<p><strong>Si vous recevez ce message</strong>, l\'envoi d\'email fonctionne parfaitement!</p>');

    echo "🚀 Envoi de l'email...\n";
    $mailer->send($email);
    
    echo "\n✅ Email envoyé avec succès!\n";
    echo "📬 Vérifiez votre boîte mail (et les spams): louay.owllabs@gmail.com\n";
    
} catch (\Exception $e) {
    echo "\n❌ ERREUR lors de l'envoi:\n";
    echo $e->getMessage() . "\n\n";
    echo "Détails complets:\n";
    echo $e->getTraceAsString() . "\n";
}
