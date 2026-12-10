<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJobRun\Mapper;

use Generated\Shared\Transfer\ImportCsvHeaderMapTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface;

interface CsvHeaderMapperInterface
{
    public const string PATTERN_RULE_KEY_REGEX = 'regex';

    public const string PATTERN_RULE_KEY_PLACEHOLDERS = 'placeholders';

    public const string PATTERN_RULE_KEY_SYSTEM_TEMPLATE = 'systemTemplate';

    /**
     * @param array<string> $fileHeaders
     */
    public function mapColumns(ImportSchemaPluginInterface $schemaPlugin, array $fileHeaders): ImportCsvHeaderMapTransfer;

    /**
     * @param array<string, string> $row
     *
     * @return array<string, string>
     */
    public function mapRow(array $row, ImportCsvHeaderMapTransfer $importCsvHeaderMapTransfer): array;
}
