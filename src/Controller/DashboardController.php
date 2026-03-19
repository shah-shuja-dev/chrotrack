<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Controller;

use App\Entity\Timesheet;
use App\Utils\PageSetup;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The dashboard answers one question: what have I worked that isn't billed yet,
 * and how is this week going. Everything else was removed on purpose — counts of
 * customers and projects are navigation, not insight.
 */
#[Route(path: '/dashboard')]
#[IsGranted('ROLE_USER')]
final class DashboardController extends AbstractController
{
    private const DAYS = 7;
    private const RECENT_LIMIT = 8;

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route(path: '/', name: 'dashboard', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->getUser();
        $tz = new \DateTimeZone($user->getTimezone());

        $today = new \DateTime('today', $tz);
        $from = (clone $today)->modify('-' . (self::DAYS - 1) . ' days');

        return $this->render('dashboard/index.html.twig', [
            'page_setup' => new PageSetup('dashboard.title'),
            'days' => $this->buildWeekStrip($user, $from, $tz),
            'unbilled' => $this->unbilledByCustomer($user),
            'recent' => $this->recentEntries($user),
            'budgets' => $this->projectBudgets($user),
            'running' => $this->runningEntry($user),
        ]);
    }

    /**
     * One column per day for the last 7 days, each split into per-project
     * segments so the bar shows composition, not just total height.
     */
    private function buildWeekStrip($user, \DateTime $from, \DateTimeZone $tz): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('p.name AS project', 'p.color AS color', 't.begin AS begin', 'SUM(t.duration) AS seconds')
            ->from(Timesheet::class, 't')
            ->join('t.project', 'p')
            ->where('t.user = :user')
            ->andWhere('t.begin >= :from')
            ->andWhere('t.end IS NOT NULL')
            ->setParameter('user', $user)
            ->setParameter('from', $from)
            ->groupBy('p.id')
            ->addGroupBy('t.begin')
            ->getQuery()
            ->getArrayResult();

        // bucket into days in PHP: avoids database-specific DATE() handling
        $buckets = [];
        for ($i = 0; $i < self::DAYS; $i++) {
            $d = (clone $from)->modify("+{$i} days");
            $buckets[$d->format('Y-m-d')] = ['date' => $d, 'total' => 0, 'segments' => []];
        }

        foreach ($rows as $r) {
            $key = $r['begin'] instanceof \DateTimeInterface
                ? (clone $r['begin'])->setTimezone($tz)->format('Y-m-d')
                : substr((string) $r['begin'], 0, 10);

            if (!isset($buckets[$key])) {
                continue;
            }

            $seconds = (int) $r['seconds'];
            $name = (string) $r['project'];
            $buckets[$key]['total'] += $seconds;

            if (isset($buckets[$key]['segments'][$name])) {
                $buckets[$key]['segments'][$name]['seconds'] += $seconds;
            } else {
                $buckets[$key]['segments'][$name] = [
                    'name' => $name,
                    'color' => $r['color'] ?: '#7b3fd4',
                    'seconds' => $seconds,
                ];
            }
        }

        return array_values($buckets);
    }

    /**
     * Billable time that has not been exported yet — the money not yet asked for.
     */
    private function unbilledByCustomer($user): array
    {
        return $this->em->createQueryBuilder()
            ->select('c.id AS id', 'c.name AS customer', 'SUM(t.duration) AS seconds', 'SUM(t.rate) AS amount')
            ->from(Timesheet::class, 't')
            ->join('t.project', 'p')
            ->join('p.customer', 'c')
            ->where('t.user = :user')
            ->andWhere('t.billable = :billable')
            ->andWhere('t.exported = :exported')
            ->andWhere('t.end IS NOT NULL')
            ->setParameter('user', $user)
            ->setParameter('billable', true)
            ->setParameter('exported', false)
            ->groupBy('c.id')
            ->orderBy('amount', 'DESC')
            ->getQuery()
            ->getArrayResult();
    }

    /** @return Timesheet[] */
    private function recentEntries($user): array
    {
        return $this->em->createQueryBuilder()
            ->select('t', 'p', 'c', 'a')
            ->from(Timesheet::class, 't')
            ->join('t.project', 'p')
            ->join('p.customer', 'c')
            ->join('t.worktype', 'a')
            ->where('t.user = :user')
            ->andWhere('t.end IS NOT NULL')
            ->setParameter('user', $user)
            ->orderBy('t.begin', 'DESC')
            ->setMaxResults(self::RECENT_LIMIT)
            ->getQuery()
            ->getResult();
    }

    /**
     * Only projects that actually carry a budget. The section is hidden entirely
     * when none do, rather than showing empty meters.
     */
    private function projectBudgets($user): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('p.id AS id', 'p.name AS name', 'p.budget AS budget', 'c.name AS customer', 'SUM(t.rate) AS spent')
            ->from(Timesheet::class, 't')
            ->join('t.project', 'p')
            ->join('p.customer', 'c')
            ->where('t.user = :user')
            ->andWhere('p.budget > 0')
            ->setParameter('user', $user)
            ->groupBy('p.id')
            ->getQuery()
            ->getArrayResult();

        foreach ($rows as &$r) {
            $budget = (float) $r['budget'];
            $r['pct'] = $budget > 0 ? min(100, round(((float) $r['spent'] / $budget) * 100)) : 0;
        }

        return $rows;
    }

    private function runningEntry($user): ?Timesheet
    {
        return $this->em->createQueryBuilder()
            ->select('t', 'p', 'c')
            ->from(Timesheet::class, 't')
            ->join('t.project', 'p')
            ->join('p.customer', 'c')
            ->where('t.user = :user')
            ->andWhere('t.end IS NULL')
            ->setParameter('user', $user)
            ->orderBy('t.begin', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
