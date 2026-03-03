<?php

/*
 * This file is part of the ChroTrack time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Form\Type;

use App\Entity\Worktype;
use App\Form\Helper\WorktypeHelper;
use App\Form\Helper\ProjectHelper;
use App\Repository\WorktypeRepository;
use App\Repository\Query\WorktypeFormTypeQuery;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Custom form field type to select an worktype.
 */
final class WorktypeType extends AbstractType
{
    public function __construct(private WorktypeHelper $worktypeHelper, private ProjectHelper $projectHelper)
    {
    }

    public function getChoiceLabel(Worktype $worktype): string
    {
        return $this->worktypeHelper->getChoiceLabel($worktype);
    }

    public function groupBy(Worktype $worktype, $key, $index): ?string
    {
        if (null === $worktype->getProject()) {
            return null;
        }

        return $this->projectHelper->getChoiceLabel($worktype->getProject());
    }

    /**
     * @param Worktype $worktype
     * @param string $key
     * @param mixed $value
     * @return array<string, string|int|null>
     */
    public function getChoiceAttributes(Worktype $worktype, $key, $value): array
    {
        if (null !== ($project = $worktype->getProject())) {
            return ['data-project' => $project->getId(), 'data-currency' => $project->getCustomer()?->getCurrency()];
        }

        return [];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // documentation is for NelmioApiDocBundle
            'documentation' => [
                'type' => 'integer',
                'description' => 'Worktype ID',
            ],
            'label' => 'worktype',
            'class' => Worktype::class,
            'choice_label' => [$this, 'getChoiceLabel'],
            'choice_attr' => [$this, 'getChoiceAttributes'],
            'group_by' => [$this, 'groupBy'],
            'query_builder_for_user' => true,
            // @var Project|Project[]|int|int[]|null
            'projects' => null,
            // @var Worktype|Worktype[]|int|int[]|null
            'worktypes' => null,
            // @var Worktype|null
            'ignore_worktype' => null,
            'allow_create' => false,
        ]);

        $resolver->setDefault('api_data', function (Options $options) {
            if (false !== $options['allow_create']) {
                return ['create' => 'post_worktype'];
            }

            return [];
        });

        $resolver->setDefault('query_builder', function (Options $options) {
            return function (WorktypeRepository $repo) use ($options) {
                $query = new WorktypeFormTypeQuery($options['worktypes'], $options['projects']);

                if (true === $options['query_builder_for_user']) {
                    $query->setUser($options['user']);
                }

                if (null !== $options['ignore_worktype']) {
                    $query->setWorktypeToIgnore($options['ignore_worktype']);
                }

                return $repo->getQueryBuilderForFormType($query);
            };
        });
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['attr'] = array_merge($view->vars['attr'], [
            'data-option-pattern' => $this->worktypeHelper->getChoicePattern(),
        ]);
    }

    public function getParent(): string
    {
        return EntityType::class;
    }
}
