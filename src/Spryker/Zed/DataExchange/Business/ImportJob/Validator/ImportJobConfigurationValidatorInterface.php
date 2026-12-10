<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJob\Validator;

use Generated\Shared\Transfer\ImportJobTransfer;

interface ImportJobConfigurationValidatorInterface
{
    public const string CONFIGURATION_IDENTIFIER_FORMAT = '%s.%s';

    /**
     * @return array<\Generated\Shared\Transfer\ErrorTransfer>
     */
    public function validate(ImportJobTransfer $importJobTransfer, bool $isMissingRequiredConfigurationAllowed = false): array;
}
