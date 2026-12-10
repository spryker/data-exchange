<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Business\ImportJob\Validator;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ErrorTransfer;
use Generated\Shared\Transfer\ImportJobTransfer;
use Spryker\Zed\DataExchange\DataExchangeDependencyProvider;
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
 * @group ImportJob
 * @group Validator
 * @group ImportJobConfigurationValidatorTest
 * Add your own group annotations below this line
 */
class ImportJobConfigurationValidatorTest extends Unit
{
    protected const string URL_OPTIONS = '/demo/suggest';

    protected const string STEP_KEY_SECOND = 'demo_second';

    protected DataExchangeBusinessTester $tester;

    public function testAcceptsAValueThatIsOneOfTheOptions(): void
    {
        // Act
        $errorTransfers = $this->validate(
            [DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND]],
            new DemoFormatConfigurationImportStep(),
        );

        // Assert
        $this->assertSame([], $errorTransfers);
    }

    public function testReportsAnUnknownConfigurationKey(): void
    {
        // Act
        $errorTransfers = $this->validate(
            [DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST, 'unknown_key' => 'x']],
            new DemoFormatConfigurationImportStep(),
        );

        // Assert
        $this->assertSame(
            ['Configuration "demo.unknown_key" does not exist for this job type.'],
            $this->toMessages($errorTransfers),
        );
    }

    public function testValidatesTheSameConfigurationKeyOfTwoStepsIndependently(): void
    {
        // Act
        $errorTransfers = $this->validate(
            [
                DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND],
                static::STEP_KEY_SECOND => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => 'third'],
            ],
            new DemoFormatConfigurationImportStep(),
            new DemoFormatConfigurationImportStep(static::STEP_KEY_SECOND),
        );

        // Assert
        $this->assertSame(['Value "third" is not allowed for configuration "demo_second.demo_format".'], $this->toMessages($errorTransfers));
    }

    public function testReportsAnUnknownStepKey(): void
    {
        // Act
        $errorTransfers = $this->validate(
            [
                DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST],
                static::STEP_KEY_SECOND => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST],
            ],
            new DemoFormatConfigurationImportStep(),
        );

        // Assert
        $this->assertSame(['Step "demo_second" has no configuration for this job type.'], $this->toMessages($errorTransfers));
    }

    public function testReportsAStepValueThatIsNotAnObject(): void
    {
        // Act
        $errorTransfers = $this->validate(
            [DemoFormatConfigurationImportStep::STEP_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST],
            new DemoFormatConfigurationImportStep(isConfigurationRequired: false),
        );

        // Assert
        $this->assertSame(['Configuration of step "demo" must be an object.'], $this->toMessages($errorTransfers));
    }

    /**
     * @dataProvider notAllowedValueDataProvider
     */
    public function testReportsAValueThatIsNotAllowed(
        mixed $configurationValue,
        DemoFormatConfigurationImportStep $demoFormatConfigurationImportStep,
        string $expectedMessage
    ): void {
        // Act
        $errorTransfers = $this->validate([DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => $configurationValue]], $demoFormatConfigurationImportStep);

        // Assert
        $this->assertSame([$expectedMessage], $this->toMessages($errorTransfers));
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function notAllowedValueDataProvider(): array
    {
        return [
            'radio value outside the options' => ['third', new DemoFormatConfigurationImportStep(), 'Value "third" is not allowed for configuration "demo.demo_format".'],
            'non-string radio value' => [['first'], new DemoFormatConfigurationImportStep(), 'Value "array" is not allowed for configuration "demo.demo_format".'],
            'non-string autocomplete value' => [42, new DemoFormatConfigurationImportStep(optionsDataSourceUrl: static::URL_OPTIONS), 'Value "42" is not allowed for configuration "demo.demo_format".'],
        ];
    }

    public function testAcceptsAnyValueForAnAutocompleteConfigurationWithoutOptions(): void
    {
        // Act
        $errorTransfers = $this->validate(
            [DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => 'value-found-by-search']],
            new DemoFormatConfigurationImportStep(optionsDataSourceUrl: static::URL_OPTIONS),
        );

        // Assert
        $this->assertSame([], $errorTransfers);
    }

    public function testAllowsAMissingOptionalConfiguration(): void
    {
        // Act
        $errorTransfers = $this->validate([], new DemoFormatConfigurationImportStep(isConfigurationRequired: false));

        // Assert
        $this->assertSame([], $errorTransfers);
    }

    /**
     * @param array<string, mixed> $importJobConfiguration
     *
     * @return array<\Generated\Shared\Transfer\ErrorTransfer>
     */
    protected function validate(array $importJobConfiguration, DemoFormatConfigurationImportStep ...$demoFormatConfigurationImportSteps): array
    {
        $this->tester->setDependency(
            DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA,
            [new DemoCsvImportSchemaPlugin($demoFormatConfigurationImportSteps)],
        );
        $importJobTransfer = (new ImportJobTransfer())
            ->setType(DemoCsvImportSchemaPlugin::TYPE)
            ->setConfiguration($importJobConfiguration);

        return $this->tester->getFactory()->createImportJobConfigurationValidator()->validate($importJobTransfer);
    }

    /**
     * @param array<\Generated\Shared\Transfer\ErrorTransfer> $errorTransfers
     *
     * @return array<string|null>
     */
    protected function toMessages(array $errorTransfers): array
    {
        return array_map(
            static fn (ErrorTransfer $errorTransfer): ?string => $errorTransfer->getMessage(),
            $errorTransfers,
        );
    }
}
