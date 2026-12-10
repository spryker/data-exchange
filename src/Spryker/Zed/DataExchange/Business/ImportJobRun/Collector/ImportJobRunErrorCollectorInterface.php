<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJobRun\Collector;

use Generated\Shared\Transfer\ImportJobRunImportResultTransfer;

interface ImportJobRunErrorCollectorInterface
{
    public function collectRowError(
        int $idImportJobRun,
        ?int $csvRowNumber,
        string $errorMessage,
        ImportJobRunImportResultTransfer $importJobRunImportResultTransfer
    ): void;

    /**
     * @param array<string> $headerErrorMessages
     */
    public function collectFileRejectedErrors(
        array $headerErrorMessages,
        int $idImportJobRun,
        ImportJobRunImportResultTransfer $importJobRunImportResultTransfer
    ): ImportJobRunImportResultTransfer;
}
