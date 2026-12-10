<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Builder;

use Generated\Shared\Transfer\ImportJobTransfer;

interface ImportJobConfigurationViewBuilderInterface
{
    /**
     * @return array<int, array<string, string|null>>
     */
    public function build(ImportJobTransfer $importJobTransfer): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildSections(ImportJobTransfer $importJobTransfer): array;
}
