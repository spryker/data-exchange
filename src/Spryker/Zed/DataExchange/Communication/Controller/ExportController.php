<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Controller;

use Generated\Shared\Transfer\ImportJobConditionsTransfer;
use Generated\Shared\Transfer\ImportJobCriteriaTransfer;
use Generated\Shared\Transfer\ImportJobExportResultTransfer;
use Spryker\Service\FileSystemExtension\Dependency\Exception\FileSystemStreamException;
use Spryker\Shared\Log\LoggerTrait;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * @method \Spryker\Zed\DataExchange\Communication\DataExchangeCommunicationFactory getFactory()
 * @method \Spryker\Zed\DataExchange\Business\DataExchangeFacade getFacade()
 */
class ExportController extends AbstractImportJobController
{
    use LoggerTrait;

    protected const string ROUTE_EXPORT_INDEX = '/data-exchange/export';

    protected const string ERROR_MESSAGE_EXPORT_FILE_NOT_READABLE = 'The export file could not be read. Please check the file system configuration.';

    protected const string LOG_MESSAGE_EXPORT_FILE_NOT_READABLE = 'The export file "%s" could not be read: %s';

    /**
     * @return array<string, mixed>
     */
    public function indexAction(): array
    {
        $importJobCollection = $this->getFacade()->getImportJobCollection(new ImportJobCriteriaTransfer());

        return $this->viewResponse([
            'importJobs' => $importJobCollection->getImportJobs(),
        ]);
    }

    public function downloadAction(Request $request): Response
    {
        $importJobReference = $this->resolveImportJobByRequest($request)->getReferenceOrFail();

        $criteria = (new ImportJobCriteriaTransfer())
            ->setImportJobConditions(
                (new ImportJobConditionsTransfer())->addReference($importJobReference),
            )
            ->setIsWithData(true);

        $exportResult = $this->getFacade()->exportData($criteria);

        if ($exportResult->getIsSuccessful() !== true) {
            return $this->redirectToExportIndexWithErrors($exportResult);
        }

        $fileInfo = $exportResult->getFileInfoOrFail();

        try {
            return $this->getFactory()->createImportJobRunFileDownloader()->createFileDownloadResponse($fileInfo);
        } catch (FileSystemStreamException $fileSystemStreamException) {
            $this->getLogger()->error(
                sprintf(static::LOG_MESSAGE_EXPORT_FILE_NOT_READABLE, $fileInfo->getStoredPathOrFail(), $fileSystemStreamException->getMessage()),
                ['exception' => $fileSystemStreamException],
            );
            $this->addErrorMessage(static::ERROR_MESSAGE_EXPORT_FILE_NOT_READABLE);

            return $this->redirectResponse(static::ROUTE_EXPORT_INDEX);
        }
    }

    protected function redirectToExportIndexWithErrors(ImportJobExportResultTransfer $importJobExportResultTransfer): RedirectResponse
    {
        foreach ($importJobExportResultTransfer->getErrors() as $errorTransfer) {
            $this->addErrorMessage($errorTransfer->getMessageOrFail());
        }

        return $this->redirectResponse(static::ROUTE_EXPORT_INDEX);
    }
}
