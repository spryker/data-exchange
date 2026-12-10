<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\DataImport\DataSet;

interface ImportJobDataSetInterface
{
    public const string COLUMN_REFERENCE = 'reference';

    public const string COLUMN_TYPE = 'type';

    public const string COLUMN_NAME = 'name';

    public const string COLUMN_DESCRIPTION = 'description';

    public const string COLUMN_DEFINITION = 'definition';

    public const string COLUMN_CONFIGURATION = 'configuration';
}
