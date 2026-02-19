<?php

namespace App\Entity;

use App\Repository\ScheduledEmailRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ScheduledEmailRepository::class)]
class ScheduledEmail
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $sender;

    #[ORM\Column(length: 255)]
    private string $recipient;

    #[ORM\Column(length: 255)]
    private string $subject;

    #[ORM\Column(type: 'text')]
    private string $content;

    #[ORM\Column]
    private bool $isHtml = false;

    #[ORM\Column(type: 'datetime')]
    private \DateTime $sendAt;

    #[ORM\Column(options: ['default' => false])]
    private bool $sent = false;

    #[ORM\Column(type: 'datetime')]
    private \DateTime $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int { return $this->id; }

    public function getSender(): string { return $this->sender; }
    public function setSender(string $sender): self { $this->sender = $sender; return $this; }

    public function getRecipient(): string { return $this->recipient; }
    public function setRecipient(string $recipient): self { $this->recipient = $recipient; return $this; }

    public function getSubject(): string { return $this->subject; }
    public function setSubject(string $subject): self { $this->subject = $subject; return $this; }

    public function getContent(): string { return $this->content; }
    public function setContent(string $content): self { $this->content = $content; return $this; }

    public function isHtml(): bool { return $this->isHtml; }
    public function setIsHtml(bool $isHtml): self { $this->isHtml = $isHtml; return $this; }

    public function getSendAt(): \DateTime { return $this->sendAt; }
    public function setSendAt(\DateTime $sendAt): self { $this->sendAt = $sendAt; return $this; }

    public function isSent(): bool { return $this->sent; }
    public function setSent(bool $sent): self { $this->sent = $sent; return $this; }

    public function getCreatedAt(): \DateTime { return $this->createdAt; }
}