<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Form\DataProvider;

use ArrayObject;
use Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer;
use Generated\Shared\Transfer\ImportJobTransfer;
use Generated\Shared\Transfer\ImportStepConfigurationConditionsTransfer;
use Generated\Shared\Transfer\ImportStepConfigurationCriteriaTransfer;
use Spryker\Zed\DataExchange\Business\DataExchangeFacadeInterface;
use Spryker\Zed\DataExchange\Communication\Form\ImportJobForm;
use Spryker\Zed\DataExchange\Communication\Form\Type\ImportJobConfigurationChoiceType;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ConfigurableDataExchangeStepInterface;

class ImportJobFormDataProvider
{
    /**
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface> $schemaPlugins
     */
    public function __construct(
        protected array $schemaPlugins,
        protected DataExchangeFacadeInterface $dataExchangeFacade,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getOptions(): array
    {
        return [
            ImportJobForm::OPTION_TYPE_CHOICES => $this->prepareTypeChoices(),
            ImportJobForm::OPTION_CONFIGURATION_FIELDS_RESOLVER => $this->prepareConfigurationFields(...),
        ];
    }

    public function getData(?string $importType = null): ImportJobTransfer
    {
        $importType ??= $this->findFirstImportType();

        if ($importType === null) {
            return new ImportJobTransfer();
        }

        return (new ImportJobTransfer())
            ->setType($importType)
            ->setConfiguration($this->getDefaultConfiguration($importType));
    }

    /**
     * @return array<string, string>
     */
    protected function prepareTypeChoices(): array
    {
        $choices = [];

        foreach ($this->schemaPlugins as $schemaPlugin) {
            $type = $schemaPlugin->getType();
            $choices[$type] = $type;
        }

        return $choices;
    }

    protected function findFirstImportType(): ?string
    {
        $firstSchemaPlugin = array_values($this->schemaPlugins)[0] ?? null;

        return $firstSchemaPlugin?->getType();
    }

    /**
     * @return array<string, array<string, array<string>|string>>
     */
    protected function getDefaultConfiguration(string $importType): array
    {
        $defaultConfiguration = [];

        foreach ($this->getDataExchangeStepConfigurationCollections($importType) as $dataExchangeStepConfigurationCollectionTransfer) {
            foreach ($dataExchangeStepConfigurationCollectionTransfer->getConfigurations() as $dataExchangeStepConfigurationTransfer) {
                $defaultValue = $this->findDefaultValue($dataExchangeStepConfigurationTransfer);

                if ($defaultValue === null) {
                    continue;
                }

                $defaultConfiguration[$dataExchangeStepConfigurationCollectionTransfer->getStepKeyOrFail()][$dataExchangeStepConfigurationTransfer->getConfigurationKeyOrFail()] = $defaultValue;
            }
        }

        return $defaultConfiguration;
    }

    /**
     * @return array<string>|string|null
     */
    protected function findDefaultValue(DataExchangeStepConfigurationTransfer $dataExchangeStepConfigurationTransfer): array|string|null
    {
        if ($dataExchangeStepConfigurationTransfer->getConfigurationType() === ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_MULTISELECT) {
            $defaultValues = $dataExchangeStepConfigurationTransfer->getDefaultConfigurationValues();

            return $defaultValues === [] ? null : $defaultValues;
        }

        return $dataExchangeStepConfigurationTransfer->getDefaultConfigurationOption()?->getValueOrFail();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function prepareConfigurationFields(string $importType): array
    {
        $configurationSteps = [];

        foreach ($this->getDataExchangeStepConfigurationCollections($importType) as $dataExchangeStepConfigurationCollectionTransfer) {
            $configurationFields = [];

            foreach ($dataExchangeStepConfigurationCollectionTransfer->getConfigurations() as $dataExchangeStepConfigurationTransfer) {
                $configurationFields[$dataExchangeStepConfigurationTransfer->getConfigurationKeyOrFail()] = $this->createConfigurationField($dataExchangeStepConfigurationTransfer);
            }

            $configurationSteps[$dataExchangeStepConfigurationCollectionTransfer->getStepKeyOrFail()] = [
                ImportJobForm::CONFIGURATION_STEP_NAME => $dataExchangeStepConfigurationCollectionTransfer->getStepName(),
                ImportJobForm::CONFIGURATION_STEP_DESCRIPTION => $dataExchangeStepConfigurationCollectionTransfer->getStepDescription(),
                ImportJobForm::CONFIGURATION_STEP_FIELDS => $configurationFields,
            ];
        }

        return $configurationSteps;
    }

    /**
     * @return array<string, mixed>
     */
    protected function createConfigurationField(DataExchangeStepConfigurationTransfer $dataExchangeStepConfigurationTransfer): array
    {
        $choices = [];
        $choiceDescriptions = [];
        $disabledChoices = [];

        foreach ($dataExchangeStepConfigurationTransfer->getConfigurationOptions() as $dataExchangeStepConfigurationOptionTransfer) {
            $value = $dataExchangeStepConfigurationOptionTransfer->getValueOrFail();
            $choices[$dataExchangeStepConfigurationOptionTransfer->getLabel() ?? $value] = $value;

            if ($dataExchangeStepConfigurationOptionTransfer->getDescription() !== null) {
                $choiceDescriptions[$value] = $dataExchangeStepConfigurationOptionTransfer->getDescription();
            }

            if ($dataExchangeStepConfigurationOptionTransfer->getIsDisabled()) {
                $disabledChoices[] = $value;
            }
        }

        $defaultDataExchangeStepConfigurationOptionTransfer = $dataExchangeStepConfigurationTransfer->getDefaultConfigurationOption();
        $defaultValue = $defaultDataExchangeStepConfigurationOptionTransfer?->getValueOrFail();

        if ($defaultValue !== null && !in_array($defaultValue, $choices, true)) {
            $choices[$defaultDataExchangeStepConfigurationOptionTransfer->getLabel() ?? $defaultValue] = $defaultValue;
        }

        return [
            ImportJobForm::CONFIGURATION_FIELD_LABEL => (string)$dataExchangeStepConfigurationTransfer->getConfigurationName(),
            ImportJobForm::CONFIGURATION_FIELD_HELP => $dataExchangeStepConfigurationTransfer->getConfigurationDescription(),
            ImportJobForm::CONFIGURATION_FIELD_IS_REQUIRED => (bool)$dataExchangeStepConfigurationTransfer->getIsConfigurationRequired(),
            ImportJobForm::CONFIGURATION_FIELD_CHOICES => $choices,
            ImportJobForm::CONFIGURATION_FIELD_TYPE => $dataExchangeStepConfigurationTransfer->getConfigurationType(),
            ImportJobForm::CONFIGURATION_FIELD_OPTIONS_DATA_SOURCE_URL => $dataExchangeStepConfigurationTransfer->getOptionsDataSourceUrl(),
            ImportJobConfigurationChoiceType::OPTION_CHOICE_DESCRIPTIONS => $choiceDescriptions,
            ImportJobConfigurationChoiceType::OPTION_DISABLED_CHOICES => $disabledChoices,
        ];
    }

    /**
     * @return \ArrayObject<int, \Generated\Shared\Transfer\DataExchangeStepConfigurationCollectionTransfer>
     */
    protected function getDataExchangeStepConfigurationCollections(string $importType): ArrayObject
    {
        $importStepConfigurationCriteriaTransfer = (new ImportStepConfigurationCriteriaTransfer())
            ->setImportStepConfigurationConditions((new ImportStepConfigurationConditionsTransfer())->setImportType($importType));

        return $this->dataExchangeFacade
            ->getImportStepConfigurationCollection($importStepConfigurationCriteriaTransfer)
            ->getDataExchangeStepConfigurationCollections();
    }
}
