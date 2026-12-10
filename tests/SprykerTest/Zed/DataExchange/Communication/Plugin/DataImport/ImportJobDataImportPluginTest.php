<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Communication\Plugin\DataImport;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Generated\Shared\Transfer\DataImporterReaderConfigurationTransfer;
use Generated\Shared\Transfer\ImportJobConditionsTransfer;
use Generated\Shared\Transfer\ImportJobCriteriaTransfer;
use Orm\Zed\DataExchange\Persistence\SpyImportJobQuery;
use Spryker\Zed\DataExchange\Communication\Plugin\DataImport\ImportJobDataImportPlugin;
use Spryker\Zed\DataExchange\DataExchangeConfig;
use Spryker\Zed\DataExchange\DataExchangeDependencyProvider;
use SprykerTest\Zed\DataExchange\DataExchangeCommunicationTester;
use SprykerTest\Zed\DataExchange\Plugin\DemoCsvImportSchemaPlugin;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group DataExchange
 * @group Communication
 * @group Plugin
 * @group DataImport
 * @group ImportJobDataImportPluginTest
 * Add your own group annotations below this line
 */
class ImportJobDataImportPluginTest extends Unit
{
    protected const string IMPORT_FILE_PATH = 'import/import_job.csv';

    protected const array FIXTURE_REFERENCES = ['demo-csv-seeded', 'demo-csv-seeded-without-description', 'demo-csv-seeded-with-mapping'];

    protected const array CUSTOM_DEFINITION = [['property_name_in_file' => 'Article number', 'system_property_name' => 'sku']];

    protected DataExchangeCommunicationTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setDependency(
            DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA,
            [new DemoCsvImportSchemaPlugin()],
        );
    }

    /**
     * The importer commits its own transaction, so the fixture jobs outlive the test transaction.
     */
    protected function _after(): void
    {
        SpyImportJobQuery::create()->filterByReference_In(static::FIXTURE_REFERENCES)->delete();

        parent::_after();
    }

    public function testImportsEveryRowOnceHoweverOftenItRuns(): void
    {
        // Arrange
        $this->assertSame([], $this->findFixtureJobsByReference(), 'Precondition: no job with a fixture reference');
        $importJobDataImportPlugin = new ImportJobDataImportPlugin();

        // Act
        $firstReportTransfer = $importJobDataImportPlugin->import($this->createDataImporterConfiguration());
        $secondReportTransfer = $importJobDataImportPlugin->import($this->createDataImporterConfiguration());

        // Assert
        $this->assertTrue($firstReportTransfer->getIsSuccess());
        $this->assertTrue($secondReportTransfer->getIsSuccess());
        $this->assertSame(count(static::FIXTURE_REFERENCES), $firstReportTransfer->getImportedDataSetCount());
        $importJobTransfersByReference = $this->findFixtureJobsByReference();
        $this->assertSame(static::FIXTURE_REFERENCES, array_keys($importJobTransfersByReference));
        $this->assertNull($importJobTransfersByReference['demo-csv-seeded-without-description']->getDescription(), 'an empty description column stays null');
        $this->assertSame((new DemoCsvImportSchemaPlugin())->getSchema(), $importJobTransfersByReference['demo-csv-seeded']->getDefinition(), 'an empty definition column takes the schema of the type');
        $this->assertSame(static::CUSTOM_DEFINITION, $importJobTransfersByReference['demo-csv-seeded-with-mapping']->getDefinition(), 'a JSON definition column is stored as given');
    }

    public function testReportsItsImportType(): void
    {
        // Act & Assert
        $this->assertSame(DataExchangeConfig::IMPORT_TYPE_IMPORT_JOB, (new ImportJobDataImportPlugin())->getImportType());
    }

    protected function createDataImporterConfiguration(): DataImporterConfigurationTransfer
    {
        return (new DataImporterConfigurationTransfer())
            ->setImportType(DataExchangeConfig::IMPORT_TYPE_IMPORT_JOB)
            ->setReaderConfiguration((new DataImporterReaderConfigurationTransfer())->setFileName(codecept_data_dir(static::IMPORT_FILE_PATH)));
    }

    /**
     * @return array<string, \Generated\Shared\Transfer\ImportJobTransfer> in the order of the fixture rows
     */
    protected function findFixtureJobsByReference(): array
    {
        $criteriaTransfer = (new ImportJobCriteriaTransfer())
            ->setImportJobConditions((new ImportJobConditionsTransfer())->setReferences(static::FIXTURE_REFERENCES));
        $importJobTransfersByReference = [];

        foreach (static::FIXTURE_REFERENCES as $reference) {
            foreach ($this->tester->getLocator()->dataExchange()->facade()->getImportJobCollection($criteriaTransfer)->getImportJobs() as $importJobTransfer) {
                if ($importJobTransfer->getReference() === $reference) {
                    $importJobTransfersByReference[$reference] = $importJobTransfer;
                }
            }
        }

        return $importJobTransfersByReference;
    }
}
