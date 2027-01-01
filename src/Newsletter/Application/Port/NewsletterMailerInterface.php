<?php

declare(strict_types=1);

namespace App\Newsletter\Application\Port;

use App\Newsletter\Domain\Entity\Subscriber;

interface NewsletterMailerInterface
{
    public function sendConfirmation(Subscriber $subscriber): void;

    public function sendWelcome(Subscriber $subscriber): void;

    public function sendUnsubscribeLink(Subscriber $subscriber): void;
}
