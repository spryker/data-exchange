<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Builder;

use ArrayObject;
use Generated\Shared\Transfer\DataExchangeStepConfigurationCollectionTransfer;
use Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer;
use Generated\Shared\Transfer\ImportJobTransfer;
use Generated\Shared\Transfer\ImportStepConfigurationConditionsTransfer;
use Generated\Shared\Transfer\ImportStepConfigurationCriteriaTransfer;
use Spryker\Zed\DataExchange\Business\DataExchangeFacadeInterface;

class ImportJobConfigurationViewBuilder implements ImportJobConfigurationViewBuilderInterface
{
    public const string VIEW_KEY_STEP_NAME = 'stepName';

    public const string VIEW_KEY_CONFIGURATION_NAME = 'configurationName';

    public const string VIEW_KEY_VALUE = 'value';

    public const string VIEW_KEY_LABEL = 'label';

    public const string VIEW_KEY_DESCRIPTION = 'description';

    public const string VIEW_KEY_STEP_KEY = 'stepKey';

    public const string VIEW_KEY_CONFIGURATIONS = 'configurations';

    protected const string UNDECLARED_CONFIGURATION_NAME_FORMAT = '%s.%s';

    public function __construct(protected DataExchangeFacadeInterface $dataExchangeFacade)
    {
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    public function build(ImportJobTransfer $importJobTransfer): array
    {
        $configurationViews = [];

        foreach ($this->buildSections($importJobTransfer) as $sectionView) {
            $configurationViews = array_merge($configurationViews, $sectionView[static::VIEW_KEY_CONFIGURATIONS]);
        }

        return $configurationViews;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildSections(ImportJobTransfer $importJobTransfer): array
    {
        $sectionViews = [];

        foreach ($this->buildSectionViewsIndexedByStepKey($importJobTransfer) as $sectionView) {
            if ($sectionView[static::VIEW_KEY_CONFIGURATIONS] === []) {
                continue;
            }

            $sectionViews[] = $sectionView;
        }

        return $sectionViews;
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    protected function buildSectionViewsIndexedByStepKey(ImportJobTransfer $importJobTransfer): array
    {
        $importJobConfiguration = $importJobTransfer->getConfiguration();
        $sectionViews = [];

        foreach ($this->getDataExchangeStepConfigurationCollections($importJobTransfer) as $dataExchangeStepConfigurationCollectionTransfer) {
            $stepKey = $dataExchangeStepConfigurationCollectionTransfer->getStepKeyOrFail();
            $stepConfiguration = is_array($importJobConfiguration[$stepKey] ?? null) ? $importJobConfiguration[$stepKey] : [];
            unset($importJobConfiguration[$stepKey]);

            $sectionViews[$stepKey] = $this->createSectionView(
                $stepKey,
                (string)$dataExchangeStepConfigurationCollectionTransfer->getStepName(),
                $this->buildStepConfigurationViews($dataExchangeStepConfigurationCollectionTransfer, $stepConfiguration),
            );
        }

        foreach ($importJobConfiguration as $stepKey => $stepConfiguration) {
            $sectionViews[$stepKey] = $this->createSectionView(
                (string)$stepKey,
                '',
                $this->buildUndeclaredConfigurationViews(is_array($stepConfiguration) ? $stepConfiguration : [], (string)$stepKey),
            );
        }

        return $sectionViews;
    }

    /**
     * @param array<int, array<string, string|null>> $configurationViews
     *
     * @return array<string, mixed>
     */
    protected function createSectionView(string $stepKey, string $stepName, array $configurationViews): array
    {
        return [
            static::VIEW_KEY_STEP_KEY => $stepKey,
            static::VIEW_KEY_STEP_NAME => $stepName,
            static::VIEW_KEY_CONFIGURATIONS => $configurationViews,
        ];
    }

    /**
     * @param array<string, mixed> $stepConfiguration
     *
     * @return array<int, array<string, string|null>>
     */
    protected function buildStepConfigurationViews(
        DataExchangeStepConfigurationCollectionTransfer $dataExchangeStepConfigurationCollectionTransfer,
        array $stepConfiguration
    ): array {
        $configurationViews = [];

        foreach ($dataExchangeStepConfigurationCollectionTransfer->getConfigurations() as $dataExchangeStepConfigurationTransfer) {
            $configurationKey = $dataExchangeStepConfigurationTransfer->getConfigurationKeyOrFail();
            $configurationViews[] = $this->buildConfigurationView(
                (string)$dataExchangeStepConfigurationCollectionTransfer->getStepName(),
                $dataExchangeStepConfigurationTransfer,
                $this->findStoredValue($stepConfiguration, $configurationKey),
            );
            unset($stepConfiguration[$configurationKey]);
        }

        return array_merge(
            $configurationViews,
            $this->buildUndeclaredConfigurationViews($stepConfiguration, $dataExchangeStepConfigurationCollectionTransfer->getStepKeyOrFail()),
        );
    }

    /**
     * @return \ArrayObject<int, \Generated\Shared\Transfer\DataExchangeStepConfigurationCollectionTransfer>
     */
    protected function getDataExchangeStepConfigurationCollections(ImportJobTransfer $importJobTransfer): ArrayObject
    {
        return $this->dataExchangeFacade
            ->getImportStepConfigurationCollection($this->createImportStepConfigurationCriteria($importJobTransfer->getTypeOrFail()))
            ->getDataExchangeStepConfigurationCollections();
    }

    /**
     * @return array<string, string|null>
     */
    protected function buildConfigurationView(
        string $stepName,
        DataExchangeStepConfigurationTransfer $dataExchangeStepConfigurationTransfer,
        ?string $storedConfigurationValue
    ): array {
        $configurationName = (string)$dataExchangeStepConfigurationTransfer->getConfigurationName();

        foreach ($dataExchangeStepConfigurationTransfer->getConfigurationOptions() as $dataExchangeStepConfigurationOptionTransfer) {
            if ($dataExchangeStepConfigurationOptionTransfer->getValue() === $storedConfigurationValue) {
                return $this->createConfigurationView(
                    $stepName,
                    $configurationName,
                    $storedConfigurationValue,
                    $dataExchangeStepConfigurationOptionTransfer->getLabel(),
                    $dataExchangeStepConfigurationOptionTransfer->getDescription(),
                );
            }
        }

        return $this->createConfigurationView($stepName, $configurationName, $storedConfigurationValue, null, null);
    }

    /**
     * @param array<string, mixed> $stepConfiguration
     */
    protected function findStoredValue(array $stepConfiguration, string $configurationKey): ?string
    {
        return $this->convertToDisplayValue($stepConfiguration[$configurationKey] ?? null);
    }

    /**
     * @param array<string, mixed> $stepConfiguration
     *
     * @return array<int, array<string, string|null>>
     */
    protected function buildUndeclaredConfigurationViews(array $stepConfiguration, string $stepKey): array
    {
        $configurationViews = [];

        foreach ($stepConfiguration as $configurationKey => $storedConfigurationValue) {
            $configurationViews[] = $this->createConfigurationView(
                '',
                sprintf(static::UNDECLARED_CONFIGURATION_NAME_FORMAT, $stepKey, $configurationKey),
                $this->convertToDisplayValue($storedConfigurationValue),
                null,
                null,
            );
        }

        return $configurationViews;
    }

    protected function convertToDisplayValue(mixed $storedConfigurationValue): ?string
    {
        return is_scalar($storedConfigurationValue) ? (string)$storedConfigurationValue : null;
    }

    /**
     * @return array<string, string|null>
     */
    protected function createConfigurationView(string $stepName, string $configurationName, ?string $value, ?string $label, ?string $description): array
    {
        return [
            static::VIEW_KEY_STEP_NAME => $stepName,
            static::VIEW_KEY_CONFIGURATION_NAME => $configurationName,
            static::VIEW_KEY_VALUE => $value,
            static::VIEW_KEY_LABEL => $label,
            static::VIEW_KEY_DESCRIPTION => $description,
        ];
    }

    protected function createImportStepConfigurationCriteria(string $importType): ImportStepConfigurationCriteriaTransfer
    {
        return (new ImportStepConfigurationCriteriaTransfer())
            ->setImportStepConfigurationConditions((new ImportStepConfigurationConditionsTransfer())->setImportType($importType));
    }
}
