<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Enums\Role;
use App\Hooks\Contracts\SignUpScreenHook;
use App\Support\AgeScreen;
use App\Support\CamisSignUpRefused;
use App\Support\CamisSignUpRequest;
use App\Support\Registration;

/**
 * Every new account, by email or Google, passes here before it is made: registration must be
 * open, the role must be one a person may pick (never admin), and a role that screens age
 * needs a birth month and year 13 or more years back.
 */
final class SignUpScreen implements SignUpScreenHook
{
    public function screen(CamisSignUpRequest $signUp): ?string
    {
        if (! Registration::isOpen()) {
            throw new CamisSignUpRefused(Registration::closedMessage());
        }
        $role = Role::tryFrom((string) $signUp->field('role'));
        if ($role === null || ! in_array($role, Role::selfAssignable(), true)) {
            throw new CamisSignUpRefused('Choose who you are: '.implode(', ', Role::selfAssignableValues()).'.');
        }
        $refusal = AgeScreen::refusal($role, $signUp->field('birthMonth'), $signUp->field('birthYear'));
        if ($refusal !== null) {
            throw new CamisSignUpRefused($refusal);
        }

        return $role->value;
    }
}
