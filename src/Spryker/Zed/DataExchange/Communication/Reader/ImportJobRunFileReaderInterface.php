<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Reader;

use Generated\Shared\Transfer\ImportJobRunFileInfoTransfer;
use Generated\Shared\Transfer\ImportJobRunTransfer;

interface ImportJobRunFileReaderInterface
{
    public const string STORED_FILE_STATUS_AVAILABLE = 'available';

    public const string STORED_FILE_STATUS_DELETED = 'deleted';

    public const string STORED_FILE_STATUS_NOT_STORED = 'not-stored';

    public const string STORED_FILE_STATUS_UNREADABLE = 'unreadable';

    public function getStoredFileStatus(ImportJobRunTransfer $importJobRunTransfer): string;

    /**
     * @return resource
     */
    public function readStoredFile(ImportJobRunFileInfoTransfer $importJobRunFileInfoTransfer);
}
