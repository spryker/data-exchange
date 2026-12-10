<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange;

use Codeception\Actor;
use Generated\Shared\Transfer\ImportJobRunTransfer;
use Generated\Shared\Transfer\ImportJobTransfer;
use SprykerTest\Zed\DataExchange\Plugin\DemoCsvImportSchemaPlugin;

/**
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method \Codeception\Lib\Friend haveFriend($name, $actorClass = null)
 * @method \Spryker\Zed\DataExchange\Business\DataExchangeFacadeInterface getFacade(?string $moduleName = null)
 * @method \Spryker\Zed\DataExchange\Business\DataExchangeBusinessFactory getFactory(?string $moduleName = null)
 *
 * @SuppressWarnings(\SprykerTest\Zed\DataExchange\PHPMD)
 */
class DataExchangeBusinessTester extends Actor
{
    use _generated\DataExchangeBusinessTesterActions;

    public const string CSV_STORED_PATH = 'demo-csv/import.csv';

    public const string STATUS_RECEIVING = 'receiving';

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_PROCESSING = 'processing';

    public const string STATUS_DONE = 'done';

    public const string STATUS_IMPORTED_WITH_ERRORS = 'imported_with_errors';

    public const string STATUS_FAILED = 'failed';

    /**
     * @param array<int, array<int, string>> $rows
     * @param array<string, mixed> $importJobRunSeedData
     * @param array<string, mixed> $importJobSeedData
     */
    public function havePendingImportJobRunWithCsvFile(
        string $rootDirectory,
        array $rows,
        string $storedPath = self::CSV_STORED_PATH,
        array $importJobRunSeedData = [],
        array $importJobSeedData = [],
    ): ImportJobRunTransfer {
        $importJobRunFileInfoTransfer = $this->haveImportCsvFile($rootDirectory, $storedPath, $rows);
        $importJobTransfer = $this->haveImportJob($importJobSeedData + [
            ImportJobTransfer::TYPE => DemoCsvImportSchemaPlugin::TYPE,
            ImportJobTransfer::DEFINITION => (new DemoCsvImportSchemaPlugin())->getSchema(),
        ]);

        return $this->haveImportJobRun($importJobRunSeedData + [
            ImportJobRunTransfer::FK_IMPORT_JOB => $importJobTransfer->getIdImportJobOrFail(),
            ImportJobRunTransfer::FILE_INFO => $importJobRunFileInfoTransfer->toArray(true, true),
        ]);
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function readCsvRows(string $rootDirectory, string $storedPath): array
    {
        $handle = fopen(sprintf('%s/%s', $rootDirectory, $storedPath), 'rb');
        $rows = [];

        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }
}
