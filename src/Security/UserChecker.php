<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Bloklangan yoki tasdiqlanmagan hisob tizimga kira olmaydi.
 * `user_checker_on_refresh` yoqilgani uchun bu tekshiruv har bir so'rovda ham ishlaydi.
 */
final class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if (!$user instanceof User) {
            return;
        }

        if ($user->getHolat() === 'blocked') {
            throw new CustomUserMessageAccountStatusException('Hisobingiz bloklangan. Administrator bilan bog‘laning.');
        }

        if ($user->getHolat() === 'pending') {
            throw new CustomUserMessageAccountStatusException('Hisobingiz hali administrator tomonidan tasdiqlanmagan.');
        }
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
    }
}
