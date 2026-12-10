<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Business\ImportJobRun\Mapper;

use Codeception\Test\Unit;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Mapper\CsvHeaderMapper;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface;
use SprykerTest\Zed\DataExchange\Plugin\DemoColumnPlaceholderProvider;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group DataExchange
 * @group Business
 * @group ImportJobRun
 * @group Mapper
 * @group CsvHeaderMapperTest
 * Add your own group annotations below this line
 */
class CsvHeaderMapperTest extends Unit
{
    /**
     * @var array<int, array<string, string>>
     */
    protected const array SCHEMA = [
        ['property_name_in_file' => 'Abstract SKU', 'system_property_name' => 'abstract_sku'],
        ['property_name_in_file' => 'Name ({locale})', 'system_property_name' => 'name.{locale}'],
        ['property_name_in_file' => 'Price {price_type} ({store}/{currency})', 'system_property_name' => 'price.{price_type}.{store}.{currency}'],
    ];

    public function testMapsExactAndPlaceholderHeadersToSystemNamesAndExposesTheUnknownOnes(): void
    {
        // Arrange
        $mapper = new CsvHeaderMapper();
        $schemaPlugin = $this->createConfiguredMock(ImportSchemaPluginInterface::class, [
            'getSchema' => static::SCHEMA,
            'getPlaceholderProvider' => new DemoColumnPlaceholderProvider(['locale' => ['de_DE'], 'store' => ['DE']]),
        ]);

        // Act
        $importCsvHeaderMapTransfer = $mapper->mapColumns($schemaPlugin, ['Abstract SKU', 'Name (de-DE)', 'Price DEFAULT (DE/EUR)', 'Unknown']);
        $row = $mapper->mapRow(
            ['Abstract SKU' => 'sku-1', 'Name (de-DE)' => 'Name', 'Price DEFAULT (DE/EUR)' => '10', 'Unknown' => 'x'],
            $importCsvHeaderMapTransfer,
        );

        // Assert
        $this->assertSame(['abstract_sku' => 'sku-1', 'name.de_de' => 'Name', 'price.default.de.eur' => '10'], $row);
        $this->assertSame(
            ['abstract_sku' => 'Abstract SKU', 'name.de_de' => 'Name (de-DE)', 'price.default.de.eur' => 'Price DEFAULT (DE/EUR)'],
            $importCsvHeaderMapTransfer->getPropertyNamesInFile(),
        );
        $this->assertSame(['Unknown'], $importCsvHeaderMapTransfer->getUnknownColumns(), 'An unknown header is not mapped and reported');
        $this->assertSame(
            [
                'Name (de-DE)' => ['locale' => 'de-DE'],
                'Price DEFAULT (DE/EUR)' => ['price_type' => 'DEFAULT', 'store' => 'DE', 'currency' => 'EUR'],
            ],
            $importCsvHeaderMapTransfer->getPlaceholderValues(),
            'The placeholder values are reported as written in the file',
        );
        $this->assertSame(
            [
                'Name (de-DE)' => ['locale' => 'de_de'],
                'Price DEFAULT (DE/EUR)' => ['price_type' => 'default', 'store' => 'de', 'currency' => 'eur'],
            ],
            $importCsvHeaderMapTransfer->getSystemPlaceholderValues(),
        );
        $this->assertSame(['locale' => ['de_de'], 'store' => ['de']], $importCsvHeaderMapTransfer->getAllowedPlaceholderValues());
    }
}
