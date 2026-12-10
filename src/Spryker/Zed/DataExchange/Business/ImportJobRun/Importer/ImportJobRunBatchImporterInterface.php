<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJobRun\Importer;

use Generated\Shared\Transfer\ImportJobRunImportResultTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;

interface ImportJobRunBatchImporterInterface
{
    /**
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface> $steps
     */
    public function importBatch(
        ImportStepRequestTransfer $importStepRequestTransfer,
        int $idImportJobRun,
        array $steps,
        ImportJobRunImportResultTransfer $importJobRunImportResultTransfer
    ): void;

    /**
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface> $steps
     */
    public function resetStepsCaches(array $steps): void;
}
