<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\Export\ColumnResolver;

interface ExportColumnResolverInterface
{
    /**
     * Expands schema pattern definitions into concrete column names
     * using actual system placeholder values.
     *
     * @param array<int, array<string, mixed>> $schema
     * @param array<string, array<string>> $placeholderValues Maps placeholder names to their possible values.
     *
     * @return array<string>
     */
    public function resolveColumnHeaders(array $schema, array $placeholderValues): array;
}
