<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Form;

use Generated\Shared\Transfer\ImportJobTransfer;
use Spryker\Zed\DataExchange\Communication\Form\Type\ImportJobConfigurationAutocompleteType;
use Spryker\Zed\DataExchange\Communication\Form\Type\ImportJobConfigurationChoiceType;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ConfigurableDataExchangeStepInterface;
use Spryker\Zed\Gui\Communication\Form\Type\Select2ComboBoxType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class ImportJobForm extends AbstractType
{
    public const string FIELD_NAME = ImportJobTransfer::NAME;

    public const string FIELD_DESCRIPTION = ImportJobTransfer::DESCRIPTION;

    public const string FIELD_TYPE = ImportJobTransfer::TYPE;

    public const string FIELD_CONFIGURATION = ImportJobTransfer::CONFIGURATION;

    public const string OPTION_TYPE_CHOICES = 'type_choices';

    public const string OPTION_CONFIGURATION_FIELDS_RESOLVER = 'configuration_fields_resolver';

    public const string CONFIGURATION_FIELD_LABEL = 'label';

    public const string CONFIGURATION_FIELD_HELP = 'help';

    public const string CONFIGURATION_FIELD_IS_REQUIRED = 'is_required';

    public const string CONFIGURATION_FIELD_CHOICES = 'choices';

    public const string CONFIGURATION_FIELD_TYPE = 'type';

    public const string CONFIGURATION_FIELD_OPTIONS_DATA_SOURCE_URL = 'options_data_source_url';

    public const string CONFIGURATION_STEP_NAME = 'step_name';

    public const string CONFIGURATION_STEP_DESCRIPTION = 'step_description';

    public const string CONFIGURATION_STEP_FIELDS = 'fields';

    public const string ATTRIBUTE_STEP_NAME = 'data-step-name';

    public const string ATTRIBUTE_STEP_DESCRIPTION = 'data-step-description';

    protected const string ATTRIBUTE_AUTOCOMPLETE_URL = 'data-autocomplete-url';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $this->addNameField($builder)
            ->addDescriptionField($builder)
            ->addTypeField($builder, $options)
            ->addSelectedTypeConfigurationListeners($builder, $options);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ImportJobTransfer::class,
            static::OPTION_TYPE_CHOICES => [],
            static::OPTION_CONFIGURATION_FIELDS_RESOLVER => static fn (string $importType): array => [],
        ]);

        $resolver->setAllowedTypes(static::OPTION_CONFIGURATION_FIELDS_RESOLVER, 'callable');
    }

    protected function addNameField(FormBuilderInterface $builder): static
    {
        $builder->add(static::FIELD_NAME, TextType::class, [
            'label' => 'Name',
            'constraints' => [new NotBlank()],
        ]);

        return $this;
    }

    protected function addDescriptionField(FormBuilderInterface $builder): static
    {
        $builder->add(static::FIELD_DESCRIPTION, TextareaType::class, [
            'label' => 'Description',
            'required' => false,
        ]);

        return $this;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addTypeField(FormBuilderInterface $builder, array $options): static
    {
        $builder->add(static::FIELD_TYPE, Select2ComboBoxType::class, [
            'label' => 'Type',
            'choices' => $options[static::OPTION_TYPE_CHOICES],
            'placeholder' => false,
            'constraints' => [new NotBlank()],
        ]);

        return $this;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function addSelectedTypeConfigurationListeners(FormBuilderInterface $builder, array $options): static
    {
        $resolveConfigurationFields = $options[static::OPTION_CONFIGURATION_FIELDS_RESOLVER];

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $formEvent) use ($resolveConfigurationFields): void {
            /** @var \Generated\Shared\Transfer\ImportJobTransfer $importJobTransfer */
            $importJobTransfer = $formEvent->getData();

            $this->addConfigurationField(
                $formEvent->getForm(),
                $resolveConfigurationFields((string)$importJobTransfer->getType()),
                $importJobTransfer->getConfiguration(),
            );
        });

        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $formEvent) use ($resolveConfigurationFields): void {
            $submittedData = $formEvent->getData();
            $importType = is_array($submittedData) ? (string)($submittedData[static::FIELD_TYPE] ?? '') : '';
            $configurationSteps = $resolveConfigurationFields($importType);

            $submittedData = $this->keepSelectedTypeConfiguration($submittedData, $configurationSteps);

            $formEvent->setData($submittedData);
            $this->addConfigurationField($formEvent->getForm(), $configurationSteps, (array)($submittedData[static::FIELD_CONFIGURATION] ?? []));
        });

        return $this;
    }

    /**
     * @param array<string, array<string, mixed>> $configurationSteps
     * @param array<string, mixed> $configuration
     */
    protected function addConfigurationField(FormInterface $form, array $configurationSteps, array $configuration): void
    {
        $configurationFormBuilder = $form->getConfig()->getFormFactory()->createNamedBuilder(static::FIELD_CONFIGURATION, FormType::class, null, [
            'label' => false,
            'auto_initialize' => false,
        ]);

        foreach ($configurationSteps as $stepKey => $configurationStep) {
            $stepFormBuilder = $configurationFormBuilder->create((string)$stepKey, FormType::class, [
                'label' => false,
                'attr' => [
                    static::ATTRIBUTE_STEP_NAME => $configurationStep[static::CONFIGURATION_STEP_NAME],
                    static::ATTRIBUTE_STEP_DESCRIPTION => $configurationStep[static::CONFIGURATION_STEP_DESCRIPTION],
                ],
            ]);
            $stepConfiguration = is_array($configuration[$stepKey] ?? null) ? $configuration[$stepKey] : [];

            foreach ($configurationStep[static::CONFIGURATION_STEP_FIELDS] as $configurationKey => $configurationField) {
                $this->addStepConfigurationField($stepFormBuilder, (string)$configurationKey, $configurationField, $stepConfiguration[$configurationKey] ?? null);
            }

            $configurationFormBuilder->add($stepFormBuilder);
        }

        $configurationFormBuilder->addModelTransformer($this->createFilledConfigurationTransformer($configurationSteps));
        $form->add($configurationFormBuilder->getForm());
    }

    /**
     * @param array<string, mixed> $configurationField
     */
    protected function addStepConfigurationField(FormBuilderInterface $stepFormBuilder, string $configurationKey, array $configurationField, mixed $value): void
    {
        if ($configurationField[static::CONFIGURATION_FIELD_TYPE] === ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_AUTOCOMPLETE) {
            $this->addAutocompleteConfigurationField($stepFormBuilder, $configurationKey, $configurationField, $value);

            return;
        }

        $stepFormBuilder->add($configurationKey, ImportJobConfigurationChoiceType::class, [
            'label' => $configurationField[static::CONFIGURATION_FIELD_LABEL],
            'help' => $configurationField[static::CONFIGURATION_FIELD_HELP],
            'required' => $configurationField[static::CONFIGURATION_FIELD_IS_REQUIRED],
            'choices' => $configurationField[static::CONFIGURATION_FIELD_CHOICES],
            'multiple' => $configurationField[static::CONFIGURATION_FIELD_TYPE] === ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_MULTISELECT,
            ImportJobConfigurationChoiceType::OPTION_CHOICE_DESCRIPTIONS => $configurationField[ImportJobConfigurationChoiceType::OPTION_CHOICE_DESCRIPTIONS],
            ImportJobConfigurationChoiceType::OPTION_DISABLED_CHOICES => $configurationField[ImportJobConfigurationChoiceType::OPTION_DISABLED_CHOICES],
        ]);
    }

    /**
     * @param array<string, mixed> $configurationField
     */
    protected function addAutocompleteConfigurationField(
        FormBuilderInterface $stepFormBuilder,
        string $configurationKey,
        array $configurationField,
        mixed $value,
    ): void {
        $stepFormBuilder->add($configurationKey, ImportJobConfigurationAutocompleteType::class, [
            'label' => $configurationField[static::CONFIGURATION_FIELD_LABEL],
            'help' => $configurationField[static::CONFIGURATION_FIELD_HELP],
            'required' => $configurationField[static::CONFIGURATION_FIELD_IS_REQUIRED],
            'choices' => $this->createAutocompleteChoices($configurationField[static::CONFIGURATION_FIELD_CHOICES], $value),
            'attr' => [static::ATTRIBUTE_AUTOCOMPLETE_URL => $configurationField[static::CONFIGURATION_FIELD_OPTIONS_DATA_SOURCE_URL]],
        ]);
    }

    /**
     * @param array<string, string> $choices
     *
     * @return array<string, string>
     */
    protected function createAutocompleteChoices(array $choices, mixed $value): array
    {
        if (!is_string($value) || $value === '' || in_array($value, $choices, true)) {
            return $choices;
        }

        return $choices + [$value => $value];
    }

    /**
     * @param array<string, array<string, mixed>> $configurationSteps
     */
    protected function keepSelectedTypeConfiguration(mixed $submittedData, array $configurationSteps): mixed
    {
        if (!is_array($submittedData) || !is_array($submittedData[static::FIELD_CONFIGURATION] ?? null)) {
            return $submittedData;
        }

        $submittedData[static::FIELD_CONFIGURATION] = $this->filterDeclaredConfiguration($submittedData[static::FIELD_CONFIGURATION], $configurationSteps);

        return $submittedData;
    }

    /**
     * @param array<string, array<string, mixed>> $configurationSteps
     */
    protected function createFilledConfigurationTransformer(array $configurationSteps): CallbackTransformer
    {
        return new CallbackTransformer(
            static fn (?array $configuration): array => $configuration ?? [],
            fn (?array $configuration): array => $this->removeEmptyStepConfiguration(
                $this->filterDeclaredConfiguration($configuration ?? [], $configurationSteps),
            ),
        );
    }

    /**
     * @param array<mixed> $configuration
     * @param array<string, array<string, mixed>> $configurationSteps
     *
     * @return array<string, array<string, mixed>>
     */
    protected function filterDeclaredConfiguration(array $configuration, array $configurationSteps): array
    {
        $declaredConfiguration = [];

        foreach (array_intersect_key($configuration, $configurationSteps) as $stepKey => $stepConfiguration) {
            $declaredConfiguration[$stepKey] = is_array($stepConfiguration)
                ? array_intersect_key($stepConfiguration, $configurationSteps[$stepKey][static::CONFIGURATION_STEP_FIELDS])
                : [];
        }

        return $declaredConfiguration;
    }

    /**
     * @param array<string, array<string, mixed>> $configuration
     *
     * @return array<string, array<string, mixed>>
     */
    protected function removeEmptyStepConfiguration(array $configuration): array
    {
        $filledConfiguration = [];

        foreach ($configuration as $stepKey => $stepConfiguration) {
            $stepConfiguration = array_filter(
                $stepConfiguration,
                static fn (mixed $configurationValue): bool => $configurationValue !== null && $configurationValue !== '',
            );

            if ($stepConfiguration !== []) {
                $filledConfiguration[$stepKey] = $stepConfiguration;
            }
        }

        return $filledConfiguration;
    }
}
