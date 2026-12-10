<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Downloader;

use Generated\Shared\Transfer\ImportJobRunFileInfoTransfer;
use Spryker\Shared\Log\LoggerTrait;
use Spryker\Zed\DataExchange\Communication\Builder\ContentDispositionBuilderInterface;
use Spryker\Zed\DataExchange\Communication\Reader\ImportJobRunFileReaderInterface;
use Spryker\Zed\DataExchange\DataExchangeConfig;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportJobRunFileDownloader implements ImportJobRunFileDownloaderInterface
{
    use LoggerTrait;

    protected const string HEADER_CONTENT_TYPE = 'Content-Type';

    protected const string HEADER_CONTENT_DISPOSITION = 'Content-Disposition';

    protected const string HEADER_CONTENT_TYPE_OPTIONS = 'X-Content-Type-Options';

    protected const string HEADER_VALUE_NO_SNIFF = 'nosniff';

    protected const string ERROR_MESSAGE_FILE_NOT_READ_COMPLETELY = 'The file "%s" could not be read completely. The download ended after %d bytes.';

    public function __construct(
        protected ImportJobRunFileReaderInterface $importJobRunFileReader,
        protected ContentDispositionBuilderInterface $contentDispositionBuilder,
        protected DataExchangeConfig $config,
    ) {
    }

    public function createFileDownloadResponse(ImportJobRunFileInfoTransfer $importJobRunFileInfoTransfer): StreamedResponse
    {
        $stream = $this->importJobRunFileReader->readStoredFile($importJobRunFileInfoTransfer);

        $response = new StreamedResponse(function () use ($stream, $importJobRunFileInfoTransfer): void {
            $this->sendInChunks($stream, $importJobRunFileInfoTransfer);
        });

        $response->headers->set(
            static::HEADER_CONTENT_TYPE,
            $importJobRunFileInfoTransfer->getContentType() ?? $this->config->getImportDefaultContentType(),
        );
        $response->headers->set(
            static::HEADER_CONTENT_DISPOSITION,
            $this->contentDispositionBuilder->buildAttachmentDisposition($importJobRunFileInfoTransfer->getOriginalFileNameOrFail()),
        );
        $response->headers->set(static::HEADER_CONTENT_TYPE_OPTIONS, static::HEADER_VALUE_NO_SNIFF);

        return $response;
    }

    /**
     * @param resource $stream
     */
    protected function sendInChunks($stream, ImportJobRunFileInfoTransfer $importJobRunFileInfoTransfer): void
    {
        $chunkSize = max(1, $this->config->getImportFileDownloadChunkSize());
        $sentBytes = 0;

        while (!feof($stream)) {
            $chunk = fread($stream, $chunkSize);

            if ($chunk === false) {
                $this->logIncompleteDownload($importJobRunFileInfoTransfer, $sentBytes);

                break;
            }

            echo $chunk;
            flush();

            $sentBytes += strlen($chunk);
        }

        fclose($stream);
    }

    protected function logIncompleteDownload(ImportJobRunFileInfoTransfer $importJobRunFileInfoTransfer, int $sentBytes): void
    {
        $this->getLogger()->error(sprintf(static::ERROR_MESSAGE_FILE_NOT_READ_COMPLETELY, $importJobRunFileInfoTransfer->getStoredPath(), $sentBytes));
    }
}
