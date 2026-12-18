<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Builder;

use Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer;

interface ImportJobConfigurationValueViewBuilderInterface
{
    /**
     * @return array<string, string|null>
     */
    public function buildDeclaredConfigurationView(
        string $stepName,
        DataExchangeStepConfigurationTransfer $dataExchangeStepConfigurationTransfer,
        mixed $storedConfigurationValue
    ): array;

    /**
     * @return array<string, string|null>
     */
    public function buildUndeclaredConfigurationView(string $configurationName, mixed $storedConfigurationValue): array;
}
