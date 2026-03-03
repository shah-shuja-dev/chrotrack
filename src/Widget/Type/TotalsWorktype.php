<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Widget\Type;

use App\Repository\WorktypeRepository;
use App\Repository\Query\WorktypeQuery;
use App\Widget\WidgetInterface;

final class TotalsWorktype extends AbstractWidget
{
    public function __construct(private WorktypeRepository $worktype)
    {
    }

    public function getTitle(): string
    {
        return 'stats.worktypeTotal';
    }

    public function getOptions(array $options = []): array
    {
        return array_merge([
            'route' => 'admin_worktype',
            'icon' => 'worktype',
            'color' => WidgetInterface::COLOR_TOTAL,
        ], parent::getOptions($options));
    }

    public function getData(array $options = []): mixed
    {
        $user = $this->getUser();
        $query = new WorktypeQuery();
        $query->setCurrentUser($user);

        return $this->worktype->countWorktypesForQuery($query);
    }

    /**
     * @return string[]
     */
    public function getPermissions(): array
    {
        return ['view_worktype', 'view_teamlead_worktype', 'view_team_worktype'];
    }

    public function getTemplateName(): string
    {
        return 'widget/widget-more.html.twig';
    }

    public function getId(): string
    {
        return 'TotalsWorktype';
    }
}
