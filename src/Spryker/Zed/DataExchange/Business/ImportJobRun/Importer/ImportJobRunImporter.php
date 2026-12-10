<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJobRun\Importer;

use Generated\Shared\Transfer\FileSystemStreamTransfer;
use Generated\Shared\Transfer\ImportCsvHeaderMapTransfer;
use Generated\Shared\Transfer\ImportJobRunImportResultTransfer;
use Generated\Shared\Transfer\ImportJobRunTransfer;
use Generated\Shared\Transfer\ImportJobTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Propel\Runtime\Propel;
use Spryker\Service\FileSystem\FileSystemServiceInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Collector\ImportJobRunErrorCollectorInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Importer\Exception\SchemaPluginNotFoundException;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Mapper\CsvHeaderMapperInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Reader\CsvHeaderReaderInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Validator\CsvHeaderValidatorInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Writer\ImportJobRunProgressWriterInterface;
use Spryker\Zed\DataExchange\Business\SchemaPlugin\SchemaPluginResolverInterface;
use Spryker\Zed\DataExchange\DataExchangeConfig;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface;
use Spryker\Zed\EventBehavior\EventBehaviorConfig;
use Throwable;

class ImportJobRunImporter implements ImportJobRunImporterInterface
{
    protected const int HEADER_ROW_COUNT = 1;

    protected const string ERROR_MESSAGE_COLUMN_COUNT_MISMATCH = 'Column count mismatch: expected %d columns, got %d.';

    public function __construct(
        protected FileSystemServiceInterface $fileSystemService,
        protected DataExchangeConfig $config,
        protected CsvHeaderMapperInterface $csvHeaderMapper,
        protected CsvHeaderReaderInterface $csvHeaderReader,
        protected CsvHeaderValidatorInterface $csvHeaderValidator,
        protected SchemaPluginResolverInterface $schemaPluginResolver,
        protected ImportJobRunBatchImporterInterface $importJobRunBatchImporter,
        protected ImportJobRunErrorCollectorInterface $importJobRunErrorCollector,
        protected ImportJobRunProgressWriterInterface $importJobRunProgressWriter,
    ) {
    }

    public function importJobRun(ImportJobRunTransfer $importJobRun, ImportJobTransfer $importJobTransfer): bool
    {
        $schemaPlugin = $this->resolveSchemaPlugin($importJobTransfer);
        $stream = $this->openCsvStream($importJobRun);

        $isInstancePoolingEnabled = Propel::disableInstancePooling();

        try {
            $importResult = $this->process($stream, $importJobRun, $importJobTransfer, $schemaPlugin);
        } catch (Throwable $exception) {
            $this->importJobRunBatchImporter->resetStepsCaches($schemaPlugin->getImportSteps());

            throw $exception;
        } finally {
            fclose($stream);
            EventBehaviorConfig::enableEvent();

            if ($isInstancePoolingEnabled) {
                Propel::enableInstancePooling();
            }
        }

        if ($importResult->getIsLeaseLostOrFail()) {
            return false;
        }

        return $this->importJobRunProgressWriter->writeFinalStatus($importJobRun, $importResult);
    }

    /**
     * @return resource
     */
    protected function openCsvStream(ImportJobRunTransfer $importJobRun)
    {
        $fileInfo = $importJobRun->getFileInfoOrFail();

        $fileStreamTransfer = (new FileSystemStreamTransfer())
            ->setFileSystemName($fileInfo->getFileSystemNameOrFail())
            ->setPath($fileInfo->getStoredPathOrFail());

        return $this->fileSystemService->readStream($fileStreamTransfer);
    }

    protected function resolveSchemaPlugin(ImportJobTransfer $importJobTransfer): ImportSchemaPluginInterface
    {
        $schemaPlugin = $this->schemaPluginResolver->findImportSchemaPlugin($importJobTransfer->getTypeOrFail());

        if ($schemaPlugin === null) {
            throw new SchemaPluginNotFoundException(sprintf('No schema plugin found for job type "%s".', $importJobTransfer->getType()));
        }

        return $schemaPlugin;
    }

    /**
     * @param resource $stream
     */
    protected function process(
        $stream,
        ImportJobRunTransfer $importJobRun,
        ImportJobTransfer $importJobTransfer,
        ImportSchemaPluginInterface $schemaPlugin
    ): ImportJobRunImportResultTransfer {
        $importResult = $this->createImportResult();

        EventBehaviorConfig::disableEvent();

        $importCsvHeaderTransfer = $this->csvHeaderReader->readHeader($stream);
        $headers = $importCsvHeaderTransfer->getHeader();
        $importCsvHeaderMapTransfer = $this->csvHeaderMapper->mapColumns($schemaPlugin, $headers);
        $headerErrorMessages = $headers === [] ? [] : $this->csvHeaderValidator->validateHeaders($headers, $importCsvHeaderMapTransfer, $schemaPlugin);

        if ($headerErrorMessages !== []) {
            return $this->importJobRunErrorCollector->collectFileRejectedErrors($headerErrorMessages, $importJobRun->getIdImportJobRunOrFail(), $importResult);
        }

        $importStepRequestTransfer = (new ImportStepRequestTransfer())
            ->setImportType($schemaPlugin->getType())
            ->setImportJobConfiguration($importJobTransfer->getConfiguration())
            ->setPropertyNamesInFile($importCsvHeaderMapTransfer->getPropertyNamesInFile());
        $headerRowNumber = $importCsvHeaderTransfer->getNumberOfBlankLinesBeforeHeaderOrFail() + static::HEADER_ROW_COUNT;

        $this->importRows($stream, $importJobRun, $schemaPlugin->getImportSteps(), $importStepRequestTransfer, $importCsvHeaderMapTransfer, $headers, $headerRowNumber, $importResult);

        return $importResult->setNumberOfProcessedBytes($this->getProcessedBytes($stream));
    }

    /**
     * @param resource $stream
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface> $steps
     * @param array<string> $headers
     */
    protected function importRows(
        $stream,
        ImportJobRunTransfer $importJobRun,
        array $steps,
        ImportStepRequestTransfer $importStepRequestTransfer,
        ImportCsvHeaderMapTransfer $importCsvHeaderMapTransfer,
        array $headers,
        int $rowNumber,
        ImportJobRunImportResultTransfer $importResult
    ): void {
        $batch = [];
        $batchSize = $this->config->getImportCsvBatchSize();

        while (!feof($stream)) {
            $rawRow = fgetcsv($stream);

            if ($rawRow === false) {
                continue;
            }

            $rowNumber++;

            if ($this->isBlankLine($rawRow)) {
                continue;
            }

            if (count($headers) !== count($rawRow)) {
                $this->collectColumnCountMismatch($importJobRun->getIdImportJobRunOrFail(), $rowNumber, count($headers), count($rawRow), $importResult);

                continue;
            }

            $batch[$rowNumber] = $this->mapRow($rawRow, $headers, $importCsvHeaderMapTransfer);

            if (count($batch) < $batchSize) {
                continue;
            }

            if (!$this->importBatch($stream, $importJobRun, $importStepRequestTransfer->setRows($batch), $steps, $importResult)) {
                $importResult->setIsLeaseLost(true);

                return;
            }

            $batch = [];
        }

        if ($batch !== []) {
            $importResult->setIsLeaseLost(!$this->importBatch($stream, $importJobRun, $importStepRequestTransfer->setRows($batch), $steps, $importResult));
        }
    }

    /**
     * @param resource $stream
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface> $steps
     */
    protected function importBatch(
        $stream,
        ImportJobRunTransfer $importJobRun,
        ImportStepRequestTransfer $importStepRequestTransfer,
        array $steps,
        ImportJobRunImportResultTransfer $importResult
    ): bool {
        $this->importJobRunBatchImporter->importBatch($importStepRequestTransfer, $importJobRun->getIdImportJobRunOrFail(), $steps, $importResult);
        $importResult->setNumberOfProcessedBytes($this->getProcessedBytes($stream));

        return $this->importJobRunProgressWriter->writeProgress($importJobRun, $importResult);
    }

    protected function collectColumnCountMismatch(
        int $idImportJobRun,
        int $rowNumber,
        int $expectedNumberOfColumns,
        int $numberOfColumns,
        ImportJobRunImportResultTransfer $importResult
    ): void {
        $importResult
            ->setNumberOfFailedLines($importResult->getNumberOfFailedLinesOrFail() + 1)
            ->setNumberOfProcessedLines($importResult->getNumberOfProcessedLinesOrFail() + 1);
        $this->importJobRunErrorCollector->collectRowError(
            $idImportJobRun,
            $rowNumber,
            sprintf(static::ERROR_MESSAGE_COLUMN_COUNT_MISMATCH, $expectedNumberOfColumns, $numberOfColumns),
            $importResult,
        );
    }

    /**
     * @param array<int, string|null> $rawRow
     * @param array<string> $headers
     *
     * @return array<string, string>
     */
    protected function mapRow(array $rawRow, array $headers, ImportCsvHeaderMapTransfer $importCsvHeaderMapTransfer): array
    {
        $normalizedRow = array_map(static fn (?string $value): string => (string)$value, $rawRow);

        return $this->csvHeaderMapper->mapRow(array_combine($headers, $normalizedRow), $importCsvHeaderMapTransfer);
    }

    /**
     * @param array<int, string|null> $rawRow
     */
    protected function isBlankLine(array $rawRow): bool
    {
        return $rawRow === [null];
    }

    protected function createImportResult(): ImportJobRunImportResultTransfer
    {
        return (new ImportJobRunImportResultTransfer())
            ->setIsLeaseLost(false)
            ->setIsFileRejected(false)
            ->setNumberOfProcessedLines(0)
            ->setNumberOfSuccessfullyProcessedLines(0)
            ->setNumberOfFailedLines(0)
            ->setNumberOfRecordedErrorRows(0)
            ->setNumberOfOmittedErrorRows(0);
    }

    /**
     * @param resource $stream
     */
    protected function getProcessedBytes($stream): ?int
    {
        $position = ftell($stream);

        return $position === false ? null : $position;
    }
}
