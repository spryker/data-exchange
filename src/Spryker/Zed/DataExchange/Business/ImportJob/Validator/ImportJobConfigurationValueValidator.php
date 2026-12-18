<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJob\Validator;

use Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer;
use Generated\Shared\Transfer\ErrorTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ConfigurableDataExchangeStepInterface;

class ImportJobConfigurationValueValidator implements ImportJobConfigurationValueValidatorInterface
{
    protected const string ERROR_MESSAGE_REQUIRED_CONFIGURATION = 'Configuration "%s" is required.';

    protected const string ERROR_MESSAGE_VALUE_NOT_ALLOWED = 'Value "%s" is not allowed for configuration "%s".';

    protected const string ERROR_MESSAGE_VALUE_NOT_A_LIST = 'Configuration "%s" must be a list of option values.';

    protected const string ERROR_MESSAGE_DUPLICATE_VALUE = 'Value "%s" is selected more than once for configuration "%s".';

    /**
     * @param array<string, mixed> $importJobConfiguration
     * @param array<string, array<string, \Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer>> $dataExchangeStepConfigurationTransfers
     *
     * @return array<\Generated\Shared\Transfer\ErrorTransfer>
     */
    public function validateValues(
        array $importJobConfiguration,
        array $dataExchangeStepConfigurationTransfers,
        bool $isMissingRequiredConfigurationAllowed
    ): array {
        $errorTransfers = [];

        foreach ($dataExchangeStepConfigurationTransfers as $stepKey => $stepDataExchangeStepConfigurationTransfers) {
            $stepConfiguration = $importJobConfiguration[$stepKey] ?? [];

            if (!is_array($stepConfiguration)) {
                continue;
            }

            $errorTransfers = [
                ...$errorTransfers,
                ...$this->validateStepValues((string)$stepKey, $stepConfiguration, $stepDataExchangeStepConfigurationTransfers, $isMissingRequiredConfigurationAllowed),
            ];
        }

        return $errorTransfers;
    }

    /**
     * @param array<mixed> $stepConfiguration
     * @param array<string, \Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer> $stepDataExchangeStepConfigurationTransfers
     *
     * @return array<\Generated\Shared\Transfer\ErrorTransfer>
     */
    protected function validateStepValues(
        string $stepKey,
        array $stepConfiguration,
        array $stepDataExchangeStepConfigurationTransfers,
        bool $isMissingRequiredConfigurationAllowed
    ): array {
        $errorTransfers = [];

        foreach ($stepDataExchangeStepConfigurationTransfers as $configurationKey => $dataExchangeStepConfigurationTransfer) {
            $errorTransfer = $this->validateValue(
                $stepConfiguration[$configurationKey] ?? null,
                sprintf(ImportJobConfigurationValidatorInterface::CONFIGURATION_IDENTIFIER_FORMAT, $stepKey, $configurationKey),
                $dataExchangeStepConfigurationTransfer,
                $isMissingRequiredConfigurationAllowed,
            );

            if ($errorTransfer !== null) {
                $errorTransfers[] = $errorTransfer;
            }
        }

        return $errorTransfers;
    }

    protected function validateValue(
        mixed $configurationValue,
        string $configurationIdentifier,
        DataExchangeStepConfigurationTransfer $dataExchangeStepConfigurationTransfer,
        bool $isMissingRequiredConfigurationAllowed
    ): ?ErrorTransfer {
        if ($this->isValueEmpty($configurationValue)) {
            return $this->findMissingRequiredValueError($configurationIdentifier, $dataExchangeStepConfigurationTransfer, $isMissingRequiredConfigurationAllowed);
        }

        if ($dataExchangeStepConfigurationTransfer->getConfigurationType() === ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_MULTISELECT) {
            return $this->validateMultiselectValue($configurationValue, $configurationIdentifier, $dataExchangeStepConfigurationTransfer);
        }

        if ($this->isValueAllowed($configurationValue, $dataExchangeStepConfigurationTransfer)) {
            return null;
        }

        return $this->createValueNotAllowedErrorTransfer($configurationValue, $configurationIdentifier);
    }

    protected function validateMultiselectValue(
        mixed $configurationValue,
        string $configurationIdentifier,
        DataExchangeStepConfigurationTransfer $dataExchangeStepConfigurationTransfer
    ): ?ErrorTransfer {
        if (!is_array($configurationValue) || !array_is_list($configurationValue)) {
            return $this->createErrorTransfer(sprintf(static::ERROR_MESSAGE_VALUE_NOT_A_LIST, $configurationIdentifier));
        }

        $selectedValues = [];

        foreach ($configurationValue as $selectedValue) {
            if (!is_string($selectedValue) || !$this->isConfigurationOption($selectedValue, $dataExchangeStepConfigurationTransfer)) {
                return $this->createValueNotAllowedErrorTransfer($selectedValue, $configurationIdentifier);
            }

            if (isset($selectedValues[$selectedValue])) {
                return $this->createErrorTransfer(sprintf(static::ERROR_MESSAGE_DUPLICATE_VALUE, $selectedValue, $configurationIdentifier));
            }

            $selectedValues[$selectedValue] = true;
        }

        return null;
    }

    protected function isValueEmpty(mixed $configurationValue): bool
    {
        return $configurationValue === null || $configurationValue === '' || $configurationValue === [];
    }

    protected function findMissingRequiredValueError(
        string $configurationIdentifier,
        DataExchangeStepConfigurationTransfer $dataExchangeStepConfigurationTransfer,
        bool $isMissingRequiredConfigurationAllowed
    ): ?ErrorTransfer {
        if (!$dataExchangeStepConfigurationTransfer->getIsConfigurationRequired() || $isMissingRequiredConfigurationAllowed) {
            return null;
        }

        return $this->createErrorTransfer(sprintf(static::ERROR_MESSAGE_REQUIRED_CONFIGURATION, $configurationIdentifier));
    }

    protected function isValueAllowed(mixed $configurationValue, DataExchangeStepConfigurationTransfer $dataExchangeStepConfigurationTransfer): bool
    {
        if (!is_string($configurationValue)) {
            return false;
        }

        if ($dataExchangeStepConfigurationTransfer->getConfigurationType() === ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_AUTOCOMPLETE) {
            return true;
        }

        return $this->isConfigurationOption($configurationValue, $dataExchangeStepConfigurationTransfer);
    }

    protected function isConfigurationOption(string $configurationValue, DataExchangeStepConfigurationTransfer $dataExchangeStepConfigurationTransfer): bool
    {
        foreach ($dataExchangeStepConfigurationTransfer->getConfigurationOptions() as $dataExchangeStepConfigurationOptionTransfer) {
            if ($dataExchangeStepConfigurationOptionTransfer->getValue() === $configurationValue) {
                return true;
            }
        }

        return false;
    }

    protected function createValueNotAllowedErrorTransfer(mixed $configurationValue, string $configurationIdentifier): ErrorTransfer
    {
        return $this->createErrorTransfer(
            sprintf(static::ERROR_MESSAGE_VALUE_NOT_ALLOWED, is_scalar($configurationValue) ? $configurationValue : gettype($configurationValue), $configurationIdentifier),
        );
    }

    protected function createErrorTransfer(string $message): ErrorTransfer
    {
        return (new ErrorTransfer())->setMessage($message);
    }
}
