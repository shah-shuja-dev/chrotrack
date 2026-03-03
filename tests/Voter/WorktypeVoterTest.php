<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Tests\Voter;

use App\Entity\Worktype;
use App\Entity\Customer;
use App\Entity\Project;
use App\Entity\Team;
use App\Entity\User;
use App\Voter\WorktypeVoter;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

/**
 * @covers \App\Voter\WorktypeVoter
 */
class WorktypeVoterTest extends AbstractVoterTest
{
    /**
     * @dataProvider getTestData
     */
    public function testVote(User $user, $subject, $attribute, $result)
    {
        $this->assertVote($user, $subject, $attribute, $result);
    }

    protected function assertVote(User $user, $subject, $attribute, $result)
    {
        $token = new UsernamePasswordToken($user, 'bar', $user->getRoles());
        $sut = $this->getVoter(WorktypeVoter::class);

        $this->assertEquals($result, $sut->vote($token, $subject, [$attribute]));
    }

    public function getTestData()
    {
        $user0 = $this->getUser(0, null);
        $user1 = $this->getUser(1, User::ROLE_USER);
        $user2 = $this->getUser(2, User::ROLE_TEAMLEAD);
        $user3 = $this->getUser(3, User::ROLE_ADMIN);
        $user4 = $this->getUser(4, User::ROLE_SUPER_ADMIN);

        $result = VoterInterface::ACCESS_GRANTED;
        foreach ([$user3, $user4] as $user) {
            yield [$user, new Worktype(), 'view', $result];
            yield [$user, new Worktype(), 'edit', $result];
            yield [$user, new Worktype(), 'budget', $result];
            yield [$user, new Worktype(), 'delete', $result];
        }

        foreach ([$user2] as $user) {
            yield [$user, new Worktype(), 'view', $result];
        }

        $result = VoterInterface::ACCESS_DENIED;
        foreach ([$user0, $user1] as $user) {
            yield [$user, new Worktype(), 'view', $result];
            yield [$user, new Worktype(), 'edit', $result];
            yield [$user, new Worktype(), 'budget', $result];
            yield [$user, new Worktype(), 'delete', $result];
        }

        foreach ([$user2] as $user) {
            yield [$user, new Worktype(), 'edit', $result];
            yield [$user, new Worktype(), 'budget', $result];
            yield [$user, new Worktype(), 'delete', $result];
        }

        $result = VoterInterface::ACCESS_ABSTAIN;
        foreach ([$user0, $user1, $user2] as $user) {
            yield [$user, new Worktype(), 'view_worktype', $result];
            yield [$user, new Worktype(), 'edit_worktype', $result];
            yield [$user, new Worktype(), 'budget_worktype', $result];
            yield [$user, new Worktype(), 'delete_worktype', $result];
            yield [$user, new \stdClass(), 'view', $result];
            yield [$user, null, 'edit', $result];
            yield [$user, $user, 'delete', $result];
        }
    }

    public function testTeamlead()
    {
        $team = new Team('foo');
        $user = new User();
        $user->addRole(User::ROLE_TEAMLEAD);
        $team->addTeamlead($user);

        $worktype = new Worktype();
        $project = new Project();
        $customer = new Customer('foo');
        $project->setCustomer($customer);
        $worktype->setProject($project);
        $customer->addTeam($team);

        $this->assertVote($user, $worktype, 'edit', VoterInterface::ACCESS_GRANTED);

        $worktype = new Worktype();
        $project = new Project();
        $customer = new Customer('foo');
        $project->setCustomer($customer);
        $worktype->setProject($project);
        $project->addTeam($team);

        $this->assertVote($user, $worktype, 'edit', VoterInterface::ACCESS_GRANTED);

        $worktype = new Worktype();
        $project = new Project();
        $customer = new Customer('foo');
        $project->setCustomer($customer);
        $worktype->setProject($project);
        $worktype->addTeam($team);

        $this->assertVote($user, $worktype, 'edit', VoterInterface::ACCESS_GRANTED);

        $worktype = new Worktype();

        $this->assertVote($user, $worktype, 'edit', VoterInterface::ACCESS_DENIED);
    }

    public function testTeamMember()
    {
        $team = new Team('foo');
        $user = new User();
        $user->addRole(User::ROLE_USER);
        $team->addTeamlead($user);

        $worktype = new Worktype();
        $project = new Project();
        $customer = new Customer('foo');
        $customer->addTeam($team);
        $project->setCustomer($customer);
        $worktype->setProject($project);

        $this->assertVote($user, $worktype, 'edit', VoterInterface::ACCESS_GRANTED);

        $worktype = new Worktype();
        $team = new Team('foo');
        $user = new User();
        $user->addRole(User::ROLE_USER);
        $team->addUser($user);

        $project = new Project();
        $customer = new Customer('foo');
        $project->addTeam($team);
        $project->setCustomer($customer);
        $worktype->setProject($project);

        $this->assertVote($user, $worktype, 'edit', VoterInterface::ACCESS_GRANTED);

        $worktype = new Worktype();
        $team = new Team('foo');
        $user = new User();
        $user->addRole(User::ROLE_USER);
        $team->addUser($user);

        $project = new Project();
        $customer = new Customer('foo');
        $worktype->addTeam($team);
        $project->setCustomer($customer);
        $worktype->setProject($project);

        $this->assertVote($user, $worktype, 'edit', VoterInterface::ACCESS_GRANTED);
    }
}
