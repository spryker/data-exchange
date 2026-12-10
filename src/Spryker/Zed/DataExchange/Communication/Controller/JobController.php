<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Controller;

use Generated\Shared\Transfer\ImportJobCollectionRequestTransfer;
use Spryker\Zed\DataExchange\Communication\Form\ImportJobForm;
use Spryker\Zed\Kernel\Communication\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * @method \Spryker\Zed\DataExchange\Communication\DataExchangeCommunicationFactory getFactory()
 * @method \Spryker\Zed\DataExchange\Business\DataExchangeFacade getFacade()
 */
class JobController extends AbstractController
{
    public const string PARAM_TYPE = 'type';

    protected const string PARAM_ID_IMPORT_JOB = 'idImportJob';

    protected const string ROUTE_JOB_INDEX = '/data-exchange/job/index';

    protected const string ERROR_MESSAGE_IMPORT_JOB_DOES_NOT_EXIST = 'Import job with ID %id% does not exist.';

    protected const string ERROR_MESSAGE_PARAMETER_ID = '%id%';

    /**
     * @return array<string, mixed>
     */
    public function indexAction(): array
    {
        $table = $this->getFactory()->createImportJobTable();

        return $this->viewResponse(['table' => $table->render()]);
    }

    public function tableAction(): JsonResponse
    {
        $table = $this->getFactory()->createImportJobTable();

        return $this->jsonResponse($table->fetchData());
    }

    /**
     * @return \Symfony\Component\HttpFoundation\Response|array<string, mixed>
     */
    public function createAction(Request $request): array|Response
    {
        $form = $this->getFactory()->createImportJobForm();
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->viewResponse($this->getCreateViewData($form));
        }

        $importJobTransfer = $form->getData();

        $importJobCollectionRequestTransfer = (new ImportJobCollectionRequestTransfer())
            ->addImportJob($importJobTransfer)
            ->setIsTransactional(true);

        $importJobCollectionResponseTransfer = $this->getFacade()->createImportJobCollection($importJobCollectionRequestTransfer);

        if ($importJobCollectionResponseTransfer->getErrors()->count() > 0) {
            foreach ($importJobCollectionResponseTransfer->getErrors() as $errorTransfer) {
                $this->addErrorMessage($errorTransfer->getMessageOrFail());
            }

            return $this->viewResponse($this->getCreateViewData($form));
        }

        $this->addSuccessMessage('Import job "%name%" created successfully.', ['%name%' => $importJobTransfer->getName()]);

        return $this->redirectResponse(static::ROUTE_JOB_INDEX);
    }

    /**
     * @return \Symfony\Component\HttpFoundation\RedirectResponse|array<string, mixed>
     */
    public function viewAction(Request $request): array|RedirectResponse
    {
        if (!$request->query->has(static::PARAM_ID_IMPORT_JOB)) {
            return $this->redirectResponse(static::ROUTE_JOB_INDEX);
        }

        $idImportJob = $this->castId($request->query->get(static::PARAM_ID_IMPORT_JOB));
        $importJobTransfer = $this->getFactory()->createImportJobReader()->findImportJobById($idImportJob);

        if ($importJobTransfer === null) {
            $this->addErrorMessage(static::ERROR_MESSAGE_IMPORT_JOB_DOES_NOT_EXIST, [
                static::ERROR_MESSAGE_PARAMETER_ID => $idImportJob,
            ]);

            return $this->redirectResponse(static::ROUTE_JOB_INDEX);
        }

        return $this->viewResponse([
            'importJob' => $importJobTransfer,
            'configurationSections' => $this->getFactory()->createImportJobConfigurationViewBuilder()->buildSections($importJobTransfer),
            'runTable' => $this->getFactory()->createImportJobRunTable($idImportJob)->render(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function configurationAction(Request $request): array
    {
        $importType = (string)$request->query->get(static::PARAM_TYPE);

        return $this->viewResponse([
            'configurationFormView' => $this->getFactory()->createImportJobForm($importType)->createView()[ImportJobForm::FIELD_CONFIGURATION],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getCreateViewData(FormInterface $form): array
    {
        return [
            'form' => $form->createView(),
            'importJobFormTabs' => $this->getFactory()->createImportJobFormTabs($form)->createView(),
        ];
    }
}
