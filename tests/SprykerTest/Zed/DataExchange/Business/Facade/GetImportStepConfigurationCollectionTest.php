<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Business\Facade;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\DataExchangeStepConfigurationCollectionTransfer;
use Generated\Shared\Transfer\ImportStepConfigurationConditionsTransfer;
use Generated\Shared\Transfer\ImportStepConfigurationCriteriaTransfer;
use Spryker\Zed\DataExchange\DataExchangeDependencyProvider;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ConfigurableDataExchangeStepInterface;
use SprykerTest\Zed\DataExchange\DataExchangeBusinessTester;
use SprykerTest\Zed\DataExchange\Plugin\DemoCsvImportSchemaPlugin;
use SprykerTest\Zed\DataExchange\Plugin\DemoFormatConfigurationImportStep;
use SprykerTest\Zed\DataExchange\Plugin\DemoPlainImportStep;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group DataExchange
 * @group Business
 * @group Facade
 * @group GetImportStepConfigurationCollectionTest
 * Add your own group annotations below this line
 */
class GetImportStepConfigurationCollectionTest extends Unit
{
    protected DataExchangeBusinessTester $tester;

    public function testReturnsEveryStepKeyInStepOrder(): void
    {
        // Arrange
        $this->registerImportSteps([new DemoFormatConfigurationImportStep(), new DemoFormatConfigurationImportStep('other', 'other_key')]);

        // Act
        $dataExchangeStepConfigurationCollectionTransfers = $this->getDataExchangeStepConfigurationCollections(DemoCsvImportSchemaPlugin::TYPE);

        // Assert
        $this->assertSame(
            [DemoFormatConfigurationImportStep::STEP_KEY, 'other'],
            [$dataExchangeStepConfigurationCollectionTransfers[0]->getStepKey(), $dataExchangeStepConfigurationCollectionTransfers[1]->getStepKey()],
        );
    }

    public function testReturnsAnEmptyCollectionWhenTheTypeHasNoConfigurableSteps(): void
    {
        // Arrange
        $this->registerImportSteps([new DemoPlainImportStep()]);

        // Act
        $dataExchangeStepConfigurationCollectionTransfers = $this->getDataExchangeStepConfigurationCollections(DemoCsvImportSchemaPlugin::TYPE);

        // Assert
        $this->assertSame([], $dataExchangeStepConfigurationCollectionTransfers);
    }

    public function testSkipsAConfigurableStepWithoutConfigurations(): void
    {
        // Arrange
        $stepWithoutConfigurations = new class extends DemoPlainImportStep implements ConfigurableDataExchangeStepInterface {
            public function getStepConfiguration(): DataExchangeStepConfigurationCollectionTransfer
            {
                return (new DataExchangeStepConfigurationCollectionTransfer())->setStepKey('empty');
            }
        };
        $this->registerImportSteps([$stepWithoutConfigurations, new DemoFormatConfigurationImportStep()]);

        // Act
        $dataExchangeStepConfigurationCollectionTransfers = $this->getDataExchangeStepConfigurationCollections(DemoCsvImportSchemaPlugin::TYPE);

        // Assert
        $this->assertCount(1, $dataExchangeStepConfigurationCollectionTransfers);
        $this->assertSame(DemoFormatConfigurationImportStep::STEP_KEY, $dataExchangeStepConfigurationCollectionTransfers[0]->getStepKey());
    }

    public function testReturnsAnEmptyCollectionForAnUnknownType(): void
    {
        // Arrange
        $this->registerImportSteps([new DemoFormatConfigurationImportStep()]);

        // Act
        $dataExchangeStepConfigurationCollectionTransfers = $this->getDataExchangeStepConfigurationCollections('non-existent-type');

        // Assert
        $this->assertSame([], $dataExchangeStepConfigurationCollectionTransfers);
    }

    /**
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface> $importSteps
     */
    protected function registerImportSteps(array $importSteps): void
    {
        $this->tester->setDependency(DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA, [new DemoCsvImportSchemaPlugin($importSteps)]);
    }

    /**
     * @return array<\Generated\Shared\Transfer\DataExchangeStepConfigurationCollectionTransfer>
     */
    protected function getDataExchangeStepConfigurationCollections(string $importType): array
    {
        $importStepConfigurationCriteriaTransfer = (new ImportStepConfigurationCriteriaTransfer())
            ->setImportStepConfigurationConditions((new ImportStepConfigurationConditionsTransfer())->setImportType($importType));

        return $this->tester->getFacade()
            ->getImportStepConfigurationCollection($importStepConfigurationCriteriaTransfer)
            ->getDataExchangeStepConfigurationCollections()
            ->getArrayCopy();
    }
}
