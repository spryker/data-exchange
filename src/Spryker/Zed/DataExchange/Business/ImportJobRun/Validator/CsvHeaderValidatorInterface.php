<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJobRun\Validator;

use Generated\Shared\Transfer\ImportCsvHeaderMapTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface;

interface CsvHeaderValidatorInterface
{
    /**
     * @param array<string> $headers
     *
     * @return array<string>
     */
    public function validateHeaders(array $headers, ImportCsvHeaderMapTransfer $importCsvHeaderMapTransfer, ImportSchemaPluginInterface $schemaPlugin): array;
}
