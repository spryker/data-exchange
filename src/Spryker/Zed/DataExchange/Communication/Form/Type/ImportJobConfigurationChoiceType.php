<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ImportJobConfigurationChoiceType extends AbstractType
{
    public const string OPTION_CHOICE_DESCRIPTIONS = 'choice_descriptions';

    protected const string BLOCK_PREFIX = 'import_job_configuration_choice';

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'expanded' => true,
            'placeholder' => false,
            static::OPTION_CHOICE_DESCRIPTIONS => [],
        ]);

        $resolver->setAllowedTypes(static::OPTION_CHOICE_DESCRIPTIONS, 'array');
    }

    /**
     * @param array<string, mixed> $options
     */
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars[static::OPTION_CHOICE_DESCRIPTIONS] = $options[static::OPTION_CHOICE_DESCRIPTIONS];
    }

    public function getParent(): string
    {
        return ChoiceType::class;
    }

    public function getBlockPrefix(): string
    {
        return static::BLOCK_PREFIX;
    }
}
