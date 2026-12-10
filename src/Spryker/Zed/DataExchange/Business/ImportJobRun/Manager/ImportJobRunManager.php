<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJobRun\Manager;

use DateTime;
use Generated\Shared\Transfer\ImportJobConditionsTransfer;
use Generated\Shared\Transfer\ImportJobCriteriaTransfer;
use Generated\Shared\Transfer\ImportJobRunErrorTransfer;
use Generated\Shared\Transfer\ImportJobRunTransfer;
use Generated\Shared\Transfer\ImportJobTransfer;
use Spryker\Shared\Log\LoggerTrait;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Claimer\ImportJobRunClaimerInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Importer\ImportJobRunImporterInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Writer\ExhaustedImportJobRunWriterInterface;
use Spryker\Zed\DataExchange\DataExchangeConfig;
use Spryker\Zed\DataExchange\Persistence\DataExchangeEntityManagerInterface;
use Spryker\Zed\DataExchange\Persistence\DataExchangeRepositoryInterface;
use Spryker\Zed\EventBehavior\EventBehaviorConfig;
use Throwable;

class ImportJobRunManager implements ImportJobRunManagerInterface
{
    use LoggerTrait;

    protected const string DATETIME_FORMAT = 'Y-m-d H:i:s';

    protected const string ERROR_MESSAGE_IMPORT_JOB_NOT_FOUND = 'No import job found for ID %d.';

    protected const string ERROR_MESSAGE_UNHANDLED_IMPORT_EXCEPTION = 'Unhandled exception during import: %s';

    /**
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportPreProcessorPluginInterface> $preProcessorPlugins
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportPostProcessorPluginInterface> $postProcessorPlugins
     */
    public function __construct(
        protected ImportJobRunClaimerInterface $importJobRunClaimer,
        protected ExhaustedImportJobRunWriterInterface $exhaustedImportJobRunWriter,
        protected DataExchangeEntityManagerInterface $entityManager,
        protected DataExchangeRepositoryInterface $repository,
        protected ImportJobRunImporterInterface $importer,
        protected DataExchangeConfig $config,
        protected array $preProcessorPlugins,
        protected array $postProcessorPlugins,
    ) {
    }

    public function processNextPendingRun(): bool
    {
        $this->exhaustedImportJobRunWriter->failExhaustedImportJobRuns();

        $importJobRun = $this->importJobRunClaimer->claimNextImportJobRun();

        if ($importJobRun === null) {
            return false;
        }

        if ($this->importClaimedRun($importJobRun)) {
            $this->executePostProcessors($importJobRun);
        }

        return true;
    }

    protected function importClaimedRun(ImportJobRunTransfer $importJobRun): bool
    {
        try {
            $importJobTransfer = $this->findImportJob($importJobRun);

            if ($importJobTransfer === null) {
                $this->markAsFailed($importJobRun, sprintf(static::ERROR_MESSAGE_IMPORT_JOB_NOT_FOUND, $importJobRun->getFkImportJobOrFail()));

                return false;
            }

            $this->executePreProcessors($importJobRun);

            return $this->importer->importJobRun($importJobRun, $importJobTransfer);
        } catch (Throwable $exception) {
            EventBehaviorConfig::enableEvent();
            $this->getLogger()->error(
                sprintf('Import job run #%d failed: %s', $importJobRun->getIdImportJobRun(), $exception->getMessage()),
                ['exception' => $exception],
            );
            $this->markAsFailed($importJobRun, sprintf(static::ERROR_MESSAGE_UNHANDLED_IMPORT_EXCEPTION, $exception->getMessage()));

            return false;
        }
    }

    protected function findImportJob(ImportJobRunTransfer $importJobRun): ?ImportJobTransfer
    {
        $importJobCriteriaTransfer = (new ImportJobCriteriaTransfer())->setImportJobConditions(
            (new ImportJobConditionsTransfer())->addIdImportJob($importJobRun->getFkImportJobOrFail()),
        );

        return $this->repository->getImportJobCollection($importJobCriteriaTransfer)->getImportJobs()->getIterator()->current();
    }

    protected function markAsFailed(ImportJobRunTransfer $importJobRun, string $errorMessage): void
    {
        $finishedAt = (new DateTime())->format(static::DATETIME_FORMAT);

        $importJobRun
            ->setStatus($this->config->getImportStatusFailed())
            ->setImportFinishedAt($finishedAt)
            ->setUpdatedAt($finishedAt);

        if (!$this->entityManager->updateClaimedImportJobRun($importJobRun)) {
            return;
        }

        $this->entityManager->createImportJobRunError(
            (new ImportJobRunErrorTransfer())
                ->setFkImportJobRun($importJobRun->getIdImportJobRunOrFail())
                ->setErrorMessage($errorMessage),
        );
    }

    protected function executePreProcessors(ImportJobRunTransfer $importJobRun): void
    {
        foreach ($this->preProcessorPlugins as $plugin) {
            $plugin->preProcess($importJobRun);
        }
    }

    protected function executePostProcessors(ImportJobRunTransfer $importJobRun): void
    {
        try {
            foreach ($this->postProcessorPlugins as $plugin) {
                $plugin->postProcess($importJobRun);
            }
        } catch (Throwable $exception) {
            $this->getLogger()->error(
                sprintf('Post-processing of import job run #%d failed: %s', $importJobRun->getIdImportJobRun(), $exception->getMessage()),
                ['exception' => $exception],
            );
            $this->entityManager->createImportJobRunError(
                (new ImportJobRunErrorTransfer())
                    ->setFkImportJobRun($importJobRun->getIdImportJobRunOrFail())
                    ->setErrorMessage(sprintf('Unhandled exception during post-processing: %s', $exception->getMessage())),
            );
        }
    }
}
