<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJob\Validator;

use Generated\Shared\Transfer\ErrorTransfer;

class ImportJobConfigurationKeyValidator implements ImportJobConfigurationKeyValidatorInterface
{
    protected const string ERROR_MESSAGE_UNKNOWN_STEP = 'Step "%s" has no configuration for this job type.';

    protected const string ERROR_MESSAGE_STEP_CONFIGURATION_NOT_AN_OBJECT = 'Configuration of step "%s" must be an object.';

    protected const string ERROR_MESSAGE_UNKNOWN_CONFIGURATION = 'Configuration "%s" does not exist for this job type.';

    /**
     * @param array<string, mixed> $importJobConfiguration
     * @param array<string, array<string, \Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer>> $dataExchangeStepConfigurationTransfers
     *
     * @return array<\Generated\Shared\Transfer\ErrorTransfer>
     */
    public function validateKeys(array $importJobConfiguration, array $dataExchangeStepConfigurationTransfers): array
    {
        $errorTransfers = [];

        foreach ($importJobConfiguration as $stepKey => $stepConfiguration) {
            $errorTransfers = [
                ...$errorTransfers,
                ...$this->validateStepKeys((string)$stepKey, $stepConfiguration, $dataExchangeStepConfigurationTransfers[$stepKey] ?? null),
            ];
        }

        return $errorTransfers;
    }

    /**
     * @param array<string, \Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer>|null $stepDataExchangeStepConfigurationTransfers
     *
     * @return array<\Generated\Shared\Transfer\ErrorTransfer>
     */
    protected function validateStepKeys(string $stepKey, mixed $stepConfiguration, ?array $stepDataExchangeStepConfigurationTransfers): array
    {
        if ($stepDataExchangeStepConfigurationTransfers === null) {
            return [$this->createErrorTransfer(sprintf(static::ERROR_MESSAGE_UNKNOWN_STEP, $stepKey))];
        }

        if (!is_array($stepConfiguration)) {
            return [$this->createErrorTransfer(sprintf(static::ERROR_MESSAGE_STEP_CONFIGURATION_NOT_AN_OBJECT, $stepKey))];
        }

        $unknownConfigurationKeys = array_diff_key($stepConfiguration, $stepDataExchangeStepConfigurationTransfers);

        return array_map(
            fn (int|string $configurationKey): ErrorTransfer => $this->createErrorTransfer(
                sprintf(static::ERROR_MESSAGE_UNKNOWN_CONFIGURATION, sprintf(ImportJobConfigurationValidatorInterface::CONFIGURATION_IDENTIFIER_FORMAT, $stepKey, $configurationKey)),
            ),
            array_keys($unknownConfigurationKeys),
        );
    }

    protected function createErrorTransfer(string $message): ErrorTransfer
    {
        return (new ErrorTransfer())->setMessage($message);
    }
}
