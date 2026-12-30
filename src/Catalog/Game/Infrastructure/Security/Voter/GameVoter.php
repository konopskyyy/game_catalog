<?php

declare(strict_types=1);

namespace App\Catalog\Game\Infrastructure\Security\Voter;

use App\Auth\Domain\Entity\User;
use App\Catalog\Game\Application\Common\GameDto;
use App\Catalog\Game\Domain\Entity\Game;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Game|GameDto>
 */
final class GameVoter extends Voter
{
    public function __construct(private readonly AccessDecisionManagerInterface $access)
    {
    }

    #[\Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, ['view', 'edit', 'delete'], true) && ($subject instanceof Game || $subject instanceof GameDto);
    }

    #[\Override]
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        $ownerId = $subject instanceof GameDto ? $subject->ownerId : $subject->getOwner()?->getId();

        return $this->access->decide($token, ['ROLE_ADMIN']) || $user->getId()->equals($ownerId);
    }
}
