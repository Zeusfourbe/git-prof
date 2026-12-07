<?php

namespace App\Security\Voter;

use App\Entity\Coaster;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

final class CoasterVoter extends Voter
{
    public const EDIT = 'COASTER_EDIT';
    public const VIEW = 'COASTER_VIEW';

    public function __construct(
        private readonly AccessDecisionManagerInterface $accessDecisionManager
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDIT, self::VIEW])
            && $subject instanceof Coaster;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof UserInterface) {
            $vote?->addReason('The user must be logged in to access this resource.');

            return false;
        }

        /** @var Coaster $coaster */
        $coaster = $subject;

        switch ($attribute) {
            case self::EDIT:
                // Un administrateur peut tout modifier
                if ($this->accessDecisionManager->decide($token, ['ROLE_ADMIN'])) {
                    return true;
                }

                // Sinon, seul l'auteur de la fiche peut la modifier
                return $coaster->getAuthor() !== null && $coaster->getAuthor() === $user;

            case self::VIEW:
                if ($coaster->isPublished()) {
                    return true;
                }

                if ($this->accessDecisionManager->decide($token, ["ROLE_ADMIN"])) {
                    return true;
                }

                return $coaster->getAuthor() !== null && $coaster->getAuthor() === $user;
        }

        return false;
    }
}
