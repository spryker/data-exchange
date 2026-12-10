<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJobRun\Writer;

use ArrayObject;
use DateTime;
use Generated\Shared\Transfer\ImportJobRunErrorTransfer;
use Generated\Shared\Transfer\ImportJobRunImportResultTransfer;
use Generated\Shared\Transfer\ImportJobRunTransfer;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Resolver\ImportJobRunClaimSettingsResolverInterface;
use Spryker\Zed\DataExchange\DataExchangeConfig;
use Spryker\Zed\DataExchange\Persistence\DataExchangeEntityManagerInterface;
use Spryker\Zed\Kernel\Persistence\EntityManager\TransactionTrait;

class ImportJobRunProgressWriter implements ImportJobRunProgressWriterInterface
{
    use TransactionTrait;

    protected const string DATETIME_FORMAT = 'Y-m-d H:i:s';

    protected const string ERROR_MESSAGE_NO_ROWS_TO_IMPORT = 'The file has no rows to import.';

    public function __construct(
        protected DataExchangeEntityManagerInterface $entityManager,
        protected DataExchangeConfig $config,
        protected ImportJobRunClaimSettingsResolverInterface $importJobRunClaimSettingsResolver,
    ) {
    }

    public function writeProgress(ImportJobRunTransfer $importJobRunTransfer, ImportJobRunImportResultTransfer $importJobRunImportResultTransfer): bool
    {
        $this->mapCounters($importJobRunImportResultTransfer, $importJobRunTransfer)
            ->setLeaseExpiresAt($this->importJobRunClaimSettingsResolver->getLeaseExpiresAt())
            ->setUpdatedAt((new DateTime())->format(static::DATETIME_FORMAT));

        return $this->getTransactionHandler()->handleTransaction(function () use ($importJobRunTransfer, $importJobRunImportResultTransfer): bool {
            return $this->executeWriteProgressTransaction($importJobRunTransfer, $importJobRunImportResultTransfer);
        });
    }

    public function writeFinalStatus(ImportJobRunTransfer $importJobRunTransfer, ImportJobRunImportResultTransfer $importJobRunImportResultTransfer): bool
    {
        $finishedAt = (new DateTime())->format(static::DATETIME_FORMAT);

        $this->mapCounters($importJobRunImportResultTransfer, $importJobRunTransfer)
            ->setStatus($this->resolveFinalStatus($importJobRunImportResultTransfer))
            ->setImportFinishedAt($finishedAt)
            ->setUpdatedAt($finishedAt);

        return $this->getTransactionHandler()->handleTransaction(function () use ($importJobRunTransfer, $importJobRunImportResultTransfer): bool {
            return $this->executeWriteFinalStatusTransaction($importJobRunTransfer, $importJobRunImportResultTransfer);
        });
    }

    protected function executeWriteProgressTransaction(
        ImportJobRunTransfer $importJobRunTransfer,
        ImportJobRunImportResultTransfer $importJobRunImportResultTransfer
    ): bool {
        if (!$this->entityManager->updateClaimedImportJobRun($importJobRunTransfer)) {
            return false;
        }

        $this->createPendingImportJobRunErrors($importJobRunImportResultTransfer);
        $importJobRunImportResultTransfer->setPendingImportJobRunErrors(new ArrayObject());

        return true;
    }

    protected function executeWriteFinalStatusTransaction(
        ImportJobRunTransfer $importJobRunTransfer,
        ImportJobRunImportResultTransfer $importJobRunImportResultTransfer
    ): bool {
        if (!$this->entityManager->updateClaimedImportJobRun($importJobRunTransfer)) {
            return false;
        }

        $this->createPendingImportJobRunErrors($importJobRunImportResultTransfer);

        if (!$importJobRunImportResultTransfer->getIsFileRejected() && $importJobRunImportResultTransfer->getNumberOfProcessedLinesOrFail() === 0) {
            $this->entityManager->createImportJobRunError(
                (new ImportJobRunErrorTransfer())
                    ->setFkImportJobRun($importJobRunTransfer->getIdImportJobRunOrFail())
                    ->setErrorMessage(static::ERROR_MESSAGE_NO_ROWS_TO_IMPORT),
            );
        }

        return true;
    }

    protected function createPendingImportJobRunErrors(ImportJobRunImportResultTransfer $importJobRunImportResultTransfer): void
    {
        foreach ($importJobRunImportResultTransfer->getPendingImportJobRunErrors() as $importJobRunErrorTransfer) {
            $this->entityManager->createImportJobRunError($importJobRunErrorTransfer);
        }
    }

    protected function mapCounters(
        ImportJobRunImportResultTransfer $importJobRunImportResultTransfer,
        ImportJobRunTransfer $importJobRunTransfer
    ): ImportJobRunTransfer {
        return $importJobRunTransfer
            ->setNumberOfProcessedLines($importJobRunImportResultTransfer->getNumberOfProcessedLinesOrFail())
            ->setNumberOfSuccessfullyProcessedLines($importJobRunImportResultTransfer->getNumberOfSuccessfullyProcessedLinesOrFail())
            ->setNumberOfFailedLines($importJobRunImportResultTransfer->getNumberOfFailedLinesOrFail())
            ->setNumberOfOmittedErrorRows($importJobRunImportResultTransfer->getNumberOfOmittedErrorRowsOrFail())
            ->setNumberOfProcessedBytes($importJobRunImportResultTransfer->getNumberOfProcessedBytes());
    }

    protected function resolveFinalStatus(ImportJobRunImportResultTransfer $importJobRunImportResultTransfer): string
    {
        if ($importJobRunImportResultTransfer->getNumberOfSuccessfullyProcessedLinesOrFail() === 0) {
            return $this->config->getImportStatusFailed();
        }

        if ($importJobRunImportResultTransfer->getNumberOfFailedLinesOrFail() > 0) {
            return $this->config->getImportStatusImportedWithErrors();
        }

        return $this->config->getImportStatusDone();
    }
}
