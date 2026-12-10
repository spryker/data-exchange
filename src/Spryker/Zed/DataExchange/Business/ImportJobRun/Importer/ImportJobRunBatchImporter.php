<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJobRun\Importer;

use Generated\Shared\Transfer\EventEntityTransfer;
use Generated\Shared\Transfer\ImportJobRunImportResultTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Collector\ImportJobRunErrorCollectorInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\CacheResettableImportStepInterface;
use Spryker\Zed\Event\Business\EventFacadeInterface;

class ImportJobRunBatchImporter implements ImportJobRunBatchImporterInterface
{
    public function __construct(
        protected EventFacadeInterface $eventFacade,
        protected ImportJobRunErrorCollectorInterface $importJobRunErrorCollector,
    ) {
    }

    /**
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface> $steps
     */
    public function importBatch(
        ImportStepRequestTransfer $importStepRequestTransfer,
        int $idImportJobRun,
        array $steps,
        ImportJobRunImportResultTransfer $importJobRunImportResultTransfer
    ): void {
        $this->executeSteps($importStepRequestTransfer, $idImportJobRun, $steps, $importJobRunImportResultTransfer);

        $this->triggerPublishEvents($importJobRunImportResultTransfer->getPublishEvents());
        $importJobRunImportResultTransfer->setPublishEvents([]);

        $this->resetStepsCaches($steps);
    }

    /**
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface> $steps
     */
    public function resetStepsCaches(array $steps): void
    {
        foreach ($steps as $step) {
            if ($step instanceof CacheResettableImportStepInterface) {
                $step->resetCache();
            }
        }
    }

    /**
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface> $steps
     */
    protected function executeSteps(
        ImportStepRequestTransfer $importStepRequestTransfer,
        int $idImportJobRun,
        array $steps,
        ImportJobRunImportResultTransfer $importJobRunImportResultTransfer
    ): void {
        $numberOfRows = count($importStepRequestTransfer->getRows());
        $failedRowNumbers = [];

        foreach ($steps as $step) {
            $importStepResponseTransfer = $step->executeBatch($importStepRequestTransfer);
            $failedRowNumbers += $this->collectStepErrors($importStepResponseTransfer, $idImportJobRun, $importJobRunImportResultTransfer);
            $this->collectStepPublishEvents($importStepResponseTransfer, $importJobRunImportResultTransfer);
        }

        $importJobRunImportResultTransfer
            ->setNumberOfProcessedLines($importJobRunImportResultTransfer->getNumberOfProcessedLinesOrFail() + $numberOfRows)
            ->setNumberOfSuccessfullyProcessedLines($importJobRunImportResultTransfer->getNumberOfSuccessfullyProcessedLinesOrFail() + $numberOfRows - count($failedRowNumbers))
            ->setNumberOfFailedLines($importJobRunImportResultTransfer->getNumberOfFailedLinesOrFail() + count($failedRowNumbers));
    }

    /**
     * @return array<int, bool>
     */
    protected function collectStepErrors(
        ImportStepResponseTransfer $importStepResponseTransfer,
        int $idImportJobRun,
        ImportJobRunImportResultTransfer $importJobRunImportResultTransfer
    ): array {
        $failedRowNumbers = [];

        foreach ($importStepResponseTransfer->getErrors() as $importStepErrorTransfer) {
            $failedRowNumbers[$importStepErrorTransfer->getCsvRowNumberOrFail()] = true;
            $this->importJobRunErrorCollector->collectRowError(
                $idImportJobRun,
                $importStepErrorTransfer->getCsvRowNumber(),
                $importStepErrorTransfer->getErrorMessageOrFail(),
                $importJobRunImportResultTransfer,
            );
        }

        return $failedRowNumbers;
    }

    protected function collectStepPublishEvents(
        ImportStepResponseTransfer $importStepResponseTransfer,
        ImportJobRunImportResultTransfer $importJobRunImportResultTransfer
    ): void {
        $publishEvents = $importJobRunImportResultTransfer->getPublishEvents();

        foreach ($importStepResponseTransfer->getPublishEvents() as $importStepPublishEventTransfer) {
            $entityId = $importStepPublishEventTransfer->getEntityIdOrFail();
            $publishEvents[$importStepPublishEventTransfer->getEventNameOrFail()][$entityId] = (new EventEntityTransfer())->setId($entityId);
        }

        $importJobRunImportResultTransfer->setPublishEvents($publishEvents);
    }

    /**
     * @param array<string, array<int, \Generated\Shared\Transfer\EventEntityTransfer>> $publishEvents
     */
    protected function triggerPublishEvents(array $publishEvents): void
    {
        foreach ($publishEvents as $eventName => $eventEntityTransfers) {
            $this->eventFacade->triggerBulk($eventName, array_values($eventEntityTransfers));
        }
    }
}
