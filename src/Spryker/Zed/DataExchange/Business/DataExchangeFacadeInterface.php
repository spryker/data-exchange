<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business;

use Generated\Shared\Transfer\ImportJobCollectionRequestTransfer;
use Generated\Shared\Transfer\ImportJobCollectionResponseTransfer;
use Generated\Shared\Transfer\ImportJobCollectionTransfer;
use Generated\Shared\Transfer\ImportJobCriteriaTransfer;
use Generated\Shared\Transfer\ImportJobExportResultTransfer;
use Generated\Shared\Transfer\ImportJobRunCollectionRequestTransfer;
use Generated\Shared\Transfer\ImportJobRunCollectionResponseTransfer;
use Generated\Shared\Transfer\ImportJobRunCollectionTransfer;
use Generated\Shared\Transfer\ImportJobRunCriteriaTransfer;
use Generated\Shared\Transfer\ImportJobRunDeleteResponseTransfer;
use Generated\Shared\Transfer\ImportJobRunErrorCollectionResponseTransfer;
use Generated\Shared\Transfer\ImportJobRunErrorCriteriaTransfer;
use Generated\Shared\Transfer\ImportStepConfigurationCollectionTransfer;
use Generated\Shared\Transfer\ImportStepConfigurationCriteriaTransfer;

interface DataExchangeFacadeInterface
{
    /**
     * Specification:
     * - Retrieves a collection of import jobs filtered by the provided criteria.
     * - Returns `ImportJobCollectionTransfer` with matching import jobs and pagination.
     *
     * @api
     */
    public function getImportJobCollection(ImportJobCriteriaTransfer $criteriaTransfer): ImportJobCollectionTransfer;

    /**
     * Specification:
     * - Creates import job records from the provided collection request.
     * - Generates a reference from the job name if not provided.
     * - Reports an error with entity identifier `reference` and skips the job when the reference already exists
     *   or is used by an earlier job of the same request.
     * - Populates the job definition from the matching schema plugin `\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface` if not provided.
     * - Reports an error and skips the job when no schema plugin is registered for its type.
     * - Removes configuration values that are `null` or `''`: such a value means the configuration is not set.
     * - Keeps an empty list `[]`: it means that no option of a `ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_MULTISELECT`
     *   configuration is selected. A required configuration rejects it as missing.
     * - Validates `ImportJobTransfer.configuration` (`{stepKey: {configurationKey: value}}`) against the configurations of the type's
     *   `\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ConfigurableDataExchangeStepInterface` import steps.
     * - Reports an error and skips the job when a step key or configuration key is unknown, a step value is not an object,
     *   a required configuration is missing or empty, or a value is not allowed.
     * - Accepts a missing or empty required configuration when `ImportJobCollectionRequestTransfer.isMissingRequiredConfigurationAllowed` is true.
     * - Accepts any string value for a `ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_AUTOCOMPLETE` configuration.
     * - Accepts a value of a `ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_MULTISELECT` configuration only when it is
     *   a list of strings, each of them is one of the configuration options, and none of them is repeated.
     * - Accepts a value of any other configuration type only when it is one of the configuration options.
     * - Never fills in defaults.
     * - Stores an empty configuration as `NULL`.
     * - Persists each import job to the database.
     * - Returns `ImportJobCollectionResponseTransfer` with created jobs or errors.
     *
     * @api
     */
    public function createImportJobCollection(ImportJobCollectionRequestTransfer $collectionRequestTransfer): ImportJobCollectionResponseTransfer;

    /**
     * Specification:
     * - Creates import job run records from the provided collection request.
     * - Persists each import job run with receiving status, whatever status the request carries, and initializes its counters.
     * - Then stores the uploaded file on the import file system under `{jobType}/{fileName}` when `ImportJobRunFileInfo.uploadedFilePath` is set.
     * - Then sets pending status and stores the file info, only while the run is still receiving.
     * - Marks the run failed with one error saying that the file could not be stored, and reports the same error; the cause is logged, not stored; a failed run is never claimed.
     * - Logs an error and still reports the error when the run cannot be marked failed; the run then stays receiving.
     * - Returns `ImportJobRunCollectionResponseTransfer` with created runs or errors.
     *
     * @api
     */
    public function createImportJobRunCollection(ImportJobRunCollectionRequestTransfer $collectionRequestTransfer): ImportJobRunCollectionResponseTransfer;

    /**
     * Specification:
     * - Retrieves a collection of import job runs filtered by the provided criteria.
     * - Filters by `ImportJobRunConditionsTransfer.updatedBefore` when set: returns only runs last updated before it.
     * - Filters by `ImportJobRunConditionsTransfer.idImportJobRunGreaterThan` when set: returns only runs with a higher id.
     * - Orders runs by `ImportJobRunCriteriaTransfer.sortCollection`, or by creation date descending when it is empty.
     * - Applies `ImportJobRunCriteriaTransfer.pagination` limit when set.
     * - Expands each run with `ImportJobRunTransfer.progressPercentage`: processed bytes divided by the file size, between 0 and 100.
     * - Sets `ImportJobRunTransfer.progressPercentage` to `null` when the processed bytes or the file size are unknown.
     * - Returns `ImportJobRunCollectionTransfer` with matching runs and pagination.
     *
     * @api
     */
    public function getImportJobRunCollection(ImportJobRunCriteriaTransfer $criteriaTransfer): ImportJobRunCollectionTransfer;

    /**
     * Specification:
     * - Retrieves a collection of import job run errors filtered by the provided criteria.
     * - Requires `ImportJobRunErrorCriteriaTransfer.pagination.limit`; applies it and `pagination.offset` when set.
     * - Orders errors by CSV row number ascending, then by id.
     * - Sums `ImportJobRun.numberOfOmittedErrorRows` of the selected runs into `ImportJobRunErrorCollectionResponse.numberOfOmittedErrorRows`.
     * - Returns `ImportJobRunErrorCollectionResponseTransfer` with the errors of the requested page, the omitted error row count and pagination with `nbResults` set to the number of all matching errors.
     *
     * @api
     */
    public function getImportJobRunErrorCollection(ImportJobRunErrorCriteriaTransfer $criteriaTransfer): ImportJobRunErrorCollectionResponseTransfer;

    /**
     * Specification:
     * - Resolves the import job by the provided criteria.
     * - Resolves the schema plugin `\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface` registered for the job type.
     * - Expands pattern-based schema definitions into concrete column names using the placeholder values of the schema plugin's placeholder provider.
     * - When `ImportJobCriteriaTransfer.isWithData` is true, runs the export steps of the schema plugin and writes the rows to a file on the export file system.
     * - When `ImportJobCriteriaTransfer.isWithData` is false or not set, returns the columns only (template mode).
     * - Returns an unsuccessful result with an error message when no import job matches the provided criteria.
     * - Returns an unsuccessful result with an error message when no schema plugin is registered for the job type.
     *
     * @api
     */
    public function exportData(ImportJobCriteriaTransfer $criteriaTransfer): ImportJobExportResultTransfer;

    /**
     * Specification:
     * - Marks up to `DataExchangeConfig::getImportJobRunExhaustedBatchSize()` processing runs that were abandoned by their worker after `DataExchangeConfig::getImportJobRunMaxAttempts()` attempts as failed, oldest first, with one error explaining that the attempts were exhausted; such a run is never claimed again and executes no post-processors.
     * - Logs an error and continues with the next run when one of these runs cannot be marked failed; the remaining runs are marked failed by the next calls.
     * - Marking these runs failed does not count towards the return value.
     * - Finds the oldest claimable import job run: a pending run, or a processing run whose lease is not set or has expired (abandoned by its worker).
     * - Skips runs that were already claimed `DataExchangeConfig::getImportJobRunMaxAttempts()` times.
     * - Does nothing if no claimable run exists, or if another worker claims the same run first.
     * - Claims the run with a conditional update: marks it as processing, sets a unique `claimedBy` token, a lease of `DataExchangeConfig::getImportJobRunLeaseDurationInMinutes()`, increments the attempt count, records the start timestamp and resets the progress counters of a previous attempt.
     * - Executes pre-processor plugins `\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportPreProcessorPluginInterface` before processing.
     * - Reads the file in batches and runs each batch through the import steps of the schema plugin registered for the job type.
     * - Skips blank lines; they count neither as processed nor as failed lines.
     * - Records per-row errors for failed rows.
     * - After every batch, writes the progress counters and renews the lease, only while the run is still processing and `claimedBy` still matches the token of this worker.
     * - Stops before the next batch, without an error, when that write affects no row because another worker took over the claim or the run was marked failed; the run is then left as it is and post-processors are not executed.
     * - Triggers the publish events collected from the processed batches once after reading stops.
     * - Marks the run with final counters and finish timestamp as failed when no row was processed, with one error explaining that the file has no rows to import, or when every row failed, as imported with errors when some rows failed, and as done otherwise; an unhandled exception marks the run as failed and records the message as an error.
     * - Writes the final status only while the run is still processing and `claimedBy` still matches the token of this worker; otherwise leaves the run as it is, records no error and does not execute post-processors.
     * - Executes post-processor plugins `\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportPostProcessorPluginInterface` after a completed import; a post-processor exception is recorded as an error and keeps the run status.
     * - Returns `true` when a run was claimed, `false` when no claimable run was left.
     * - Never claims a receiving run.
     *
     * @api
     */
    public function processNextPendingRun(): bool;

    /**
     * Specification:
     * - Narrows the pruned runs by `ImportJobRunCriteriaTransfer.importJobRunConditions.importJobRunIds` and `importJobIds` when set; an empty criteria prunes every prunable run.
     * - Does not use the requested statuses, `updatedBefore`, sorting or pagination: the prunable statuses, the retention, the id order and the batch size always apply.
     * - Throws `InvalidImportJobRunPruneConfigurationException` and deletes nothing when `DataExchangeConfig::getImportJobRunRetentionInDays()` or `DataExchangeConfig::getImportJobRunPruneBatchSize()` is below 1.
     * - Deletes import job runs in status done, imported with errors, failed or receiving whose last update is older than `DataExchangeConfig::getImportJobRunRetentionInDays()`, in ascending id order, in batches of `DataExchangeConfig::getImportJobRunPruneBatchSize()`.
     * - The retention of at least one day keeps an upload in progress from being deleted.
     * - Never deletes a pending or processing run, whatever the retention is.
     * - Per batch, deletes the stored file of each run first, then the rows of all runs whose file was deleted in one statement; a run without a stored file, or whose file is already missing, is deleted without error.
     * - The errors of a deleted run are removed with it through the foreign key cascade.
     * - Keeps a run whose file cannot be deleted, and every run of the batch when its rows cannot be deleted; logs the cause and reports an error naming each kept run. The remaining runs are still pruned and the kept runs are retried by the next call.
     * - Does not count a run that was already deleted by someone else.
     * - Returns `ImportJobRunDeleteResponseTransfer` with the number of deleted runs and an error per kept run.
     *
     * @api
     */
    public function pruneImportJobRuns(ImportJobRunCriteriaTransfer $importJobRunCriteriaTransfer): ImportJobRunDeleteResponseTransfer;

    /**
     * Specification:
     * - Requires `ImportStepConfigurationCriteriaTransfer.importStepConfigurationConditions.importType`.
     * - Collects `getStepConfiguration()` of every import step of the type implementing
     *   `\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ConfigurableDataExchangeStepInterface`, in step order.
     * - Skips a step whose configuration collection has no configurations.
     * - Returns an empty collection when no import schema plugin is registered for the type or the type has no configurable steps.
     *
     * @api
     */
    public function getImportStepConfigurationCollection(
        ImportStepConfigurationCriteriaTransfer $importStepConfigurationCriteriaTransfer
    ): ImportStepConfigurationCollectionTransfer;
}
