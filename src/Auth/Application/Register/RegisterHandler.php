<?php

declare(strict_types=1);

namespace App\Auth\Application\Register;

use App\Auth\Application\Port\ActivationMailerInterface;
use App\Auth\Domain\Entity\TermsAcceptance;
use App\Auth\Domain\Entity\User;
use App\Auth\Domain\Repository\TermsAcceptanceRepositoryInterface;
use App\Auth\Domain\Repository\UserRepositoryInterface;
use App\Shared\Application\Port\TermsProviderInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsMessageHandler(bus: 'command.bus')]
final class RegisterHandler
{
    private const TERMS = 'regulamin';

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly ActivationMailerInterface $mailer,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ClockInterface $clock,
        private readonly TermsProviderInterface $terms,
        private readonly TermsAcceptanceRepositoryInterface $acceptances,
    ) {
    }

    public function __invoke(RegisterCommand $message): void
    {
        $user = $this->users->findOneByEmail($message->email);

        if (null !== $user && $user->isActivated()) {
            // The response is the same for every address, so registration does not reveal accounts.
            return;
        }

        $terms = $this->terms->current(self::TERMS) ?? throw new \DomainException('Regulamin jest niedostępny.');

        if (null === $user) {
            $user = (new User())->setEmail($message->email);
        }

        $user->setPassword($this->hasher->hashPassword($user, $message->password));
        $token = $user->beginActivation($this->clock->now());
        $this->users->save($user);
        $this->acceptances->save(new TermsAcceptance($user, $terms->slug, $terms->title, $terms->content, $this->clock->now()));
        $this->mailer->sendActivation($user, $token);
    }
}
