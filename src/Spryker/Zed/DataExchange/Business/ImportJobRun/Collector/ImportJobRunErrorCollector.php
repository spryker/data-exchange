<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJobRun\Collector;

use Generated\Shared\Transfer\ImportJobRunErrorTransfer;
use Generated\Shared\Transfer\ImportJobRunImportResultTransfer;
use Spryker\Zed\DataExchange\DataExchangeConfig;

class ImportJobRunErrorCollector implements ImportJobRunErrorCollectorInterface
{
    protected const string ERROR_MESSAGE_FILE_REJECTED = 'The file was rejected, no rows were imported: %s';

    public function __construct(protected DataExchangeConfig $config)
    {
    }

    public function collectRowError(
        int $idImportJobRun,
        ?int $csvRowNumber,
        string $errorMessage,
        ImportJobRunImportResultTransfer $importJobRunImportResultTransfer
    ): void {
        if ($importJobRunImportResultTransfer->getNumberOfRecordedErrorRowsOrFail() >= $this->config->getImportJobRunErrorRowLimit()) {
            $importJobRunImportResultTransfer->setNumberOfOmittedErrorRows($importJobRunImportResultTransfer->getNumberOfOmittedErrorRowsOrFail() + 1);

            return;
        }

        $importJobRunImportResultTransfer
            ->addPendingImportJobRunError($this->createImportJobRunError($idImportJobRun, $csvRowNumber, $errorMessage))
            ->setNumberOfRecordedErrorRows($importJobRunImportResultTransfer->getNumberOfRecordedErrorRowsOrFail() + 1);
    }

    /**
     * @param array<string> $headerErrorMessages
     */
    public function collectFileRejectedErrors(
        array $headerErrorMessages,
        int $idImportJobRun,
        ImportJobRunImportResultTransfer $importJobRunImportResultTransfer
    ): ImportJobRunImportResultTransfer {
        foreach ($headerErrorMessages as $headerErrorMessage) {
            $importJobRunImportResultTransfer->addPendingImportJobRunError(
                $this->createImportJobRunError($idImportJobRun, null, sprintf(static::ERROR_MESSAGE_FILE_REJECTED, $headerErrorMessage)),
            );
        }

        return $importJobRunImportResultTransfer->setIsFileRejected(true);
    }

    protected function createImportJobRunError(int $idImportJobRun, ?int $csvRowNumber, string $errorMessage): ImportJobRunErrorTransfer
    {
        return (new ImportJobRunErrorTransfer())
            ->setFkImportJobRun($idImportJobRun)
            ->setCsvRowNumber($csvRowNumber)
            ->setErrorMessage($errorMessage);
    }
}
