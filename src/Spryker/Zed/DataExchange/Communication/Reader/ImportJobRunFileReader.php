<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Reader;

use Generated\Shared\Transfer\FileSystemQueryTransfer;
use Generated\Shared\Transfer\FileSystemStreamTransfer;
use Generated\Shared\Transfer\ImportJobRunFileInfoTransfer;
use Generated\Shared\Transfer\ImportJobRunTransfer;
use Spryker\Service\FileSystem\FileSystemServiceInterface;
use Spryker\Service\FileSystemExtension\Dependency\Exception\FileSystemReadException;
use Spryker\Shared\Log\LoggerTrait;
use Spryker\Zed\DataExchange\DataExchangeConfig;

class ImportJobRunFileReader implements ImportJobRunFileReaderInterface
{
    use LoggerTrait;

    protected const string ERROR_MESSAGE_FILE_SYSTEM_NOT_READABLE = 'The file system of the original file of import run %d could not be read.';

    protected const string LOG_CONTEXT_KEY_EXCEPTION = 'exception';

    protected const string LOG_CONTEXT_KEY_FILE_SYSTEM_NAME = 'fileSystemName';

    protected const string LOG_CONTEXT_KEY_STORED_PATH = 'storedPath';

    public function __construct(
        protected FileSystemServiceInterface $fileSystemService,
        protected DataExchangeConfig $config,
    ) {
    }

    public function getStoredFileStatus(ImportJobRunTransfer $importJobRunTransfer): string
    {
        $importJobRunFileInfoTransfer = $importJobRunTransfer->getFileInfo();

        if ($importJobRunFileInfoTransfer === null || !$importJobRunFileInfoTransfer->getStoredPath()) {
            return static::STORED_FILE_STATUS_NOT_STORED;
        }

        try {
            $isStored = $this->fileSystemService->has(
                (new FileSystemQueryTransfer())
                    ->setFileSystemName($this->getFileSystemName($importJobRunFileInfoTransfer))
                    ->setPath($importJobRunFileInfoTransfer->getStoredPathOrFail()),
            );
        } catch (FileSystemReadException $fileSystemReadException) {
            $this->logUnreadableFileSystem($importJobRunTransfer, $importJobRunFileInfoTransfer, $fileSystemReadException);

            return static::STORED_FILE_STATUS_UNREADABLE;
        }

        return $isStored ? static::STORED_FILE_STATUS_AVAILABLE : static::STORED_FILE_STATUS_DELETED;
    }

    /**
     * @return resource
     */
    public function readStoredFile(ImportJobRunFileInfoTransfer $importJobRunFileInfoTransfer)
    {
        return $this->fileSystemService->readStream(
            (new FileSystemStreamTransfer())
                ->setFileSystemName($this->getFileSystemName($importJobRunFileInfoTransfer))
                ->setPath($importJobRunFileInfoTransfer->getStoredPathOrFail()),
        );
    }

    protected function getFileSystemName(ImportJobRunFileInfoTransfer $importJobRunFileInfoTransfer): string
    {
        return $importJobRunFileInfoTransfer->getFileSystemName() ?? $this->config->getImportFileSystemName();
    }

    protected function logUnreadableFileSystem(
        ImportJobRunTransfer $importJobRunTransfer,
        ImportJobRunFileInfoTransfer $importJobRunFileInfoTransfer,
        FileSystemReadException $fileSystemReadException
    ): void {
        $this->getLogger()->error(
            sprintf(static::ERROR_MESSAGE_FILE_SYSTEM_NOT_READABLE, $importJobRunTransfer->getIdImportJobRun()),
            [
                static::LOG_CONTEXT_KEY_FILE_SYSTEM_NAME => $this->getFileSystemName($importJobRunFileInfoTransfer),
                static::LOG_CONTEXT_KEY_STORED_PATH => $importJobRunFileInfoTransfer->getStoredPath(),
                static::LOG_CONTEXT_KEY_EXCEPTION => $fileSystemReadException,
            ],
        );
    }
}
