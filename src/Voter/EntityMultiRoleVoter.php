<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Voter;

use App\Entity\Worktype;
use App\Entity\Customer;
use App\Entity\Project;
use App\Entity\User;
use App\Security\RolePermissionManager;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Worktype|Project|Customer|string>
 */
final class EntityMultiRoleVoter extends Voter
{
    /**
     * support rules based on the given worktype/project/customer
     */
    private const ALLOWED_ATTRIBUTES = [
        'budget_money',
        'budget_time',
        'budget_any',
        'details',
        'listing',
    ];
    private const ALLOWED_SUBJECTS = [
        'customer',
        'project',
        'worktype',
    ];

    public function __construct(private RolePermissionManager $permissionManager)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        if (!\in_array($attribute, self::ALLOWED_ATTRIBUTES)) {
            return false;
        }

        if (\is_string($subject) && \in_array($subject, self::ALLOWED_SUBJECTS)) {
            return true;
        }

        if ($subject instanceof Worktype || $subject instanceof Project || $subject instanceof Customer) {
            return true;
        }

        return false;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        $suffix = null;

        if (\is_string($subject) && \in_array($subject, self::ALLOWED_SUBJECTS)) {
            $suffix = $subject;
        } elseif ($subject instanceof Worktype) {
            $suffix = 'worktype';
        } elseif ($subject instanceof Project) {
            $suffix = 'project';
        } elseif ($subject instanceof Customer) {
            $suffix = 'customer';
        }

        if ($suffix === null) {
            return false;
        }

        $permissions = [];

        if ($attribute === 'details') {
            $permissions[] = 'details';
        }

        if ($attribute === 'budget_money' || $attribute === 'budget_any') {
            $permissions[] = 'budget';
            $permissions[] = 'budget_teamlead';
            $permissions[] = 'budget_team';
        }

        if ($attribute === 'budget_time' || $attribute === 'budget_any') {
            $permissions[] = 'time';
            $permissions[] = 'time_teamlead';
            $permissions[] = 'time_team';
        }

        if ($attribute === 'listing') {
            $permissions[] = 'view';
            $permissions[] = 'view_team';
            $permissions[] = 'view_teamlead';
        }

        foreach ($permissions as $permission) {
            if ($this->permissionManager->hasRolePermission($user, $permission . '_' . $suffix)) {
                return true;
            }
        }

        return false;
    }
}
