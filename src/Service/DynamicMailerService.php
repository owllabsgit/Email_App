<?php

namespace App\Service;

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;

class DynamicMailerService
{
    private array $mailers = [];

    public function __construct(private array $mailerDsns)
    {
    }

    private function getMailer(string $sender): Mailer
    {
        if (!isset($this->mailerDsns[$sender])) {
            throw new \Exception("DSN introuvable pour $sender");
        }

        if (!isset($this->mailers[$sender])) {
            $transport = Transport::fromDsn($this->mailerDsns[$sender]);
            $this->mailers[$sender] = new Mailer($transport);
        }

        return $this->mailers[$sender];
    }

    public function send(
        string $sender,
        string $to,
        string $subject,
        string $content,
        bool $isHtml
    ): void {

        $mailer = $this->getMailer($sender);

        $email = (new Email())
            ->from($sender)
            ->to($to)
            ->subject($subject);

        $isHtml
            ? $email->html($content)
            : $email->text($content);

        $mailer->send($email);
    }
}
