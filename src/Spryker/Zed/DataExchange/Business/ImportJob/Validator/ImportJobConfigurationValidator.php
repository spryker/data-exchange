<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJob\Validator;

use Generated\Shared\Transfer\ImportJobTransfer;
use Spryker\Zed\DataExchange\Business\StepConfiguration\Reader\ImportStepConfigurationReaderInterface;

class ImportJobConfigurationValidator implements ImportJobConfigurationValidatorInterface
{
    public function __construct(
        protected ImportStepConfigurationReaderInterface $importStepConfigurationReader,
        protected ImportJobConfigurationKeyValidatorInterface $importJobConfigurationKeyValidator,
        protected ImportJobConfigurationValueValidatorInterface $importJobConfigurationValueValidator,
    ) {
    }

    /**
     * @return array<\Generated\Shared\Transfer\ErrorTransfer>
     */
    public function validate(ImportJobTransfer $importJobTransfer, bool $isMissingRequiredConfigurationAllowed = false): array
    {
        $importJobConfiguration = $importJobTransfer->getConfiguration();
        $dataExchangeStepConfigurationTransfers = $this->importStepConfigurationReader->getConfigurationsIndexedByStepKey($importJobTransfer->getTypeOrFail());

        return [
            ...$this->importJobConfigurationKeyValidator->validateKeys($importJobConfiguration, $dataExchangeStepConfigurationTransfers),
            ...$this->importJobConfigurationValueValidator->validateValues($importJobConfiguration, $dataExchangeStepConfigurationTransfers, $isMissingRequiredConfigurationAllowed),
        ];
    }
}
