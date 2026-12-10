<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\StepConfiguration\Reader;

use Generated\Shared\Transfer\ImportStepConfigurationCollectionTransfer;
use Generated\Shared\Transfer\ImportStepConfigurationCriteriaTransfer;

interface ImportStepConfigurationReaderInterface
{
    public function getImportStepConfigurationCollection(
        ImportStepConfigurationCriteriaTransfer $importStepConfigurationCriteriaTransfer
    ): ImportStepConfigurationCollectionTransfer;

    /**
     * @return array<string, array<string, \Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer>>
     */
    public function getConfigurationsIndexedByStepKey(string $importType): array;
}
