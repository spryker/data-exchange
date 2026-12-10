<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Plugin;

use Generated\Shared\Transfer\ExportStepRequestTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportStepInterface;

/**
 * Fills every `name.<locale>` column with `<sku>-<locale>` so an export test can assert the step ran.
 */
class DemoExportStep implements ExportStepInterface
{
    /**
     * {@inheritDoc}
     */
    public function exportRows(ExportStepRequestTransfer $exportStepRequestTransfer): array
    {
        $rows = $exportStepRequestTransfer->getRows();
        $columns = $exportStepRequestTransfer->getColumns();

        foreach ($rows as $index => $row) {
            foreach ($columns as $column) {
                if (!str_starts_with($column, 'name.')) {
                    continue;
                }

                $rows[$index][$column] = sprintf('%s-%s', $row['sku'] ?? '', substr($column, strlen('name.')));
            }
        }

        return $rows;
    }
}
