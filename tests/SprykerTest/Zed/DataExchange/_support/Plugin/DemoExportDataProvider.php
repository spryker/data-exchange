<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Plugin;

use Generated\Shared\Transfer\ExportDataProviderRequestTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportDataProviderInterface;

class DemoExportDataProvider implements ExportDataProviderInterface
{
    /**
     * @param array<int, array<string, string>> $rows Rows keyed by cursor id, each one a column => value map.
     */
    public function __construct(protected array $rows = [])
    {
    }

    /**
     * {@inheritDoc}
     */
    public function getBatch(ExportDataProviderRequestTransfer $exportDataProviderRequestTransfer): array
    {
        $batch = [];

        foreach ($this->rows as $cursorId => $row) {
            if ($cursorId <= $exportDataProviderRequestTransfer->getCursorOrFail()) {
                continue;
            }

            $batch[] = [static::INTERNAL_COLUMN_CURSOR_ID => (string)$cursorId] + $row;

            if (count($batch) === $exportDataProviderRequestTransfer->getLimitOrFail()) {
                break;
            }
        }

        return $batch;
    }
}
