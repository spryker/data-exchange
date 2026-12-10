<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Communication\Table;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportJobRunTransfer;
use SprykerTest\Zed\DataExchange\DataExchangeBusinessTester;
use SprykerTest\Zed\DataExchange\DataExchangeCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group DataExchange
 * @group Communication
 * @group Table
 * @group ImportJobRunTableTest
 * Add your own group annotations below this line
 */
class ImportJobRunTableTest extends Unit
{
    protected const int ID_IMPORT_JOB_FIRST = 1;

    protected const int ID_IMPORT_JOB_SECOND = 2;

    protected const string BASE_URL_RUN_CONTROLLER = '/data-exchange/run';

    protected const string URL_TABLE_FORMAT = 'table?idImportJob=%d';

    protected const string CONFIG_KEY_BASE_URL = 'baseUrl';

    protected const string CONFIG_KEY_URL = 'url';

    protected const string CONFIG_KEY_TABLE_ID = 'tableId';

    protected const string REQUEST_PARAMETER_SEARCH = 'search';

    protected const string REQUEST_PARAMETER_VALUE = 'value';

    protected const string TABLE_DATA_KEY_DATA = 'data';

    protected const int COLUMN_INDEX_RUN_ID = 0;

    protected const string SEARCH_TERM_STATUS_FAILED = 'fail';

    protected DataExchangeCommunicationTester $tester;

    public function testPrepareConfigLoadsTheRunsOfTheJobFromTheRunControllerOnEveryPage(): void
    {
        // Act
        $tableConfig = $this->createImportJobRunTable(static::ID_IMPORT_JOB_FIRST)->getPreparedConfig();

        // Assert
        $this->assertSame(static::BASE_URL_RUN_CONTROLLER, $tableConfig[static::CONFIG_KEY_BASE_URL]);
        $this->assertSame(sprintf(static::URL_TABLE_FORMAT, static::ID_IMPORT_JOB_FIRST), $tableConfig[static::CONFIG_KEY_URL]);
    }

    public function testPrepareConfigGivesTheTableOfEachJobItsOwnIdentifier(): void
    {
        // Act
        $firstTableIdentifier = $this->createImportJobRunTable(static::ID_IMPORT_JOB_FIRST)->getPreparedConfig()[static::CONFIG_KEY_TABLE_ID];
        $secondTableIdentifier = $this->createImportJobRunTable(static::ID_IMPORT_JOB_SECOND)->getPreparedConfig()[static::CONFIG_KEY_TABLE_ID];

        // Assert
        $this->assertNotSame($firstTableIdentifier, $secondTableIdentifier);
    }

    public function testFetchDataReturnsNoRunWhenTheSearchTermMatchesOnlyTheStatusOfARun(): void
    {
        // Arrange
        $idImportJob = $this->tester->haveImportJob()->getIdImportJobOrFail();
        $this->haveImportJobRun($idImportJob, DataExchangeBusinessTester::STATUS_FAILED);

        // Act
        $tableData = $this->createImportJobRunTable($idImportJob, static::SEARCH_TERM_STATUS_FAILED)->fetchData();

        // Assert
        $this->assertSame([], $this->getRunIds($tableData));
    }

    public function testFetchDataReturnsTheRunOfTheJobWhoseNumberMatchesTheSearchTerm(): void
    {
        // Arrange
        $idImportJob = $this->tester->haveImportJob()->getIdImportJobOrFail();
        $this->haveImportJobRun($idImportJob, DataExchangeBusinessTester::STATUS_FAILED);
        $idImportJobRun = $this->haveImportJobRun($idImportJob, DataExchangeBusinessTester::STATUS_DONE)->getIdImportJobRunOrFail();

        // Act
        $tableData = $this->createImportJobRunTable($idImportJob, (string)$idImportJobRun)->fetchData();

        // Assert
        $this->assertSame([$idImportJobRun], $this->getRunIds($tableData));
    }

    protected function createImportJobRunTable(int $idImportJob, ?string $searchTerm = null): ImportJobRunTableMock
    {
        $requestQuery = $searchTerm === null ? [] : [static::REQUEST_PARAMETER_SEARCH => [static::REQUEST_PARAMETER_VALUE => $searchTerm]];

        return new ImportJobRunTableMock($idImportJob, $this->tester->getLocator()->utilDateTime()->service(), $requestQuery);
    }

    protected function haveImportJobRun(int $idImportJob, string $status): ImportJobRunTransfer
    {
        return $this->tester->haveImportJobRun([
            ImportJobRunTransfer::FK_IMPORT_JOB => $idImportJob,
            ImportJobRunTransfer::STATUS => $status,
        ]);
    }

    /**
     * @param array<string, mixed> $tableData
     *
     * @return array<int>
     */
    protected function getRunIds(array $tableData): array
    {
        return array_column($tableData[static::TABLE_DATA_KEY_DATA], static::COLUMN_INDEX_RUN_ID);
    }
}
