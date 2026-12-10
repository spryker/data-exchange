<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJob\Validator;

interface ImportJobConfigurationValueValidatorInterface
{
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
    ): array;
}
