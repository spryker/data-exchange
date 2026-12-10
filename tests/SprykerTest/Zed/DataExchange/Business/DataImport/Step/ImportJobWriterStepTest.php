<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Business\DataImport\Step;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportJobCollectionRequestTransfer;
use Generated\Shared\Transfer\ImportJobConditionsTransfer;
use Generated\Shared\Transfer\ImportJobCriteriaTransfer;
use Generated\Shared\Transfer\ImportJobTransfer;
use Spryker\Zed\DataExchange\Business\DataImport\DataSet\ImportJobDataSetInterface;
use Spryker\Zed\DataExchange\DataExchangeDependencyProvider;
use Spryker\Zed\DataImport\Business\Exception\InvalidDataException;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSet;
use SprykerTest\Zed\DataExchange\DataExchangeBusinessTester;
use SprykerTest\Zed\DataExchange\Plugin\DemoCsvImportSchemaPlugin;
use SprykerTest\Zed\DataExchange\Plugin\DemoFormatConfigurationImportStep;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group DataExchange
 * @group Business
 * @group DataImport
 * @group Step
 * @group ImportJobWriterStepTest
 * Add your own group annotations below this line
 */
class ImportJobWriterStepTest extends Unit
{
    protected const string REFERENCE = 'import-job-writer-step-test';

    protected const string NAME = 'Demo CSV';

    protected const string DESCRIPTION = 'Seeded by the demo data import.';

    protected const string NAME_RENAMED = 'Renamed in the Back Office';

    protected const string TYPE_WITHOUT_SCHEMA_PLUGIN = 'no-such-type';

    protected const array CUSTOM_DEFINITION = [['property_name_in_file' => 'Article number', 'system_property_name' => 'sku']];

    protected const string CUSTOM_DEFINITION_JSON = '[{"property_name_in_file":"Article number","system_property_name":"sku"}]';

    protected const string INVALID_DEFINITION_JSON = '{"property_name_in_file":"Article number"}';

    protected DataExchangeBusinessTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setDependency(
            DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA,
            [new DemoCsvImportSchemaPlugin()],
        );
    }

    public function testCreatesTheImportJobWithTheDefinitionOfItsSchemaPlugin(): void
    {
        // Arrange
        $this->assertCount(0, $this->findImportJobs(), 'Precondition: no job with the test reference');

        // Act
        $this->createImportJobWriterStep()->execute($this->createDataSet());

        // Assert
        $importJobTransfers = $this->findImportJobs();
        $this->assertCount(1, $importJobTransfers);
        $importJobTransfer = $importJobTransfers[0];
        $this->assertSame(DemoCsvImportSchemaPlugin::TYPE, $importJobTransfer->getType());
        $this->assertSame(static::NAME, $importJobTransfer->getName());
        $this->assertSame(static::DESCRIPTION, $importJobTransfer->getDescription());
        $this->assertSame((new DemoCsvImportSchemaPlugin())->getSchema(), $importJobTransfer->getDefinition());
    }

    public function testRunningTheImportTwiceCreatesNoSecondJob(): void
    {
        // Arrange
        $importJobWriterStep = $this->createImportJobWriterStep();
        $importJobWriterStep->execute($this->createDataSet());

        // Act
        $importJobWriterStep->execute($this->createDataSet());

        // Assert
        $this->assertCount(1, $this->findImportJobs());
    }

    public function testKeepsAnExistingJobTheProjectRenamed(): void
    {
        // Arrange
        $this->tester->getFacade()->createImportJobCollection(
            (new ImportJobCollectionRequestTransfer())->addImportJob(
                (new ImportJobTransfer())
                    ->setReference(static::REFERENCE)
                    ->setType(DemoCsvImportSchemaPlugin::TYPE)
                    ->setName(static::NAME_RENAMED),
            ),
        );

        // Act
        $this->createImportJobWriterStep()->execute($this->createDataSet());

        // Assert
        $importJobTransfers = $this->findImportJobs();
        $this->assertCount(1, $importJobTransfers);
        $this->assertSame(static::NAME_RENAMED, $importJobTransfers[0]->getName());
    }

    public function testRejectsATypeWithoutSchemaPlugin(): void
    {
        // Assert
        $this->expectException(InvalidDataException::class);
        $this->expectExceptionMessage(static::TYPE_WITHOUT_SCHEMA_PLUGIN);

        // Act
        $this->createImportJobWriterStep()->execute($this->createDataSet([ImportJobDataSetInterface::COLUMN_TYPE => static::TYPE_WITHOUT_SCHEMA_PLUGIN]));
    }

    public function testStoresACustomDefinitionInsteadOfTheSchemaOfTheType(): void
    {
        // Act
        $this->createImportJobWriterStep()->execute($this->createDataSet([ImportJobDataSetInterface::COLUMN_DEFINITION => static::CUSTOM_DEFINITION_JSON]));

        // Assert
        $importJobTransfers = $this->findImportJobs();
        $this->assertCount(1, $importJobTransfers);
        $this->assertSame(static::CUSTOM_DEFINITION, $importJobTransfers[0]->getDefinition());
    }

    /**
     * @dataProvider invalidDefinitionJsonDataProvider
     */
    public function testRejectsADefinitionThatIsNotAJsonArrayOfMappingsAndShowsTheValue(string $definitionJson, string $expectedMessage): void
    {
        // Assert
        $this->expectException(InvalidDataException::class);
        $this->expectExceptionMessage($expectedMessage);

        // Act
        $this->createImportJobWriterStep()->execute($this->createDataSet([ImportJobDataSetInterface::COLUMN_DEFINITION => $definitionJson]));
    }

    /**
     * @return array<string, array<string>>
     */
    public function invalidDefinitionJsonDataProvider(): array
    {
        return [
            'invalid json' => [
                '[{"property_name_in_file":',
                'The column "definition" of import job "import-job-writer-step-test" is not valid JSON, got: [{"property_name_in_file":',
            ],
            'json object' => [
                static::INVALID_DEFINITION_JSON,
                'The column "definition" of import job "import-job-writer-step-test" must be empty or a non-empty JSON array of column mappings like [{"property_name_in_file":"SKU","system_property_name":"sku"}], got: ' . static::INVALID_DEFINITION_JSON,
            ],
            'empty json array' => [
                '[]',
                'The column "definition" of import job "import-job-writer-step-test" must be empty or a non-empty JSON array of column mappings like [{"property_name_in_file":"SKU","system_property_name":"sku"}], got: []',
            ],
        ];
    }

    public function testRejectsAnEmptyReference(): void
    {
        // Assert
        $this->expectException(InvalidDataException::class);

        // Act
        $this->createImportJobWriterStep()->execute($this->createDataSet([ImportJobDataSetInterface::COLUMN_REFERENCE => ' ']));
    }

    public function testStoresTheConfigurationColumn(): void
    {
        // Arrange
        $this->registerConfigurableSchemaPlugin();

        // Act
        $this->createImportJobWriterStep()->execute($this->createDataSet([ImportJobDataSetInterface::COLUMN_CONFIGURATION => '{"demo":{"demo_format":"second"}}']));

        // Assert
        $this->assertSame([DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND]], $this->findImportJobs()[0]->getConfiguration());
    }

    public function testCreatesAJobWithoutItsRequiredConfiguration(): void
    {
        // Arrange
        $this->registerConfigurableSchemaPlugin();

        // Act
        $this->createImportJobWriterStep()->execute($this->createDataSet());

        // Assert
        $this->assertSame([], $this->findImportJobs()[0]->getConfiguration());
    }

    /**
     * @dataProvider invalidConfigurationJsonDataProvider
     */
    public function testRejectsAConfigurationThatIsNotAJsonObjectAndShowsTheValue(string $configurationJson, string $expectedMessage): void
    {
        // Arrange
        $this->registerConfigurableSchemaPlugin();

        // Assert
        $this->expectException(InvalidDataException::class);
        $this->expectExceptionMessage($expectedMessage);

        // Act
        $this->createImportJobWriterStep()->execute($this->createDataSet([ImportJobDataSetInterface::COLUMN_CONFIGURATION => $configurationJson]));
    }

    /**
     * @return array<string, array<string>>
     */
    public function invalidConfigurationJsonDataProvider(): array
    {
        return [
            'invalid json' => [
                '{"demo_format":',
                'The column "configuration" of import job "import-job-writer-step-test" is not valid JSON, got: {"demo_format":',
            ],
            'json array' => [
                '["second"]',
                'The column "configuration" of import job "import-job-writer-step-test" must be empty or a JSON object like {"stepKey":{"configurationKey":"value"}}, got: ["second"]',
            ],
            'json string' => [
                '"second"',
                'The column "configuration" of import job "import-job-writer-step-test" must be empty or a JSON object like {"stepKey":{"configurationKey":"value"}}, got: "second"',
            ],
        ];
    }

    protected function registerConfigurableSchemaPlugin(): void
    {
        $this->tester->setDependency(
            DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA,
            [new DemoCsvImportSchemaPlugin([new DemoFormatConfigurationImportStep()])],
        );
    }

    protected function createImportJobWriterStep(): DataImportStepInterface
    {
        /** @var \Spryker\Zed\DataExchange\Business\DataExchangeBusinessFactory $factory */
        $factory = $this->tester->getFactory();

        return $factory->createImportJobWriterStep();
    }

    /**
     * @param array<string, string> $overrides
     */
    protected function createDataSet(array $overrides = []): DataSet
    {
        return new DataSet($overrides + [
            ImportJobDataSetInterface::COLUMN_REFERENCE => static::REFERENCE,
            ImportJobDataSetInterface::COLUMN_TYPE => DemoCsvImportSchemaPlugin::TYPE,
            ImportJobDataSetInterface::COLUMN_NAME => static::NAME,
            ImportJobDataSetInterface::COLUMN_DESCRIPTION => static::DESCRIPTION,
            ImportJobDataSetInterface::COLUMN_DEFINITION => '',
            ImportJobDataSetInterface::COLUMN_CONFIGURATION => '',
        ]);
    }

    /**
     * @return array<\Generated\Shared\Transfer\ImportJobTransfer>
     */
    protected function findImportJobs(): array
    {
        $criteriaTransfer = (new ImportJobCriteriaTransfer())
            ->setImportJobConditions((new ImportJobConditionsTransfer())->addReference(static::REFERENCE));

        return $this->tester->getFacade()->getImportJobCollection($criteriaTransfer)->getImportJobs()->getArrayCopy();
    }
}
