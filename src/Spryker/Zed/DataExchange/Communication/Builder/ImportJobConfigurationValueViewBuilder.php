<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Builder;

use Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ConfigurableDataExchangeStepInterface;

class ImportJobConfigurationValueViewBuilder implements ImportJobConfigurationValueViewBuilderInterface
{
    protected const string UNAVAILABLE_OPTION_LABEL_FORMAT = '%s (no longer available)';

    protected const string MULTISELECT_LABEL_SEPARATOR = ', ';

    protected const string NO_SELECTED_OPTION_LABEL = 'None';

    /**
     * @return array<string, string|null>
     */
    public function buildDeclaredConfigurationView(
        string $stepName,
        DataExchangeStepConfigurationTransfer $dataExchangeStepConfigurationTransfer,
        mixed $storedConfigurationValue
    ): array {
        if ($this->isMultiselectValue($dataExchangeStepConfigurationTransfer, $storedConfigurationValue)) {
            return $this->buildMultiselectConfigurationView($stepName, $dataExchangeStepConfigurationTransfer, $storedConfigurationValue);
        }

        return $this->buildConfigurationView($stepName, $dataExchangeStepConfigurationTransfer, $this->convertToDisplayValue($storedConfigurationValue));
    }

    /**
     * @return array<string, string|null>
     */
    public function buildUndeclaredConfigurationView(string $configurationName, mixed $storedConfigurationValue): array
    {
        return $this->createConfigurationView('', $configurationName, $this->convertToDisplayValue($storedConfigurationValue), null, null);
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
     * @phpstan-assert-if-true array<mixed> $storedConfigurationValue
     */
    protected function isMultiselectValue(DataExchangeStepConfigurationTransfer $dataExchangeStepConfigurationTransfer, mixed $storedConfigurationValue): bool
    {
        return $dataExchangeStepConfigurationTransfer->getConfigurationType() === ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_MULTISELECT
            && is_array($storedConfigurationValue);
    }

    /**
     * @param array<mixed> $storedConfigurationValues
     *
     * @return array<string, string|null>
     */
    protected function buildMultiselectConfigurationView(
        string $stepName,
        DataExchangeStepConfigurationTransfer $dataExchangeStepConfigurationTransfer,
        array $storedConfigurationValues
    ): array {
        $optionLabelsIndexedByValue = [];
        $values = [];
        $labels = [];

        foreach ($dataExchangeStepConfigurationTransfer->getConfigurationOptions() as $dataExchangeStepConfigurationOptionTransfer) {
            $optionValue = $dataExchangeStepConfigurationOptionTransfer->getValueOrFail();
            $optionLabelsIndexedByValue[$optionValue] = $dataExchangeStepConfigurationOptionTransfer->getLabel() ?? $optionValue;

            if ($dataExchangeStepConfigurationOptionTransfer->getIsDisabled()) {
                $values[] = $optionValue;
                $labels[] = $optionLabelsIndexedByValue[$optionValue];
            }
        }

        foreach ($storedConfigurationValues as $storedConfigurationValue) {
            $value = $this->convertToDisplayValue($storedConfigurationValue) ?? gettype($storedConfigurationValue);

            if (in_array($value, $values, true)) {
                continue;
            }

            $values[] = $value;
            $labels[] = $optionLabelsIndexedByValue[$value] ?? sprintf(static::UNAVAILABLE_OPTION_LABEL_FORMAT, $value);
        }

        $configurationName = (string)$dataExchangeStepConfigurationTransfer->getConfigurationName();

        if ($values === []) {
            return $this->createConfigurationView($stepName, $configurationName, '', static::NO_SELECTED_OPTION_LABEL, null);
        }

        return $this->createConfigurationView(
            $stepName,
            $configurationName,
            implode(static::MULTISELECT_LABEL_SEPARATOR, $values),
            implode(static::MULTISELECT_LABEL_SEPARATOR, $labels),
            null,
        );
    }

    protected function convertToDisplayValue(mixed $storedConfigurationValue): ?string
    {
        if (is_scalar($storedConfigurationValue)) {
            return (string)$storedConfigurationValue;
        }

        if (!$this->isListOfScalars($storedConfigurationValue)) {
            return null;
        }

        return implode(static::MULTISELECT_LABEL_SEPARATOR, $storedConfigurationValue);
    }

    /**
     * @phpstan-assert-if-true non-empty-list<scalar> $storedConfigurationValue
     */
    protected function isListOfScalars(mixed $storedConfigurationValue): bool
    {
        return is_array($storedConfigurationValue)
            && $storedConfigurationValue !== []
            && array_is_list($storedConfigurationValue)
            && array_filter($storedConfigurationValue, is_scalar(...)) === $storedConfigurationValue;
    }

    /**
     * @return array<string, string|null>
     */
    protected function createConfigurationView(string $stepName, string $configurationName, ?string $value, ?string $label, ?string $description): array
    {
        return [
            ImportJobConfigurationViewBuilder::VIEW_KEY_STEP_NAME => $stepName,
            ImportJobConfigurationViewBuilder::VIEW_KEY_CONFIGURATION_NAME => $configurationName,
            ImportJobConfigurationViewBuilder::VIEW_KEY_VALUE => $value,
            ImportJobConfigurationViewBuilder::VIEW_KEY_LABEL => $label,
            ImportJobConfigurationViewBuilder::VIEW_KEY_DESCRIPTION => $description,
        ];
    }
}
