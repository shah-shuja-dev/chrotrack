<?php

/*
 * This file is part of ChroTrack.
 * Copyright (c) Shuja S. — see NOTICE for the full attribution.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Command;

use App\Entity\Customer;
use App\Entity\InvoiceTemplate;
use App\Entity\Project;
use App\Entity\Tag;
use App\Entity\Team;
use App\Entity\Timesheet;
use App\Entity\TimesheetMeta;
use App\Entity\User;
use App\Entity\UserPreference;
use App\Entity\Worktype;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Fills an empty install with a believable agency workload, so the UI can be
 * demonstrated and screenshotted without hand-entering a month of time.
 *
 * This is deliberately NOT doctrine:fixtures:load: those fixtures purge every
 * table (taking the real admin with them) and generate Austrian-locale lorem,
 * which photographs badly. Everything here is additive and curated.
 *
 * Durations and rates are never written directly — begin/end and an hourly
 * rate are set, and TimesheetSubscriber's calculators derive the rest on
 * flush, exactly as they would for a human filling in the form.
 *
 * @codeCoverageIgnore
 */
#[AsCommand(name: 'chrotrack:seed:demo', description: 'Fill the database with realistic demo data')]
final class SeedDemoCommand extends Command
{
    /** Presence of this customer means the seed already ran. */
    private const MARKER = 'Meridian Health';

    /**
     * Stamped on every timesheet this command writes, so --force can clear its
     * own rows without touching time anybody actually tracked.
     */
    private const SEED_FLAG = 'chrotrack_seed';

    private const WEEKS = 10;

    /*
     * Every entity here is mapped with ChangeTrackingPolicy('DEFERRED_EXPLICIT'),
     * which means Doctrine only looks for changes on objects that were handed to
     * persist(). Updating a row fetched from the repository without persisting it
     * again flushes silently and writes nothing — so each seeder below persists
     * whether the record was just created or merely refreshed.
     */

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Seed again even if demo data is already present');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $already = $this->em->getRepository(Customer::class)->findOneBy(['name' => self::MARKER]);
        if ($already !== null && !$input->getOption('force')) {
            $io->warning('Demo data is already present. Re-run with --force to add another pass.');

            return Command::SUCCESS;
        }

        // NOT findOneBy(['username' => ...]): UserRepository overrides it to
        // throw UserNotFoundException instead of returning null
        if ($already !== null) {
            $removed = $this->purgeSeededTimesheets();
            $io->writeln(sprintf(' cleared     %d previously seeded timesheets', $removed));
        }

        $admin = $this->em->getRepository(User::class)->findByUsername('admin');
        if ($admin === null) {
            $io->error('No "admin" user found — run chrotrack:install first.');

            return Command::FAILURE;
        }

        $tz = new \DateTimeZone('Asia/Karachi');

        $users = $this->seedUsers($admin, $tz);
        $io->writeln(sprintf(' users       %d', \count($users)));

        $tags = $this->seedTags();
        $io->writeln(sprintf(' tags        %d', \count($tags)));

        $worktypes = $this->seedWorktypes();
        $io->writeln(sprintf(' worktypes   %d', \count($worktypes)));

        $projects = $this->seedCustomersAndProjects();
        $io->writeln(sprintf(' projects    %d', \count($projects)));

        $this->seedTeams($users, $projects);
        $this->seedInvoiceTemplate();
        $this->em->flush();

        $entries = $this->seedTimesheets($users, $projects, $worktypes, $tags, $tz);
        $io->writeln(sprintf(' timesheets  %d', $entries));

        $io->success('Demo data seeded.');

        return Command::SUCCESS;
    }

    /**
     * @return User[]
     */
    private function seedUsers(User $admin, \DateTimeZone $tz): array
    {
        // the admin keeps its username, password and email — only the parts
        // that show up on screen are filled in
        $admin->setAlias('Shuja Shah');
        $admin->setTitle('Studio Lead');
        $admin->setTimezone($tz->getName());
        $admin->setPreferenceValue(UserPreference::HOURLY_RATE, 120);
        $admin->setPreferenceValue(UserPreference::INTERNAL_RATE, 70);
        $this->em->persist($admin);

        $people = [
            ['hbrennan', 'Hana Brennan', 'Lead Engineer', 'hana.brennan@chrotrack.local', 110, 64],
            ['mokafor', 'Michael Okafor', 'Backend Engineer', 'michael.okafor@chrotrack.local', 95, 58],
            ['lsvensson', 'Linnea Svensson', 'Product Designer', 'linnea.svensson@chrotrack.local', 88, 52],
            ['rpatel', 'Rohan Patel', 'QA Engineer', 'rohan.patel@chrotrack.local', 78, 46],
        ];

        $users = [$admin];

        foreach ($people as [$username, $alias, $title, $email, $rate, $internal]) {
            $user = $this->em->getRepository(User::class)->findByUsername($username);
            if ($user === null) {
                $user = new User();
                $user->setUsername($username);
                $user->setEmail($email);
                $user->setPassword($this->hasher->hashPassword($user, 'demo-' . $username));
            }

            $user->setAlias($alias);
            $user->setTitle($title);
            $user->setEnabled(true);
            $user->setTimezone($tz->getName());
            $user->setLanguage('en');
            $user->setPreferenceValue(UserPreference::HOURLY_RATE, $rate);
            $user->setPreferenceValue(UserPreference::INTERNAL_RATE, $internal);

            $this->em->persist($user);
            $users[] = $user;
        }

        $this->em->flush();

        return $users;
    }

    /**
     * @return Tag[]
     */
    private function seedTags(): array
    {
        $tags = [];

        foreach (['client-facing', 'internal', 'urgent', 'research', 'refactor', 'blocked'] as $name) {
            $tag = $this->em->getRepository(Tag::class)->findOneBy(['name' => $name]);
            if ($tag === null) {
                $tag = new Tag();
                $tag->setName($name);
            }

            $tag->setVisible(true);
            $this->em->persist($tag);
            $tags[] = $tag;
        }

        $this->em->flush();

        return $tags;
    }

    /**
     * Global worktypes (no project), so every project can book against them.
     *
     * @return Worktype[]
     */
    private function seedWorktypes(): array
    {
        $names = [
            'Frontend Development', 'Backend Development', 'UX Design', 'Code Review',
            'QA & Testing', 'Discovery Workshop', 'Client Meeting', 'Documentation',
            'DevOps & Release', 'Bug Triage',
        ];

        $worktypes = [];

        foreach ($names as $name) {
            $worktype = $this->em->getRepository(Worktype::class)->findOneBy(['name' => $name, 'project' => null]);
            if ($worktype === null) {
                $worktype = new Worktype();
                $worktype->setName($name);
            }

            $worktype->setVisible(true);
            $worktype->setBillable($name !== 'Bug Triage');
            $this->em->persist($worktype);
            $worktypes[] = $worktype;
        }

        $this->em->flush();

        return $worktypes;
    }

    /**
     * @return Project[]
     */
    private function seedCustomersAndProjects(): array
    {
        $data = [
            ['Northwind Trading', 'CT-1001', 'GB', 'accounts@northwind.example', 'Priya Raman', [
                ['Website Rebuild', '#7b3fd4', 48000.0],
                ['Checkout Migration', '#2dd4bf', 26000.0],
            ]],
            [self::MARKER, 'CT-1002', 'DE', 'finance@meridianhealth.example', 'Anke Vogt', [
                ['Patient Portal', '#f472b6', 72000.0],
                ['HL7 Integration', '#38bdf8', 0.0],
            ]],
            ['Lumen Robotics', 'CT-1003', 'NL', 'ap@lumenrobotics.example', 'Joost de Vries', [
                ['Fleet Telemetry', '#fbbf24', 55000.0],
                ['Firmware Dashboard', '#a78bfa', 0.0],
            ]],
            ['Harbourline Logistics', 'CT-1004', 'IE', 'billing@harbourline.example', 'Niamh Doyle', [
                ['Depot Scheduling', '#34d399', 31000.0],
                ['Driver App', '#fb7185', 0.0],
            ]],
            ['Ardent Studio', 'CT-1005', 'FR', 'compta@ardentstudio.example', 'Camille Marchand', [
                ['Brand System', '#60a5fa', 0.0],
                ['Campaign Microsite', '#c084fc', 18000.0],
            ]],
        ];

        $projects = [];

        foreach ($data as [$name, $number, $country, $email, $contact, $projectSpecs]) {
            $customer = $this->em->getRepository(Customer::class)->findOneBy(['name' => $name]);
            if ($customer === null) {
                $customer = new Customer($name);
            }

            $customer->setNumber($number);
            $customer->setCountry($country);
            $customer->setCurrency('EUR');
            $customer->setEmail($email);
            $customer->setContact($contact);
            $customer->setCompany($name . ' Ltd.');
            $customer->setTimezone('Asia/Karachi');
            $customer->setVisible(true);
            $customer->setBillable(true);
            $this->em->persist($customer);

            foreach ($projectSpecs as [$projectName, $color, $budget]) {
                $project = $this->em->getRepository(Project::class)
                    ->findOneBy(['name' => $projectName, 'customer' => $customer]);

                if ($project === null) {
                    $project = new Project();
                    $project->setName($projectName);
                    $project->setCustomer($customer);
                }

                $project->setColor($color);
                $project->setVisible(true);
                $project->setBillable(true);
                $project->setGlobalWorktypes(true);
                $project->setOrderNumber(str_replace('CT-', 'PO-', $number) . '-' . \count($projects));

                if ($budget > 0.0) {
                    $project->setBudget($budget);
                }

                $this->em->persist($project);
                $projects[] = $project;
            }
        }

        $this->em->flush();

        return $projects;
    }

    /**
     * @param User[]    $users
     * @param Project[] $projects
     */
    private function seedTeams(array $users, array $projects): void
    {
        $specs = [
            ['Delivery', [0, 1, 2], \array_slice($projects, 0, 6)],
            ['Design & QA', [0, 3, 4], \array_slice($projects, 6)],
        ];

        foreach ($specs as [$name, $memberIdx, $teamProjects]) {
            $team = $this->em->getRepository(Team::class)->findOneBy(['name' => $name]);
            if ($team === null) {
                $team = new Team($name);
                $team->addTeamlead($users[$memberIdx[0]]);
            }

            foreach ($memberIdx as $i) {
                if (isset($users[$i])) {
                    $team->addUser($users[$i]);
                }
            }

            foreach ($teamProjects as $project) {
                $team->addProject($project);

                if ($project->getCustomer() !== null) {
                    $team->addCustomer($project->getCustomer());
                }
            }

            $this->em->persist($team);
        }
    }

    /**
     * Deletes only the rows this command previously wrote — matched on the
     * SEED_FLAG meta field. Hand-entered time has no such field and survives.
     */
    private function purgeSeededTimesheets(): int
    {
        $ids = $this->em->createQueryBuilder()
            ->select('IDENTITY(m.timesheet)')
            ->from(TimesheetMeta::class, 'm')
            ->where('m.name = :flag')
            ->setParameter('flag', self::SEED_FLAG)
            ->getQuery()
            ->getSingleColumnResult();

        if ($ids === []) {
            return 0;
        }

        foreach (array_chunk($ids, 500) as $chunk) {
            $this->em->createQueryBuilder()
                ->delete(Timesheet::class, 't')
                ->where('t.id IN (:ids)')
                ->setParameter('ids', $chunk)
                ->getQuery()
                ->execute();
        }

        return \count($ids);
    }

    /**
     * A template is required before any invoice can be created. The renderer id
     * is the document filename up to the first dot (see Model\InvoiceDocument),
     * so 'invoice' selects templates/invoice/renderer/invoice.html.twig — the
     * customised template this fork keeps.
     */
    private function seedInvoiceTemplate(): void
    {
        if ($this->em->getRepository(InvoiceTemplate::class)->findOneBy(['name' => 'ChroTrack Standard']) !== null) {
            return;
        }

        $template = new InvoiceTemplate();
        $template->setName('ChroTrack Standard');
        $template->setTitle('Invoice');
        $template->setRenderer('invoice');
        $template->setCalculator('default');
        $template->setNumberGenerator('default');
        $template->setCompany('ChroTrack Studio');
        $template->setVatId('DE' . '271234567');
        $template->setAddress("ChroTrack Studio
Schonhauser Allee 42
10435 Berlin");
        $template->setContact("hello@chrotrack.local
+49 30 1234 5678");
        $template->setPaymentTerms('Payable within 14 days, net.');
        $template->setPaymentDetails("IBAN DE00 0000 0000 0000 0000 00
BIC CHROTRCK");
        $template->setDueDays(14);
        $template->setVat(19.0);
        $template->setLanguage('en');

        $this->em->persist($template);
    }

    /**
     * Ten weeks of weekday work. Each user gets a handful of entries a day on
     * 15-minute boundaries, laid end to end from 09:00 so nothing overlaps and
     * nothing lands in the future.
     *
     * @param User[]     $users
     * @param Project[]  $projects
     * @param Worktype[] $worktypes
     * @param Tag[]      $tags
     */
    private function seedFlag(): TimesheetMeta
    {
        $meta = new TimesheetMeta();
        $meta->setName(self::SEED_FLAG);
        $meta->setValue('1');
        $meta->setIsVisible(false);

        return $meta;
    }

    private function seedTimesheets(
        array $users,
        array $projects,
        array $worktypes,
        array $tags,
        \DateTimeZone $tz,
    ): int {
        $descriptions = [
            'Frontend Development' => ['Rebuilt the filter panel', 'Responsive pass on the dashboard grid', 'Replaced the legacy date picker', 'Wired the results table to the new endpoint'],
            'Backend Development' => ['Added pagination to the search endpoint', 'Reworked the import queue', 'Split the billing service', 'Cached the customer lookup'],
            'UX Design' => ['Wireframes for the onboarding flow', 'Reviewed the empty states', 'Colour and contrast pass', 'Prototyped the new navigation'],
            'Code Review' => ['Reviewed the checkout branch', 'Pairing on the migration PR', 'Follow-up review after changes'],
            'QA & Testing' => ['Regression pass on the booking flow', 'Wrote the smoke suite', 'Cross-browser check', 'Retested the reported defects'],
            'Discovery Workshop' => ['Scoping session with stakeholders', 'Mapped the current process', 'Requirements write-up'],
            'Client Meeting' => ['Weekly progress call', 'Sprint demo', 'Backlog refinement with the client'],
            'Documentation' => ['Updated the deployment notes', 'API reference pass', 'Wrote the handover guide'],
            'DevOps & Release' => ['Cut the release candidate', 'Tuned the build pipeline', 'Rotated the staging credentials'],
            'Bug Triage' => ['Triaged the weekend reports', 'Reproduced the sync defect', 'Closed out stale tickets'],
        ];

        $slotLengths = [60, 90, 120, 45, 75, 30, 150];
        $now = new \DateTime('now', $tz);
        $created = 0;
        $seed = 20261130;

        // tiny deterministic PRNG: the same seed always rebuilds the same weeks,
        // so re-seeding reproduces the screenshots instead of shuffling them
        $rand = static function (int $max) use (&$seed): int {
            $seed = ($seed * 1103515245 + 12345) & 0x7FFFFFFF;

            return $seed % $max;
        };

        for ($day = self::WEEKS * 7; $day >= 0; $day--) {
            $date = (new \DateTime('today', $tz))->modify("-{$day} days");

            if ((int) $date->format('N') >= 6) {   // skip Saturday and Sunday
                continue;
            }

            foreach ($users as $user) {
                $cursor = (clone $date)->setTime(9, 0);

                // aim for a believable 6h30-8h30 day rather than a fixed entry
                // count, which produced 1h days next to 10h ones
                $target = 390 + $rand(121);
                $booked = 0;

                while ($booked < $target) {
                    $minutes = $slotLengths[$rand(\count($slotLengths))];
                    $begin = clone $cursor;
                    $end = (clone $begin)->modify("+{$minutes} minutes");

                    // never write an entry that runs into the future
                    if ($end > $now) {
                        break;
                    }

                    $booked += $minutes;

                    // leave a gap, and break for lunch once midday is crossed
                    $cursor = (clone $end)->modify('+15 minutes');
                    if ((int) $begin->format('H') < 12 && (int) $cursor->format('H') >= 12) {
                        $cursor->modify('+45 minutes');
                    }

                    $project = $projects[$rand(\count($projects))];
                    $worktype = $worktypes[$rand(\count($worktypes))];
                    $pool = $descriptions[$worktype->getName()] ?? ['Project work'];

                    $entry = new Timesheet();
                    $entry->setUser($user);
                    $entry->setProject($project);
                    $entry->setWorktype($worktype);
                    $entry->setBegin($begin);
                    $entry->setEnd($end);
                    $entry->setTimezone($tz->getName());
                    $entry->setCategory(Timesheet::WORK);
                    $entry->setDescription($pool[$rand(\count($pool))]);
                    $entry->setBillable($worktype->isBillable() && $rand(10) > 1);
                    $entry->addTag($tags[$rand(\count($tags))]);
                    $entry->setMetaField($this->seedFlag());

                    $this->em->persist($entry);
                    $created++;
                }
            }

            // flush per day to keep the unit of work small
            $this->em->flush();
        }

        // entries that existed before this command ran were priced at 0.00 because
        // no hourly rate existed yet; persisting them lets the calculators reprice
        foreach ($this->em->getRepository(Timesheet::class)->findBy(['rate' => 0.0]) as $stale) {
            if ($stale->getEnd() === null) {
                continue;
            }

            // a bare persist() schedules no update, so the calculators would not
            // run — clearing the stored hourly rate is the change that triggers
            // RateCalculator to resolve it from the user's preference
            $stale->setHourlyRate(null);
            $stale->setInternalRate(null);
            $this->em->persist($stale);
        }
        $this->em->flush();

        // one entry still running for the admin, so the top bar shows a live timer
        $running = new Timesheet();
        $running->setUser($users[0]);
        $running->setProject($projects[0]);
        $running->setWorktype($worktypes[0]);
        $running->setBegin((new \DateTime('now', $tz))->modify('-35 minutes'));
        $running->setTimezone($tz->getName());
        $running->setCategory(Timesheet::WORK);
        $running->setDescription('Polishing the sidebar rail');
        $running->setBillable(true);
        $running->setMetaField($this->seedFlag());
        $this->em->persist($running);
        $this->em->flush();

        return $created + 1;
    }
}
