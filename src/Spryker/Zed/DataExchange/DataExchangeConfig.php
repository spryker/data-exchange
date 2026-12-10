<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange;

use Generated\Shared\Transfer\DataImporterDataSourceConfigurationTransfer;
use Spryker\Zed\DataExchange\Exception\InvalidImportJobRunErrorRowLimitException;
use Spryker\Zed\Kernel\AbstractBundleConfig;

class DataExchangeConfig extends AbstractBundleConfig
{
    public const string IMPORT_TYPE_IMPORT_JOB = 'import-job';

    protected const string MODULE_NAME = 'DataExchange';

    protected const string IMPORT_FILE_NAME_IMPORT_JOB = 'import_job.csv';

    /**
     * Specification:
     * - Defines the status value of an import job run whose file is still being stored.
     * - Import job runs in this status are never claimed by the import consumer.
     */
    protected const string IMPORT_STATUS_RECEIVING = 'receiving';

    /**
     * Specification:
     * - Defines the status value assigned to an import job run once its file is stored.
     * - Import job runs in this status are queued for processing by the import consumer.
     */
    protected const string IMPORT_STATUS_PENDING = 'pending';

    /**
     * Specification:
     * - Defines the status value for an import job run that is currently being processed.
     * - Prevents the same job run from being picked up by another consumer.
     */
    protected const string IMPORT_STATUS_PROCESSING = 'processing';

    /**
     * Specification:
     * - Defines the status value for a successfully completed import job run.
     * - Used in the Back Office table to display success counts.
     */
    protected const string IMPORT_STATUS_DONE = 'done';

    /**
     * Specification:
     * - Defines the status value for a failed import job run.
     * - Assigned when all rows fail or an unrecoverable error occurs during import.
     */
    protected const string IMPORT_STATUS_FAILED = 'failed';

    /**
     * Specification:
     * - Defines the status value for a completed import job run where some rows succeeded and some failed.
     */
    protected const string IMPORT_STATUS_IMPORTED_WITH_ERRORS = 'imported_with_errors';

    /**
     * Specification:
     * - Defines the flysystem storage name used for storing uploaded import files.
     * - Must match a configured flysystem storage in the project infrastructure.
     */
    protected const string IMPORT_FILE_SYSTEM_NAME = 'data-exchange-imports';

    /**
     * Specification:
     * - Defines the flysystem storage name used for storing generated export files.
     * - Must match a configured flysystem storage in the project infrastructure.
     */
    protected const string EXPORT_FILE_SYSTEM_NAME = 'data-exchange-exports';

    /**
     * Specification:
     * - Defines the number of rows processed in a single batch during import.
     * - Higher values increase memory usage but reduce the number of database transactions.
     * - Lower values reduce memory footprint but increase overall import duration.
     */
    protected const int IMPORT_CSV_BATCH_SIZE = 1000;

    /**
     * Specification:
     * - Defines how many import job runs one `import:job:run` invocation processes before the process exits.
     * - Bounds the work per process: memory a run leaves behind is released when the process ends, and the next
     *   invocation continues with the queue.
     */
    protected const int IMPORT_JOB_RUNS_PER_INVOCATION = 1;

    /**
     * Specification:
     * - Defines the number of records fetched per batch during export.
     * - Higher values increase memory usage but reduce the number of database queries.
     * - Lower values reduce memory footprint but increase overall export duration.
     */
    protected const int EXPORT_CSV_BATCH_SIZE = 1000;

    /**
     * Specification:
     * - Defines the maximum allowed file size in megabytes for uploaded import files.
     * - Used to configure the file upload form validation constraint.
     * - Increasing this value may require adjusting PHP and web server upload limits.
     */
    protected const int IMPORT_MAX_FILE_SIZE_MB = 50;

    /**
     * Specification:
     * - Defines the maximum number of import errors displayed inline on the job run detail page.
     * - When the error count exceeds this threshold, errors are shown as a downloadable summary instead.
     * - Increasing this value may impact page rendering performance for large error sets.
     */
    protected const int IMPORT_ERROR_DISPLAY_THRESHOLD = 10;

    protected const int IMPORT_ERROR_EXPORT_BATCH_SIZE = 1000;

    /**
     * Specification:
     * - Defines the default MIME content type used when storing import files without an explicit type.
     */
    protected const string IMPORT_DEFAULT_CONTENT_TYPE = 'text/csv';

    protected const int IMPORT_FILE_DOWNLOAD_CHUNK_SIZE = 1024 * 1024;

    /**
     * Specification:
     * - Defines how long, in minutes, a worker holds an import job run after claiming it.
     * - Once the lease expires, another worker may reclaim the run.
     */
    protected const int IMPORT_JOB_RUN_LEASE_DURATION_IN_MINUTES = 5;

    /**
     * Specification:
     * - Defines how many times an import job run may be claimed before it is no longer picked up.
     */
    protected const int IMPORT_JOB_RUN_MAX_ATTEMPTS = 3;

    /**
     * Specification:
     * - Defines the maximum number of row errors one import job run stores in `spy_import_job_run_error`.
     * - Row errors past this limit are counted in `numberOfFailedLines` and `numberOfOmittedErrorRows` but not stored.
     * - Fallback for the Back Office setting `data_exchange:import:job_runs:error_row_limit`, used until `configuration:sync` loaded the schema.
     * - Must be 1 or greater, `getImportJobRunErrorRowLimit()` throws an exception otherwise.
     */
    protected const int IMPORT_JOB_RUN_ERROR_ROW_LIMIT = 1000;

    protected const string CONFIGURATION_KEY_DATA_EXCHANGE_IMPORT_JOB_RUNS_ERROR_ROW_LIMIT = 'data_exchange:import:job_runs:error_row_limit';

    /**
     * Specification:
     * - Defines how many import job runs that used up their attempts are marked failed per invocation.
     */
    protected const int IMPORT_JOB_RUN_EXHAUSTED_BATCH_SIZE = 100;

    /**
     * Specification:
     * - Defines the time zone in which import job run lease timestamps are written and compared.
     */
    protected const string IMPORT_JOB_RUN_LEASE_TIME_ZONE = 'UTC';

    /**
     * Specification:
     * - Defines how many days a finished or never completed import job run is kept before `import:job:prune` deletes it.
     */
    protected const int IMPORT_JOB_RUN_RETENTION_IN_DAYS = 90;

    protected const string CONFIGURATION_KEY_DATA_EXCHANGE_IMPORT_JOB_RUNS_RETENTION_IN_DAYS = 'data_exchange:import:job_runs:retention_in_days';

    /**
     * Specification:
     * - Defines how many import job runs `import:job:prune` reads per batch.
     */
    protected const int IMPORT_JOB_RUN_PRUNE_BATCH_SIZE = 100;

    /**
     * Specification:
     * - Returns the status value representing an import job run whose file is still being stored.
     * - Used to reserve the run before its file is written; such a run is never claimed.
     *
     * @api
     */
    public function getImportStatusReceiving(): string
    {
        return static::IMPORT_STATUS_RECEIVING;
    }

    /**
     * Specification:
     * - Returns the status value representing a pending import job run.
     * - Used by the repository to find the next job run to process.
     *
     * @api
     */
    public function getImportStatusPending(): string
    {
        return static::IMPORT_STATUS_PENDING;
    }

    /**
     * Specification:
     * - Returns the status value representing an in-progress import job run.
     * - Used to mark a job run as actively being processed.
     *
     * @api
     */
    public function getImportStatusProcessing(): string
    {
        return static::IMPORT_STATUS_PROCESSING;
    }

    /**
     * Specification:
     * - Returns the status value representing a successfully completed import job run.
     * - Used to mark a job run after all rows have been processed without critical failure.
     *
     * @api
     */
    public function getImportStatusDone(): string
    {
        return static::IMPORT_STATUS_DONE;
    }

    /**
     * Specification:
     * - Returns the status value representing a failed import job run.
     * - Used to mark a job run when all rows fail or an unrecoverable error occurs.
     *
     * @api
     */
    public function getImportStatusFailed(): string
    {
        return static::IMPORT_STATUS_FAILED;
    }

    /**
     * Specification:
     * - Returns the status value representing a completed import job run where some rows succeeded and some failed.
     *
     * @api
     */
    public function getImportStatusImportedWithErrors(): string
    {
        return static::IMPORT_STATUS_IMPORTED_WITH_ERRORS;
    }

    /**
     * Specification:
     * - Returns the status values of an import job run that has finished: done, imported with errors and failed.
     * - A run in one of these statuses is never processed again.
     *
     * @api
     *
     * @return list<string>
     */
    public function getFinishedImportStatuses(): array
    {
        return [
            static::IMPORT_STATUS_DONE,
            static::IMPORT_STATUS_IMPORTED_WITH_ERRORS,
            static::IMPORT_STATUS_FAILED,
        ];
    }

    /**
     * Specification:
     * - Returns the flysystem storage name for import file operations.
     * - Used to read and store uploaded import files.
     *
     * @api
     */
    public function getImportFileSystemName(): string
    {
        return static::IMPORT_FILE_SYSTEM_NAME;
    }

    /**
     * Specification:
     * - Returns the flysystem storage name for export file operations.
     * - Used to write generated export files.
     *
     * @api
     */
    public function getExportFileSystemName(): string
    {
        return static::EXPORT_FILE_SYSTEM_NAME;
    }

    /**
     * Specification:
     * - Returns the number of rows processed per batch during import.
     * - Adjusting this value affects memory consumption and import throughput.
     *
     * @api
     */
    public function getImportCsvBatchSize(): int
    {
        return static::IMPORT_CSV_BATCH_SIZE;
    }

    /**
     * Specification:
     * - Returns how many import jobs run one `import:job:run` invocation processes before the process exits.
     * - The invocation stops earlier when no pending job is left.
     * - Must be 1 or greater; `import:job:run` throws an exception otherwise.
     *
     * @api
     */
    public function getImportJobRunsPerInvocation(): int
    {
        return static::IMPORT_JOB_RUNS_PER_INVOCATION;
    }

    /**
     * Specification:
     * - Returns the number of records fetched per batch during export.
     * - Adjusting this value affects memory consumption and export throughput.
     *
     * @api
     */
    public function getExportCsvBatchSize(): int
    {
        return static::EXPORT_CSV_BATCH_SIZE;
    }

    /**
     * Specification:
     * - Returns the maximum import file size as a PHP ini-compatible string (e.g. "50M").
     * - Used as the max size constraint in the import file upload form.
     *
     * @api
     */
    public function getImportMaxFileSizeString(): string
    {
        return sprintf('%dM', static::IMPORT_MAX_FILE_SIZE_MB);
    }

    /**
     * Specification:
     * - Returns allowed MIME types mapped to their file extensions for import file validation.
     * - Used by the upload form to restrict accepted file types.
     *
     * @api
     *
     * @return array<string, list<string>>
     */
    public function getAllowedMimeTypesWithExtensions(): array
    {
        return [
            'text/csv' => ['csv'],
            'text/plain' => ['csv'],
        ];
    }

    /**
     * Specification:
     * - Returns the maximum number of import errors displayed inline on the job run detail page.
     * - When exceeded, errors are shown as a downloadable summary to avoid page performance degradation.
     *
     * @api
     */
    public function getImportErrorDisplayThreshold(): int
    {
        return static::IMPORT_ERROR_DISPLAY_THRESHOLD;
    }

    /**
     * Specification:
     * - Returns the number of import errors read per query when the errors CSV of a job run is downloaded.
     * - The CSV contains all errors of the run; a lower value lowers the memory per query, a higher value lowers the number of queries.
     *
     * @api
     */
    public function getImportErrorExportBatchSize(): int
    {
        return static::IMPORT_ERROR_EXPORT_BATCH_SIZE;
    }

    /**
     * Specification:
     * - Returns the default MIME content type used when storing import files without an explicit type.
     *
     * @api
     */
    public function getImportDefaultContentType(): string
    {
        return static::IMPORT_DEFAULT_CONTENT_TYPE;
    }

    /**
     * Specification:
     * - Returns the number of bytes read from storage and sent to the browser in one step when the original file of an import job run or an export file is downloaded.
     * - The memory a download needs stays at about this size, whatever the size of the file.
     * - A value below 1 is treated as 1.
     *
     * @api
     */
    public function getImportFileDownloadChunkSize(): int
    {
        return static::IMPORT_FILE_DOWNLOAD_CHUNK_SIZE;
    }

    /**
     * Specification:
     * - Returns how long, in minutes, a worker holds an import job run after claiming it.
     * - A processing run whose lease has expired is considered abandoned and can be reclaimed.
     * - The lease is renewed after every batch, so it must exceed the longest expected time between two renewals: the pre-processors plus the first batch, or any later batch.
     * - Otherwise a live run is reclaimed by another worker; lower the batch size from `getImportCsvBatchSize()` when one batch can take longer than the lease.
     * - A value below 1 is treated as 1.
     *
     * @api
     */
    public function getImportJobRunLeaseDurationInMinutes(): int
    {
        return static::IMPORT_JOB_RUN_LEASE_DURATION_IN_MINUTES;
    }

    /**
     * Specification:
     * - Returns how many times an import job run may be claimed.
     * - A run that reached this number of attempts is no longer claimed.
     * - A value below 1 is treated as 1.
     *
     * @api
     */
    public function getImportJobRunMaxAttempts(): int
    {
        return static::IMPORT_JOB_RUN_MAX_ATTEMPTS;
    }

    /**
     * Specification:
     * - Returns the maximum number of row errors one import job run stores, whatever the size of its file.
     * - Row errors past this limit are counted but not stored, so the failed line count stays exact while the error table holds the first ones.
     * - Errors without a row number (an unhandled exception, a failed post-processor) are always stored.
     * - Configurable in the Back Office under Configuration > Data Exchange > Import (`data_exchange:import:job_runs:error_row_limit`, default 1000); the constant applies until `configuration:sync` loaded the schema.
     * - Must be 1 or greater, an exception is thrown otherwise.
     *
     * @api
     *
     * @throws \Spryker\Zed\DataExchange\Exception\InvalidImportJobRunErrorRowLimitException
     */
    public function getImportJobRunErrorRowLimit(): int
    {
        $errorRowLimit = (int)$this->getModuleConfig(
            static::CONFIGURATION_KEY_DATA_EXCHANGE_IMPORT_JOB_RUNS_ERROR_ROW_LIMIT,
            static::IMPORT_JOB_RUN_ERROR_ROW_LIMIT,
        );

        if ($errorRowLimit < 1) {
            throw new InvalidImportJobRunErrorRowLimitException(sprintf(
                'The import job run error row limit must be 1 or greater, %d given.',
                $errorRowLimit,
            ));
        }

        return $errorRowLimit;
    }

    /**
     * Specification:
     * - Returns how many abandoned import job runs that used up their attempts are marked failed per invocation.
     * - The remaining runs are marked failed by the next invocations.
     * - A value below 1 is treated as 1.
     *
     * @api
     */
    public function getImportJobRunExhaustedBatchSize(): int
    {
        return static::IMPORT_JOB_RUN_EXHAUSTED_BATCH_SIZE;
    }

    /**
     * Specification:
     * - Returns the time zone in which import job run lease timestamps are written and compared.
     * - Every worker uses it regardless of the PHP default time zone, so their lease times stay comparable.
     *
     * @api
     */
    public function getImportJobRunLeaseTimeZone(): string
    {
        return static::IMPORT_JOB_RUN_LEASE_TIME_ZONE;
    }

    /**
     * Specification:
     * - Returns the data importer configuration of the import jobs.
     * - The source is the module's `import_job.csv`; the `source` of a data import YAML entry replaces it.
     *
     * @api
     */
    public function getImportJobDataImporterConfiguration(): DataImporterDataSourceConfigurationTransfer
    {
        return (new DataImporterDataSourceConfigurationTransfer())
            ->setImportType(static::IMPORT_TYPE_IMPORT_JOB)
            ->setFileName(static::IMPORT_FILE_NAME_IMPORT_JOB)
            ->setModuleName(static::MODULE_NAME);
    }

    /**
     * Specification:
     * - Returns how many days a done, imported with errors, failed or receiving import job run is kept after its last update.
     * - `import:job:prune` deletes older runs together with their stored file and their errors.
     * - Pending and processing runs are never deleted, whatever this value is.
     * - Must be at least 1; `import:job:prune` throws an exception and deletes nothing otherwise.
     * - Configurable in the Back Office; falls back to 90 days when no value is set.
     *
     * @api
     */
    public function getImportJobRunRetentionInDays(): int
    {
        return (int)$this->getModuleConfig(
            static::CONFIGURATION_KEY_DATA_EXCHANGE_IMPORT_JOB_RUNS_RETENTION_IN_DAYS,
            static::IMPORT_JOB_RUN_RETENTION_IN_DAYS,
        );
    }

    /**
     * Specification:
     * - Returns how many import job runs `import:job:prune` reads per batch; it reads batches until none is left.
     * - Must be at least 1; `import:job:prune` throws an exception and deletes nothing otherwise.
     *
     * @api
     */
    public function getImportJobRunPruneBatchSize(): int
    {
        return static::IMPORT_JOB_RUN_PRUNE_BATCH_SIZE;
    }
}
