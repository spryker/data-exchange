<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Communication\Builder;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportJobTransfer;
use Spryker\Zed\DataExchange\Communication\Builder\ImportJobConfigurationViewBuilder;
use Spryker\Zed\DataExchange\Communication\Builder\ImportJobConfigurationViewBuilderInterface;
use Spryker\Zed\DataExchange\Communication\DataExchangeCommunicationFactory;
use Spryker\Zed\DataExchange\DataExchangeDependencyProvider;
use SprykerTest\Zed\DataExchange\DataExchangeCommunicationTester;
use SprykerTest\Zed\DataExchange\Plugin\DemoCsvImportSchemaPlugin;
use SprykerTest\Zed\DataExchange\Plugin\DemoFormatConfigurationImportStep;
use SprykerTest\Zed\DataExchange\Plugin\DemoMultiselectConfigurationImportStep;
use SprykerTest\Zed\DataExchange\Plugin\DemoPlainImportStep;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group DataExchange
 * @group Communication
 * @group Builder
 * @group ImportJobConfigurationViewBuilderTest
 * Add your own group annotations below this line
 */
class ImportJobConfigurationViewBuilderTest extends Unit
{
    protected const string VALUE_NOT_AN_OPTION = 'not-an-option';

    protected const string STEP_KEY_UNDECLARED = 'removed_step';

    protected const string CONFIGURATION_KEY_UNDECLARED = 'removed_key';

    protected const string VALUE_UNDECLARED = 'removed-value';

    protected DataExchangeCommunicationTester $tester;

    public function testBuildShowsTheLabelAndDescriptionOfTheStoredOption(): void
    {
        // Arrange
        $importJobTransfer = $this->createImportJobTransfer([DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND]]);

        // Act
        $configurationViews = $this->createConfigurableImportJobConfigurationViewBuilder()->build($importJobTransfer);

        // Assert
        $this->assertSame(
            $this->tester->buildDemoFormatConfigurationViews(DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND, 'Second', DemoFormatConfigurationImportStep::OPTION_DESCRIPTION_SECOND),
            $configurationViews,
        );
    }

    public function testBuildShowsTheRawValueWithoutALabelWhenTheStoredValueMatchesNoOption(): void
    {
        // Arrange
        $importJobTransfer = $this->createImportJobTransfer([DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => static::VALUE_NOT_AN_OPTION]]);

        // Act
        $configurationViews = $this->createConfigurableImportJobConfigurationViewBuilder()->build($importJobTransfer);

        // Assert
        $this->assertSame($this->tester->buildDemoFormatConfigurationViews(static::VALUE_NOT_AN_OPTION, null, null), $configurationViews);
    }

    public function testBuildShowsAStoredListOfAConfigurationThatIsNotAMultiselectAsJoinedValues(): void
    {
        // Arrange
        $storedValues = [DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST, DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND];
        $importJobTransfer = $this->createImportJobTransfer([DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => $storedValues]]);

        // Act
        $configurationViews = $this->createConfigurableImportJobConfigurationViewBuilder()->build($importJobTransfer);

        // Assert
        $this->assertSame('first, second', $configurationViews[0][ImportJobConfigurationViewBuilder::VIEW_KEY_VALUE]);
        $this->assertNull($configurationViews[0][ImportJobConfigurationViewBuilder::VIEW_KEY_LABEL]);
    }

    public function testBuildShowsAStoredListOfAnUndeclaredConfigurationAsJoinedValues(): void
    {
        // Arrange
        $importJobTransfer = $this->createImportJobTransfer([static::STEP_KEY_UNDECLARED => [static::CONFIGURATION_KEY_UNDECLARED => ['Administrator', 'Buyer']]]);

        // Act
        $configurationViews = $this->createImportJobConfigurationViewBuilder([new DemoPlainImportStep()])->build($importJobTransfer);

        // Assert
        $this->assertSame('Administrator, Buyer', $configurationViews[0][ImportJobConfigurationViewBuilder::VIEW_KEY_VALUE]);
    }

    public function testBuildShowsANullValueWhenTheStoredValueIsNeitherScalarNorAListOfScalars(): void
    {
        // Arrange
        $importJobTransfer = $this->createImportJobTransfer([DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => ['format' => DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST]]]);

        // Act
        $configurationViews = $this->createConfigurableImportJobConfigurationViewBuilder()->build($importJobTransfer);

        // Assert
        $this->assertCount(1, $configurationViews);
        $this->assertNull($configurationViews[0][ImportJobConfigurationViewBuilder::VIEW_KEY_VALUE]);
        $this->assertNull($configurationViews[0][ImportJobConfigurationViewBuilder::VIEW_KEY_LABEL]);
    }

    public function testBuildSectionsGroupsTheConfigurationsOfEachStepIntoOneSection(): void
    {
        // Arrange
        $importJobTransfer = $this->createImportJobTransfer([DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND]]);
        $importJobConfigurationViewBuilder = $this->createImportJobConfigurationViewBuilder([
            new DemoFormatConfigurationImportStep(),
            new DemoFormatConfigurationImportStep(DemoFormatConfigurationImportStep::OPTIONAL_STEP_KEY, DemoFormatConfigurationImportStep::OPTIONAL_CONFIGURATION_KEY, false),
        ]);

        // Act
        $sectionViews = $importJobConfigurationViewBuilder->buildSections($importJobTransfer);

        // Assert
        $this->assertSame([
            $this->tester->buildDemoFormatSectionView(DemoFormatConfigurationImportStep::STEP_KEY, DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND, 'Second', DemoFormatConfigurationImportStep::OPTION_DESCRIPTION_SECOND),
            $this->tester->buildDemoFormatSectionView(DemoFormatConfigurationImportStep::OPTIONAL_STEP_KEY, null, null, null),
        ], $sectionViews);
    }

    public function testBuildSectionsReturnsNoSectionForATypeWithoutConfigurableSteps(): void
    {
        // Arrange
        $importJobConfigurationViewBuilder = $this->createImportJobConfigurationViewBuilder([new DemoPlainImportStep()]);

        // Act
        $sectionViews = $importJobConfigurationViewBuilder->buildSections($this->createImportJobTransfer([]));

        // Assert
        $this->assertSame([], $sectionViews);
    }

    public function testBuildSectionsShowsAStoredStepNoStepDeclaresInASectionWithoutName(): void
    {
        // Arrange
        $importJobTransfer = $this->createImportJobTransfer([static::STEP_KEY_UNDECLARED => [static::CONFIGURATION_KEY_UNDECLARED => static::VALUE_UNDECLARED]]);

        // Act
        $sectionViews = $this->createImportJobConfigurationViewBuilder([new DemoPlainImportStep()])->buildSections($importJobTransfer);

        // Assert
        $this->assertSame([[
            ImportJobConfigurationViewBuilder::VIEW_KEY_STEP_KEY => static::STEP_KEY_UNDECLARED,
            ImportJobConfigurationViewBuilder::VIEW_KEY_STEP_NAME => '',
            ImportJobConfigurationViewBuilder::VIEW_KEY_CONFIGURATIONS => [[
                ImportJobConfigurationViewBuilder::VIEW_KEY_STEP_NAME => '',
                ImportJobConfigurationViewBuilder::VIEW_KEY_CONFIGURATION_NAME => sprintf('%s.%s', static::STEP_KEY_UNDECLARED, static::CONFIGURATION_KEY_UNDECLARED),
                ImportJobConfigurationViewBuilder::VIEW_KEY_VALUE => static::VALUE_UNDECLARED,
                ImportJobConfigurationViewBuilder::VIEW_KEY_LABEL => null,
                ImportJobConfigurationViewBuilder::VIEW_KEY_DESCRIPTION => null,
            ]],
        ]], $sectionViews);
    }

    public function testBuildShowsTheLabelsOfTheStoredMultiselectOptions(): void
    {
        // Arrange
        $storedValues = [DemoMultiselectConfigurationImportStep::OPTION_VALUE_SECOND, DemoMultiselectConfigurationImportStep::OPTION_VALUE_FIRST];
        $importJobTransfer = $this->createImportJobTransfer([
            DemoMultiselectConfigurationImportStep::STEP_KEY => [DemoMultiselectConfigurationImportStep::CONFIGURATION_KEY => $storedValues],
        ]);

        // Act
        $configurationViews = $this->createImportJobConfigurationViewBuilder([new DemoMultiselectConfigurationImportStep()])->build($importJobTransfer);

        // Assert
        $this->assertCount(1, $configurationViews);
        $this->assertSame('second-role, first-role', $configurationViews[0][ImportJobConfigurationViewBuilder::VIEW_KEY_VALUE]);
        $this->assertSame('Second role, First role', $configurationViews[0][ImportJobConfigurationViewBuilder::VIEW_KEY_LABEL]);
    }

    public function testBuildMarksAStoredMultiselectValueThatMatchesNoOptionAsNoLongerAvailable(): void
    {
        // Arrange
        $storedValues = [DemoMultiselectConfigurationImportStep::OPTION_VALUE_FIRST, static::VALUE_NOT_AN_OPTION];
        $importJobTransfer = $this->createImportJobTransfer([
            DemoMultiselectConfigurationImportStep::STEP_KEY => [DemoMultiselectConfigurationImportStep::CONFIGURATION_KEY => $storedValues],
        ]);

        // Act
        $configurationViews = $this->createImportJobConfigurationViewBuilder([new DemoMultiselectConfigurationImportStep()])->build($importJobTransfer);

        // Assert
        $this->assertSame('First role, not-an-option (no longer available)', $configurationViews[0][ImportJobConfigurationViewBuilder::VIEW_KEY_LABEL]);
    }

    public function testBuildShowsNoneForAStoredEmptyMultiselectValue(): void
    {
        // Arrange
        $importJobTransfer = $this->createImportJobTransfer([
            DemoMultiselectConfigurationImportStep::STEP_KEY => [DemoMultiselectConfigurationImportStep::CONFIGURATION_KEY => []],
        ]);

        // Act
        $configurationViews = $this->createImportJobConfigurationViewBuilder([new DemoMultiselectConfigurationImportStep(false)])->build($importJobTransfer);

        // Assert
        $this->assertSame('', $configurationViews[0][ImportJobConfigurationViewBuilder::VIEW_KEY_VALUE]);
        $this->assertSame('None', $configurationViews[0][ImportJobConfigurationViewBuilder::VIEW_KEY_LABEL]);
    }

    public function testBuildShowsADisabledMultiselectOptionFirstAndOnceWhetherItIsStoredOrNot(): void
    {
        // Arrange
        $storedValues = [DemoMultiselectConfigurationImportStep::OPTION_VALUE_SECOND, DemoMultiselectConfigurationImportStep::OPTION_VALUE_DISABLED];
        $importJobTransfer = $this->createImportJobTransfer([
            DemoMultiselectConfigurationImportStep::STEP_KEY => [DemoMultiselectConfigurationImportStep::CONFIGURATION_KEY => $storedValues],
        ]);
        $emptyImportJobTransfer = $this->createImportJobTransfer([
            DemoMultiselectConfigurationImportStep::STEP_KEY => [DemoMultiselectConfigurationImportStep::CONFIGURATION_KEY => []],
        ]);
        $importJobConfigurationViewBuilder = $this->createImportJobConfigurationViewBuilder([new DemoMultiselectConfigurationImportStep(false, true)]);

        // Act
        $configurationViews = $importJobConfigurationViewBuilder->build($importJobTransfer);
        $emptyConfigurationViews = $importJobConfigurationViewBuilder->build($emptyImportJobTransfer);

        // Assert
        $this->assertSame('Disabled role, Second role', $configurationViews[0][ImportJobConfigurationViewBuilder::VIEW_KEY_LABEL]);
        $this->assertSame('Disabled role', $emptyConfigurationViews[0][ImportJobConfigurationViewBuilder::VIEW_KEY_LABEL]);
    }

    protected function createConfigurableImportJobConfigurationViewBuilder(): ImportJobConfigurationViewBuilderInterface
    {
        return $this->createImportJobConfigurationViewBuilder([new DemoFormatConfigurationImportStep()]);
    }

    /**
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface> $importSteps
     */
    protected function createImportJobConfigurationViewBuilder(array $importSteps): ImportJobConfigurationViewBuilderInterface
    {
        $this->tester->setDependency(
            DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA,
            [new DemoCsvImportSchemaPlugin($importSteps)],
        );

        return (new DataExchangeCommunicationFactory())->createImportJobConfigurationViewBuilder();
    }

    /**
     * @param array<string, mixed> $importJobConfiguration
     */
    protected function createImportJobTransfer(array $importJobConfiguration): ImportJobTransfer
    {
        return (new ImportJobTransfer())
            ->setType(DemoCsvImportSchemaPlugin::TYPE)
            ->setConfiguration($importJobConfiguration);
    }
}
