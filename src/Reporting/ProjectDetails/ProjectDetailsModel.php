<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Reporting\ProjectDetails;

use App\Entity\Project;
use App\Entity\User;
use App\Model\WorktypeStatistic;
use App\Model\BudgetStatisticModel;
use App\Model\Statistic\UserYear;
use App\Model\Statistic\Year;
use App\Model\UserStatistic;

final class ProjectDetailsModel
{
    /**
     * @var Year[]
     */
    private array $years = [];
    /**
     * @var array<string, array<WorktypeStatistic>>
     */
    private array $yearlyWorktypes = [];
    /**
     * @var array<string, array<int, UserYear>>
     */
    private array $usersMonthly = [];
    /**
     * @var WorktypeStatistic[]
     */
    private array $worktypes = [];
    /**
     * @var BudgetStatisticModel
     */
    private ?BudgetStatisticModel $budgetStatisticModel = null;

    public function __construct(private Project $project)
    {
    }

    public function getProject(): Project
    {
        return $this->project;
    }

    public function addWorktype(WorktypeStatistic $worktypeStatistic): void
    {
        $this->worktypes[$worktypeStatistic->getWorktype()->getId()] = $worktypeStatistic;
    }

    /**
     * @return WorktypeStatistic[]
     */
    public function getWorktypes(): array
    {
        return array_values($this->worktypes);
    }

    public function addYearWorktype(string $year, WorktypeStatistic $worktypeStatistic): void
    {
        $this->yearlyWorktypes[$year][] = $worktypeStatistic;
    }

    /**
     * @param string $year
     * @return WorktypeStatistic[]
     */
    public function getYearWorktypes(string $year): array
    {
        if (!\array_key_exists($year, $this->yearlyWorktypes)) {
            return [];
        }

        return $this->yearlyWorktypes[$year];
    }

    /**
     * @return UserStatistic[]
     */
    public function getUserStats(): array
    {
        $users = [];
        foreach ($this->usersMonthly as $year) {
            foreach ($year as $id => $userYear) {
                if (\array_key_exists($id, $users)) {
                    $userStat = $users[$id];
                } else {
                    $userStat = new UserStatistic($userYear->getUser());
                    $users[$id] = $userStat;
                }
                $userStat->setDuration($userStat->getDuration() + $userYear->getDuration());
                $userStat->setDurationBillable($userStat->getDurationBillable() + $userYear->getBillableDuration());
                $userStat->setRate($userStat->getRate() + $userYear->getRate());
                $userStat->setRateBillable($userStat->getRateBillable() + $userYear->getBillableRate());
            }
        }

        return $users;
    }

    public function setUserYear(Year $year, User $user): void
    {
        $this->usersMonthly[$year->getYear()][$user->getId()] = new UserYear($user, $year);
    }

    public function getUserYear(string $year, User $user): ?Year
    {
        if (!\array_key_exists($year, $this->usersMonthly) || !\array_key_exists($user->getId(), $this->usersMonthly[$year])) {
            return null;
        }

        return $this->usersMonthly[$year][$user->getId()]->getYear();
    }

    /**
     * @param string $year
     * @return UserYear[]
     */
    public function getUserYears(string $year): array
    {
        if (!\array_key_exists($year, $this->usersMonthly)) {
            return [];
        }

        return $this->usersMonthly[$year];
    }

    /**
     * @return Year[]
     */
    public function getYears(): array
    {
        return $this->years;
    }

    public function getYear(string $year): ?Year
    {
        foreach ($this->years as $tmp) {
            if ($tmp->getYear() === $year) {
                return $tmp;
            }
        }

        return null;
    }

    /**
     * @param Year[] $years
     */
    public function setYears(array $years): void
    {
        $all = [];
        foreach ($years as $year) {
            $all[$year->getYear()] = $year;
        }
        ksort($all);
        $this->years = array_values($all);
    }

    public function getBudgetStatisticModel(): ?BudgetStatisticModel
    {
        return $this->budgetStatisticModel;
    }

    public function setBudgetStatisticModel(BudgetStatisticModel $budgetStatisticModel): void
    {
        $this->budgetStatisticModel = $budgetStatisticModel;
    }
}
