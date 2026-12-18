<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportJobCollectionRequestTransfer;
use Generated\Shared\Transfer\ImportJobConditionsTransfer;
use Generated\Shared\Transfer\ImportJobCriteriaTransfer;
use Generated\Shared\Transfer\ImportJobTransfer;
use Orm\Zed\DataExchange\Persistence\SpyImportJobQuery;
use Spryker\Zed\DataExchange\DataExchangeDependencyProvider;
use SprykerTest\Zed\DataExchange\DataExchangeBusinessTester;
use SprykerTest\Zed\DataExchange\Plugin\DemoCsvImportSchemaPlugin;
use SprykerTest\Zed\DataExchange\Plugin\DemoFormatConfigurationImportStep;
use SprykerTest\Zed\DataExchange\Plugin\DemoMultiselectConfigurationImportStep;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group DataExchange
 * @group Business
 * @group Facade
 * @group CreateImportJobCollectionTest
 * Add your own group annotations below this line
 */
class CreateImportJobCollectionTest extends Unit
{
    protected DataExchangeBusinessTester $tester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tester->setDependency(
            DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA,
            [new DemoCsvImportSchemaPlugin()],
        );
    }

    public function testCreatesImportJobWithGeneratedReference(): void
    {
        // Arrange
        $uniqueSuffix = uniqid();
        $collectionRequest = (new ImportJobCollectionRequestTransfer())
            ->addImportJob(
                (new ImportJobTransfer())
                    ->setName('My Test Job ' . $uniqueSuffix)
                    ->setType(DemoCsvImportSchemaPlugin::TYPE),
            );

        // Act
        $collectionResponse = $this->tester->getFacade()->createImportJobCollection($collectionRequest);

        // Assert
        $this->assertCount(0, $collectionResponse->getErrors());
        $this->assertCount(1, $collectionResponse->getImportJobs());

        $createdJob = $collectionResponse->getImportJobs()->getIterator()->current();
        $this->assertNotNull($createdJob->getIdImportJob());
        $this->assertSame('My Test Job ' . $uniqueSuffix, $createdJob->getName());
        $this->assertSame(DemoCsvImportSchemaPlugin::TYPE, $createdJob->getType());
        $this->assertSame('my-test-job-' . $uniqueSuffix, $createdJob->getReference());
    }

    public function testCreatesImportJobWithExplicitReference(): void
    {
        // Arrange
        $collectionRequest = (new ImportJobCollectionRequestTransfer())
            ->addImportJob(
                (new ImportJobTransfer())
                    ->setName('Explicit Ref Job')
                    ->setType(DemoCsvImportSchemaPlugin::TYPE)
                    ->setReference('explicit-ref'),
            );

        // Act
        $collectionResponse = $this->tester->getFacade()->createImportJobCollection($collectionRequest);

        // Assert
        $this->assertCount(0, $collectionResponse->getErrors());
        $createdJob = $collectionResponse->getImportJobs()->getIterator()->current();
        $this->assertSame('explicit-ref', $createdJob->getReference());
    }

    public function testReturnsErrorForUnknownJobType(): void
    {
        // Arrange
        $collectionRequest = (new ImportJobCollectionRequestTransfer())
            ->addImportJob(
                (new ImportJobTransfer())
                    ->setName('Unknown Type Job')
                    ->setType('non-existent-type'),
            );

        // Act
        $collectionResponse = $this->tester->getFacade()->createImportJobCollection($collectionRequest);

        // Assert
        $this->assertCount(1, $collectionResponse->getErrors());
        $this->assertCount(0, $collectionResponse->getImportJobs());
        $this->assertSame(
            'No schema found for job type "non-existent-type".',
            $collectionResponse->getErrors()->getIterator()->current()->getMessage(),
        );
    }

    public function testSkipsInvalidJobAndCreatesValidOneInSameRequest(): void
    {
        // Arrange
        $collectionRequest = (new ImportJobCollectionRequestTransfer())
            ->addImportJob(
                (new ImportJobTransfer())
                    ->setName('Valid Job')
                    ->setType(DemoCsvImportSchemaPlugin::TYPE),
            )
            ->addImportJob(
                (new ImportJobTransfer())
                    ->setName('Invalid Job')
                    ->setType('non-existent-type'),
            );

        // Act
        $collectionResponse = $this->tester->getFacade()->createImportJobCollection($collectionRequest);

        // Assert
        $this->assertCount(1, $collectionResponse->getErrors());
        $this->assertCount(1, $collectionResponse->getImportJobs());
        $this->assertSame('Valid Job', $collectionResponse->getImportJobs()->getIterator()->current()->getName());
    }

    public function testPopulatesDefinitionFromSchemaPlugin(): void
    {
        // Arrange
        $collectionRequest = (new ImportJobCollectionRequestTransfer())
            ->addImportJob(
                (new ImportJobTransfer())
                    ->setName('Schema Job')
                    ->setType(DemoCsvImportSchemaPlugin::TYPE),
            );

        // Act
        $collectionResponse = $this->tester->getFacade()->createImportJobCollection($collectionRequest);

        // Assert
        $createdJob = $collectionResponse->getImportJobs()->getIterator()->current();
        $this->assertSame((new DemoCsvImportSchemaPlugin())->getSchema(), $createdJob->getDefinition());
    }

    public function testPersistsAValidConfigurationAndReadsItBack(): void
    {
        // Arrange
        $this->registerConfigurableSchemaPlugin();
        $importJobConfiguration = [DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND]];

        // Act
        $importJobCollectionResponseTransfer = $this->tester->getFacade()->createImportJobCollection(
            $this->createImportJobCollectionRequest('Configured Job', $importJobConfiguration),
        );

        // Assert
        $this->assertCount(0, $importJobCollectionResponseTransfer->getErrors());
        $idImportJob = $importJobCollectionResponseTransfer->getImportJobs()->getIterator()->current()->getIdImportJobOrFail();
        $this->assertSame($importJobConfiguration, $this->findImportJob($idImportJob)->getConfiguration());
    }

    public function testStoresNullWhenNoConfigurationIsGivenForATypeWithoutConfigurableSteps(): void
    {
        // Act
        $importJobCollectionResponseTransfer = $this->tester->getFacade()->createImportJobCollection(
            $this->createImportJobCollectionRequest('Plain Job', []),
        );

        // Assert
        $this->assertCount(0, $importJobCollectionResponseTransfer->getErrors());
        $idImportJob = $importJobCollectionResponseTransfer->getImportJobs()->getIterator()->current()->getIdImportJobOrFail();
        $this->assertNull(SpyImportJobQuery::create()->findPk($idImportJob)->getConfiguration());
        $this->assertSame([], $this->findImportJob($idImportJob)->getConfiguration());
    }

    /**
     * @dataProvider invalidConfigurationDataProvider
     *
     * @param array<string, mixed> $importJobConfiguration
     */
    public function testReportsAnInvalidConfigurationAndPersistsNothing(array $importJobConfiguration, string $expectedMessage): void
    {
        // Arrange
        $this->registerConfigurableSchemaPlugin();
        $name = 'Invalid Configuration Job ' . uniqid();

        // Act
        $importJobCollectionResponseTransfer = $this->tester->getFacade()->createImportJobCollection(
            $this->createImportJobCollectionRequest($name, $importJobConfiguration),
        );

        // Assert
        $this->assertCount(0, $importJobCollectionResponseTransfer->getImportJobs());
        $this->assertCount(1, $importJobCollectionResponseTransfer->getErrors());
        $this->assertSame($expectedMessage, $importJobCollectionResponseTransfer->getErrors()->offsetGet(0)->getMessage());
        $this->assertSame(0, SpyImportJobQuery::create()->filterByName($name)->count());
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function invalidConfigurationDataProvider(): array
    {
        return [
            'missing required configuration is not filled with the default' => [[], 'Configuration "demo.demo_format" is required.'],
            'value not among the options' => [[DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => 'third']], 'Value "third" is not allowed for configuration "demo.demo_format".'],
            'unknown key' => [
                [DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST, 'price_formt' => '.']],
                'Configuration "demo.price_formt" does not exist for this job type.',
            ],
        ];
    }

    /**
     * @dataProvider emptyConfigurationValueDataProvider
     */
    public function testDoesNotStoreAnOptionalConfigurationWithAnEmptyValue(?string $emptyConfigurationValue): void
    {
        // Arrange
        $this->registerSchemaPluginWithOptionalConfiguration();
        $importJobConfiguration = [DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST, DemoFormatConfigurationImportStep::OPTIONAL_CONFIGURATION_KEY => $emptyConfigurationValue]];

        // Act
        $importJobCollectionResponseTransfer = $this->tester->getFacade()->createImportJobCollection($this->createImportJobCollectionRequest('Empty Optional Job ' . uniqid(), $importJobConfiguration));

        // Assert
        $idImportJob = $importJobCollectionResponseTransfer->getImportJobs()->getIterator()->current()->getIdImportJobOrFail();
        $this->assertSame([DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST]], $this->findImportJob($idImportJob)->getConfiguration());
    }

    /**
     * @dataProvider emptyConfigurationValueDataProvider
     */
    public function testReportsARequiredConfigurationWithAnEmptyValueAsMissing(?string $emptyConfigurationValue): void
    {
        // Arrange
        $this->registerConfigurableSchemaPlugin();

        // Act
        $importJobCollectionResponseTransfer = $this->tester->getFacade()->createImportJobCollection(
            $this->createImportJobCollectionRequest('Empty Required Job ' . uniqid(), [DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => $emptyConfigurationValue]]),
        );

        // Assert
        $this->assertCount(0, $importJobCollectionResponseTransfer->getImportJobs());
        $this->assertSame('Configuration "demo.demo_format" is required.', $importJobCollectionResponseTransfer->getErrors()->offsetGet(0)->getMessage());
    }

    public function testCreatesAJobWithoutItsRequiredConfigurationWhenTheRequestAllowsIt(): void
    {
        // Arrange
        $this->registerConfigurableSchemaPlugin();
        $importJobCollectionRequestTransfer = $this->createImportJobCollectionRequest('Missing Required Job ' . uniqid(), [])
            ->setIsMissingRequiredConfigurationAllowed(true);

        // Act
        $importJobCollectionResponseTransfer = $this->tester->getFacade()->createImportJobCollection($importJobCollectionRequestTransfer);

        // Assert
        $this->assertCount(0, $importJobCollectionResponseTransfer->getErrors());
        $this->assertSame([], $this->findImportJob($importJobCollectionResponseTransfer->getImportJobs()->offsetGet(0)->getIdImportJobOrFail())->getConfiguration());
    }

    /**
     * @return array<string, array<string|null>>
     */
    public function emptyConfigurationValueDataProvider(): array
    {
        return [
            'null' => [null],
            'empty string' => [''],
        ];
    }

    public function testReportsAnyStepKeyAsUnknownForATypeWithoutConfigurableSteps(): void
    {
        // Act
        $importJobCollectionResponseTransfer = $this->tester->getFacade()->createImportJobCollection(
            $this->createImportJobCollectionRequest('Plain Configured Job', ['prices' => ['price_format' => '.']]),
        );

        // Assert
        $this->assertCount(0, $importJobCollectionResponseTransfer->getImportJobs());
        $this->assertSame('Step "prices" has no configuration for this job type.', $importJobCollectionResponseTransfer->getErrors()->offsetGet(0)->getMessage());
    }

    public function testPersistsAMultiselectConfigurationAsAList(): void
    {
        // Arrange
        $this->registerMultiselectSchemaPlugin();
        $importJobConfiguration = [
            DemoMultiselectConfigurationImportStep::STEP_KEY => [DemoMultiselectConfigurationImportStep::CONFIGURATION_KEY => [DemoMultiselectConfigurationImportStep::OPTION_VALUE_SECOND]],
        ];

        // Act
        $importJobCollectionResponseTransfer = $this->tester->getFacade()->createImportJobCollection(
            $this->createImportJobCollectionRequest('Multiselect Job ' . uniqid(), $importJobConfiguration),
        );

        // Assert
        $this->assertCount(0, $importJobCollectionResponseTransfer->getErrors());
        $idImportJob = $importJobCollectionResponseTransfer->getImportJobs()->getIterator()->current()->getIdImportJobOrFail();
        $this->assertSame($importJobConfiguration, $this->findImportJob($idImportJob)->getConfiguration());
    }

    public function testPersistsAnEmptyListOfAnOptionalMultiselectConfiguration(): void
    {
        // Arrange
        $this->registerMultiselectSchemaPlugin(false);
        $importJobConfiguration = [
            DemoMultiselectConfigurationImportStep::STEP_KEY => [DemoMultiselectConfigurationImportStep::CONFIGURATION_KEY => []],
        ];

        // Act
        $importJobCollectionResponseTransfer = $this->tester->getFacade()->createImportJobCollection(
            $this->createImportJobCollectionRequest('Empty Multiselect Job ' . uniqid(), $importJobConfiguration),
        );

        // Assert
        $this->assertCount(0, $importJobCollectionResponseTransfer->getErrors());
        $idImportJob = $importJobCollectionResponseTransfer->getImportJobs()->getIterator()->current()->getIdImportJobOrFail();
        $this->assertSame($importJobConfiguration, $this->findImportJob($idImportJob)->getConfiguration());
    }

    /**
     * @dataProvider invalidMultiselectConfigurationDataProvider
     */
    public function testReportsAnInvalidMultiselectValueAndPersistsNothing(mixed $configurationValue, string $expectedMessage): void
    {
        // Arrange
        $this->registerMultiselectSchemaPlugin();
        $name = 'Invalid Multiselect Job ' . uniqid();

        // Act
        $importJobCollectionResponseTransfer = $this->tester->getFacade()->createImportJobCollection(
            $this->createImportJobCollectionRequest($name, [DemoMultiselectConfigurationImportStep::STEP_KEY => [DemoMultiselectConfigurationImportStep::CONFIGURATION_KEY => $configurationValue]]),
        );

        // Assert
        $this->assertCount(0, $importJobCollectionResponseTransfer->getImportJobs());
        $this->assertCount(1, $importJobCollectionResponseTransfer->getErrors());
        $this->assertSame($expectedMessage, $importJobCollectionResponseTransfer->getErrors()->offsetGet(0)->getMessage());
        $this->assertSame(0, SpyImportJobQuery::create()->filterByName($name)->count());
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function invalidMultiselectConfigurationDataProvider(): array
    {
        return [
            'value not among the options' => [
                [DemoMultiselectConfigurationImportStep::OPTION_VALUE_FIRST, 'third-role'],
                'Value "third-role" is not allowed for configuration "demo_roles.demo_role_names".',
            ],
            'a single string instead of a list' => [
                DemoMultiselectConfigurationImportStep::OPTION_VALUE_FIRST,
                'Configuration "demo_roles.demo_role_names" must be a list of option values.',
            ],
            'an object instead of a list' => [
                ['role' => DemoMultiselectConfigurationImportStep::OPTION_VALUE_FIRST],
                'Configuration "demo_roles.demo_role_names" must be a list of option values.',
            ],
            'an option selected twice' => [
                [DemoMultiselectConfigurationImportStep::OPTION_VALUE_SECOND, DemoMultiselectConfigurationImportStep::OPTION_VALUE_FIRST, DemoMultiselectConfigurationImportStep::OPTION_VALUE_SECOND],
                'Value "second-role" is selected more than once for configuration "demo_roles.demo_role_names".',
            ],
            'a list item that is not a string' => [
                [1],
                'Value "1" is not allowed for configuration "demo_roles.demo_role_names".',
            ],
            'an empty list of a required configuration' => [
                [],
                'Configuration "demo_roles.demo_role_names" is required.',
            ],
        ];
    }

    protected function registerMultiselectSchemaPlugin(bool $isConfigurationRequired = true): void
    {
        $this->tester->setDependency(
            DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA,
            [new DemoCsvImportSchemaPlugin([new DemoMultiselectConfigurationImportStep($isConfigurationRequired)])],
        );
    }

    protected function registerSchemaPluginWithOptionalConfiguration(): void
    {
        $this->tester->setDependency(
            DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA,
            [new DemoCsvImportSchemaPlugin([
                new DemoFormatConfigurationImportStep(),
                new DemoFormatConfigurationImportStep(DemoFormatConfigurationImportStep::OPTIONAL_STEP_KEY, DemoFormatConfigurationImportStep::OPTIONAL_CONFIGURATION_KEY, false),
            ])],
        );
    }

    protected function registerConfigurableSchemaPlugin(): void
    {
        $this->tester->setDependency(
            DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA,
            [new DemoCsvImportSchemaPlugin([new DemoFormatConfigurationImportStep()])],
        );
    }

    /**
     * @param array<string, mixed> $importJobConfiguration
     */
    protected function createImportJobCollectionRequest(string $name, array $importJobConfiguration): ImportJobCollectionRequestTransfer
    {
        return (new ImportJobCollectionRequestTransfer())->addImportJob(
            (new ImportJobTransfer())
                ->setName($name)
                ->setReference('configuration-job-' . uniqid())
                ->setType(DemoCsvImportSchemaPlugin::TYPE)
                ->setConfiguration($importJobConfiguration),
        );
    }

    protected function findImportJob(int $idImportJob): ImportJobTransfer
    {
        $importJobCriteriaTransfer = (new ImportJobCriteriaTransfer())
            ->setImportJobConditions((new ImportJobConditionsTransfer())->addIdImportJob($idImportJob));

        return $this->tester->getFacade()->getImportJobCollection($importJobCriteriaTransfer)->getImportJobs()->getIterator()->current();
    }

    public function testReportsAnErrorWhenTheReferenceIsAlreadyTakenAndPersistsNothing(): void
    {
        // Arrange
        $importJobName = 'Taken Reference Job ' . uniqid();
        $this->tester->getFacade()->createImportJobCollection($this->createImportJobCollectionRequestTransfer($importJobName));

        // Act
        $importJobCollectionResponseTransfer = $this->tester->getFacade()->createImportJobCollection($this->createImportJobCollectionRequestTransfer($importJobName));

        // Assert
        $this->assertCount(0, $importJobCollectionResponseTransfer->getImportJobs());
        $this->assertCount(1, $importJobCollectionResponseTransfer->getErrors());
        $this->assertSame('reference', $importJobCollectionResponseTransfer->getErrors()->getIterator()->current()->getEntityIdentifier());
    }

    public function testReportsAnErrorForADuplicateReferenceWithinTheSameRequest(): void
    {
        // Arrange
        $importJobName = 'Duplicate Reference Job ' . uniqid();
        $importJobCollectionRequestTransfer = $this->createImportJobCollectionRequestTransfer($importJobName)
            ->addImportJob((new ImportJobTransfer())->setName($importJobName)->setType(DemoCsvImportSchemaPlugin::TYPE));

        // Act
        $importJobCollectionResponseTransfer = $this->tester->getFacade()->createImportJobCollection($importJobCollectionRequestTransfer);

        // Assert
        $this->assertCount(1, $importJobCollectionResponseTransfer->getImportJobs());
        $this->assertCount(1, $importJobCollectionResponseTransfer->getErrors());
    }

    protected function createImportJobCollectionRequestTransfer(string $importJobName): ImportJobCollectionRequestTransfer
    {
        return (new ImportJobCollectionRequestTransfer())
            ->addImportJob((new ImportJobTransfer())->setName($importJobName)->setType(DemoCsvImportSchemaPlugin::TYPE));
    }
}
