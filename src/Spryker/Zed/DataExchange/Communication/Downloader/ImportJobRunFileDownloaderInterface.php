<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Downloader;

use Generated\Shared\Transfer\ImportJobRunFileInfoTransfer;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface ImportJobRunFileDownloaderInterface
{
    public function createFileDownloadResponse(ImportJobRunFileInfoTransfer $importJobRunFileInfoTransfer): StreamedResponse;
}
