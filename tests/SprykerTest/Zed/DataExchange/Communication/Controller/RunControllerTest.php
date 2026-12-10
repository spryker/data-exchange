<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Communication\Controller;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportJobRunFileInfoTransfer;
use Generated\Shared\Transfer\ImportJobRunTransfer;
use Generated\Shared\Transfer\ImportJobTransfer;
use Spryker\Zed\DataExchange\Communication\Builder\ImportJobConfigurationViewBuilder;
use Spryker\Zed\DataExchange\Communication\Controller\RunController;
use Spryker\Zed\DataExchange\Communication\DataExchangeCommunicationFactory;
use Spryker\Zed\DataExchange\DataExchangeDependencyProvider;
use SprykerTest\Shared\DataExchange\Helper\ImportJobHelper;
use SprykerTest\Zed\DataExchange\DataExchangeCommunicationTester;
use SprykerTest\Zed\DataExchange\Plugin\DemoCsvImportSchemaPlugin;
use SprykerTest\Zed\DataExchange\Plugin\DemoFormatConfigurationImportStep;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group DataExchange
 * @group Communication
 * @group Controller
 * @group RunControllerTest
 * Add your own group annotations below this line
 */
class RunControllerTest extends Unit
{
    protected const string PARAM_ID_IMPORT_JOB_RUN = 'idImportJobRun';

    protected const int ID_IMPORT_JOB_RUN_UNKNOWN = 999999999;

    protected const string URL_JOB_VIEW_FORMAT = '/data-exchange/job/view?idImportJob=%d';

    protected const string URL_RUN_DETAIL_FORMAT = '/data-exchange/run/detail?idImportJobRun=%d';

    protected const string ERROR_MESSAGE_IMPORT_JOB_RUN_DOES_NOT_EXIST_FORMAT = 'Import run with ID %d does not exist.';

    protected const string ERROR_MESSAGE_ORIGINAL_FILE_NOT_AVAILABLE_FORMAT = 'The original file of import run %d is no longer available.';

    protected const string ERROR_MESSAGE_ORIGINAL_FILE_NOT_READABLE_FORMAT = 'The original file of import run %d could not be read. Try again later.';

    protected const string HEADER_CONTENT_DISPOSITION = 'Content-Disposition';

    protected const string VIEW_KEY_IS_ORIGINAL_FILE_AVAILABLE = 'isOriginalFileAvailable';

    protected const string VIEW_KEY_IS_ORIGINAL_FILE_DELETED = 'isOriginalFileDeleted';

    protected const string FILE_SYSTEM_NAME_NOT_CONFIGURED = 'data-exchange-imports-not-configured';

    protected const string STORED_PATH = 'demo-csv/prices_2026-12-02_10-15-30-123.csv';

    protected const string STORED_FILE_CONTENT = "\u{FEFF}SKU;Preis\r\nabc-1;12,50 €\r\n";

    protected const string ORIGINAL_FILE_NAME = 'prices.csv';

    protected const string ORIGINAL_FILE_NAME_NON_ASCII = 'Preise Größe.csv';

    protected const string CONTENT_DISPOSITION_ATTACHMENT = 'attachment; filename=prices.csv';

    protected const string CONTENT_DISPOSITION_ATTACHMENT_NON_ASCII = "attachment; filename=\"Preise Gr__e.csv\"; filename*=utf-8''Preise%20Gr%C3%B6%C3%9Fe.csv";

    protected DataExchangeCommunicationTester $tester;

    public function testErrorsActionReturnsTheRunErrorsWhenTheRunExists(): void
    {
        // Arrange
        $idImportJobRun = $this->haveImportJobRun()->getIdImportJobRunOrFail();

        // Act
        $viewData = (new RunController())->errorsAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertSame($idImportJobRun, $viewData['idImportJobRun']);
    }

    public function testErrorsActionReturnsNoErrorsWhenTheRunDoesNotExist(): void
    {
        // Act
        $viewData = (new RunController())->errorsAction($this->createRequest(static::ID_IMPORT_JOB_RUN_UNKNOWN));

        // Assert
        $this->assertCount(0, $viewData['errors']);
    }

    public function testDownloadErrorsActionReturnsACsvFileWhenTheRunExists(): void
    {
        // Arrange
        $idImportJobRun = $this->haveImportJobRun()->getIdImportJobRunOrFail();

        // Act
        $response = (new RunController())->downloadErrorsAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertSame('text/csv', $response->headers->get('Content-Type'));
    }

    public function testDownloadErrorsActionWritesAllErrorsWhenThereAreMoreErrorsThanTheBatchSize(): void
    {
        // Arrange
        $dataExchangeCommunicationFactory = new DataExchangeCommunicationFactory();
        $dataExchangeCommunicationFactory->setConfig($this->tester->mockConfigMethod('getImportErrorExportBatchSize', 2));
        $idImportJobRun = $this->haveImportJobRun()->getIdImportJobRunOrFail();

        foreach ([1, 2, 3, 4, 5] as $csvRowNumber) {
            $this->tester->haveImportJobRunError($idImportJobRun, [
                'csvRowNumber' => $csvRowNumber,
                'errorMessage' => 'Error on row ' . $csvRowNumber,
            ]);
        }

        // Act
        $response = $this->createRunController($dataExchangeCommunicationFactory)->downloadErrorsAction($this->createRequest($idImportJobRun));
        $csv = $this->getStreamedContent($response);

        // Assert
        $this->assertSame(
            "\"Row Number\",\"Error Message\"\n1,\"Error on row 1\"\n2,\"Error on row 2\"\n3,\"Error on row 3\"\n4,\"Error on row 4\"\n5,\"Error on row 5\"\n",
            $csv,
        );
    }

    public function testDownloadErrorsActionReturnsACsvFileWithTheHeaderOnlyWhenTheRunDoesNotExist(): void
    {
        // Act
        $response = (new RunController())->downloadErrorsAction($this->createRequest(static::ID_IMPORT_JOB_RUN_UNKNOWN));
        $csv = $this->getStreamedContent($response);

        // Assert
        $this->assertSame("\"Row Number\",\"Error Message\"\n", $csv);
    }

    public function testDownloadFileActionSendsTheStoredFileUnchangedAsAnAttachmentUnderItsOriginalName(): void
    {
        // Arrange
        $idImportJobRun = $this->haveImportJobRunWithStoredFile(static::ORIGINAL_FILE_NAME)->getIdImportJobRunOrFail();

        // Act
        $response = (new RunController())->downloadFileAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertSame(static::CONTENT_DISPOSITION_ATTACHMENT, $response->headers->get(static::HEADER_CONTENT_DISPOSITION));
        $this->assertSame(static::STORED_FILE_CONTENT, $this->getStreamedContent($response));
    }

    /**
     * @dataProvider provideChunkSizes
     */
    public function testDownloadFileActionSendsTheWholeStoredFileWhateverTheChunkSize(int $chunkSize): void
    {
        // Arrange
        $dataExchangeCommunicationFactory = new DataExchangeCommunicationFactory();
        $dataExchangeCommunicationFactory->setConfig($this->tester->mockConfigMethod('getImportFileDownloadChunkSize', $chunkSize));
        $idImportJobRun = $this->haveImportJobRunWithStoredFile(static::ORIGINAL_FILE_NAME)->getIdImportJobRunOrFail();

        // Act
        $response = $this->createRunController($dataExchangeCommunicationFactory)->downloadFileAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertSame(static::STORED_FILE_CONTENT, $this->getStreamedContent($response));
    }

    /**
     * @return array<string, array<int>>
     */
    public function provideChunkSizes(): array
    {
        return [
            'chunk size smaller than the file' => [2],
            'chunk size zero' => [0],
        ];
    }

    public function testDownloadFileActionSendsAnAsciiFallbackNextToANonAsciiOriginalFileName(): void
    {
        // Arrange
        $idImportJobRun = $this->haveImportJobRunWithStoredFile(static::ORIGINAL_FILE_NAME_NON_ASCII)->getIdImportJobRunOrFail();

        // Act
        $response = (new RunController())->downloadFileAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertSame(static::CONTENT_DISPOSITION_ATTACHMENT_NON_ASCII, $response->headers->get(static::HEADER_CONTENT_DISPOSITION));
    }

    public function testDownloadFileActionRedirectsToTheRunWithAnErrorWhenTheStoredFileIsGone(): void
    {
        // Arrange
        $idImportJobRun = $this->haveImportJobRunWithMissingStoredFile()->getIdImportJobRunOrFail();

        // Act
        $response = $this->createRunControllerWithMessenger()->downloadFileAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(sprintf(static::URL_RUN_DETAIL_FORMAT, $idImportJobRun), $response->getTargetUrl());
        $this->assertContains(sprintf(static::ERROR_MESSAGE_ORIGINAL_FILE_NOT_AVAILABLE_FORMAT, $idImportJobRun), $this->tester->getStoredErrorMessages());
    }

    public function testDownloadFileActionRedirectsToTheRunWithAnErrorWhenTheFileWasNeverStored(): void
    {
        // Arrange
        $idImportJobRun = $this->haveImportJobRunWithFileInfo((new ImportJobRunFileInfoTransfer())->setOriginalFileName(static::ORIGINAL_FILE_NAME))->getIdImportJobRunOrFail();

        // Act
        $response = $this->createRunControllerWithMessenger()->downloadFileAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(sprintf(static::URL_RUN_DETAIL_FORMAT, $idImportJobRun), $response->getTargetUrl());
        $this->assertContains(sprintf(static::ERROR_MESSAGE_ORIGINAL_FILE_NOT_AVAILABLE_FORMAT, $idImportJobRun), $this->tester->getStoredErrorMessages());
    }

    public function testDownloadFileActionRedirectsToTheRunWithAnErrorWhenItsFileSystemCannotBeRead(): void
    {
        // Arrange
        $this->tester->configureLocalFileSystems();
        $idImportJobRun = $this->haveImportJobRunWithFileInfo($this->createFileInfoOnFileSystemThatCannotBeRead())->getIdImportJobRunOrFail();

        // Act
        $response = $this->createRunControllerWithMessenger()->downloadFileAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(sprintf(static::URL_RUN_DETAIL_FORMAT, $idImportJobRun), $response->getTargetUrl());
        $this->assertContains(sprintf(static::ERROR_MESSAGE_ORIGINAL_FILE_NOT_READABLE_FORMAT, $idImportJobRun), $this->tester->getStoredErrorMessages());
    }

    public function testDownloadFileActionRedirectsToTheJobListWithAnErrorWhenTheRunDoesNotExist(): void
    {
        // Act
        $response = $this->createRunControllerWithMessenger()->downloadFileAction($this->createRequest(static::ID_IMPORT_JOB_RUN_UNKNOWN));

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(DataExchangeCommunicationTester::URL_JOB_INDEX, $response->getTargetUrl());
        $this->assertContains(sprintf(static::ERROR_MESSAGE_IMPORT_JOB_RUN_DOES_NOT_EXIST_FORMAT, static::ID_IMPORT_JOB_RUN_UNKNOWN), $this->tester->getStoredErrorMessages());
    }

    public function testDetailActionShowsTheLabelsOfTheStoredJobConfiguration(): void
    {
        // Arrange
        $this->registerConfigurableSchemaPlugin();
        $idImportJobRun = $this->haveImportJobRun([DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST]])->getIdImportJobRunOrFail();

        // Act
        $viewData = (new RunController())->detailAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertSame(
            $this->tester->buildDemoFormatConfigurationViews(DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST, 'First', null),
            $viewData['jobConfigurations'],
        );
    }

    public function testDetailActionShowsANullValueForAJobCreatedBeforeConfigurationExisted(): void
    {
        // Arrange
        $this->registerConfigurableSchemaPlugin();
        $idImportJobRun = $this->haveImportJobRun()->getIdImportJobRunOrFail();

        // Act
        $viewData = (new RunController())->detailAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertCount(1, $viewData['jobConfigurations']);
        $this->assertNull($viewData['jobConfigurations'][0][ImportJobConfigurationViewBuilder::VIEW_KEY_VALUE]);
        $this->assertNull($viewData['jobConfigurations'][0][ImportJobConfigurationViewBuilder::VIEW_KEY_LABEL]);
    }

    public function testDetailActionShowsAStoredKeyTheTypeNoLongerDeclaresRaw(): void
    {
        // Arrange
        $this->tester->setDependency(DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA, [new DemoCsvImportSchemaPlugin()]);
        $idImportJobRun = $this->haveImportJobRun(['legacy_step' => ['legacy_key' => 'legacy-value']])->getIdImportJobRunOrFail();

        // Act
        $viewData = (new RunController())->detailAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertSame(
            [[
                ImportJobConfigurationViewBuilder::VIEW_KEY_STEP_NAME => '',
                ImportJobConfigurationViewBuilder::VIEW_KEY_CONFIGURATION_NAME => 'legacy_step.legacy_key',
                ImportJobConfigurationViewBuilder::VIEW_KEY_VALUE => 'legacy-value',
                ImportJobConfigurationViewBuilder::VIEW_KEY_LABEL => null,
                ImportJobConfigurationViewBuilder::VIEW_KEY_DESCRIPTION => null,
            ]],
            $viewData['jobConfigurations'],
        );
    }

    public function testDetailActionShowsTheOriginalFileAsAvailableWhenItIsStored(): void
    {
        // Arrange
        $idImportJobRun = $this->haveImportJobRunWithStoredFile(static::ORIGINAL_FILE_NAME)->getIdImportJobRunOrFail();

        // Act
        $viewData = (new RunController())->detailAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertTrue($viewData[static::VIEW_KEY_IS_ORIGINAL_FILE_AVAILABLE]);
        $this->assertFalse($viewData[static::VIEW_KEY_IS_ORIGINAL_FILE_DELETED]);
    }

    public function testDetailActionShowsTheOriginalFileAsDeletedWhenTheStoredFileIsGone(): void
    {
        // Arrange
        $idImportJobRun = $this->haveImportJobRunWithMissingStoredFile()->getIdImportJobRunOrFail();

        // Act
        $viewData = (new RunController())->detailAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertFalse($viewData[static::VIEW_KEY_IS_ORIGINAL_FILE_AVAILABLE]);
        $this->assertTrue($viewData[static::VIEW_KEY_IS_ORIGINAL_FILE_DELETED]);
    }

    /**
     * @dataProvider provideOriginalFilesThatAreNeitherAvailableNorDeleted
     */
    public function testDetailActionShowsTheOriginalFileNeitherAsAvailableNorAsDeleted(ImportJobRunFileInfoTransfer $importJobRunFileInfoTransfer): void
    {
        // Arrange
        $this->tester->configureLocalFileSystems();
        $idImportJobRun = $this->haveImportJobRunWithFileInfo($importJobRunFileInfoTransfer)->getIdImportJobRunOrFail();

        // Act
        $viewData = (new RunController())->detailAction($this->createRequest($idImportJobRun));

        // Assert
        $this->assertIsArray($viewData);
        $this->assertFalse($viewData[static::VIEW_KEY_IS_ORIGINAL_FILE_AVAILABLE]);
        $this->assertFalse($viewData[static::VIEW_KEY_IS_ORIGINAL_FILE_DELETED]);
    }

    /**
     * @return array<string, array<\Generated\Shared\Transfer\ImportJobRunFileInfoTransfer>>
     */
    public function provideOriginalFilesThatAreNeitherAvailableNorDeleted(): array
    {
        return [
            'file system that cannot be read' => [$this->createFileInfoOnFileSystemThatCannotBeRead()],
            'file that was never stored' => [(new ImportJobRunFileInfoTransfer())->setOriginalFileName(static::ORIGINAL_FILE_NAME)],
        ];
    }

    public function testIndexActionRedirectsToTheViewPageOfTheJob(): void
    {
        // Arrange
        $idImportJob = $this->tester->haveImportJob()->getIdImportJobOrFail();

        // Act
        $response = (new RunController())->setApplication($this->tester->getContainer())->indexAction(new Request([DataExchangeCommunicationTester::PARAM_ID_IMPORT_JOB => $idImportJob]));

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(sprintf(static::URL_JOB_VIEW_FORMAT, $idImportJob), $response->getTargetUrl());
    }

    protected function registerConfigurableSchemaPlugin(): void
    {
        $this->tester->setDependency(
            DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA,
            [new DemoCsvImportSchemaPlugin([new DemoFormatConfigurationImportStep()])],
        );
    }

    /**
     * @param array<string, array<string, string>> $importJobConfiguration
     */
    protected function haveImportJobRun(array $importJobConfiguration = []): ImportJobRunTransfer
    {
        $importJobTransfer = $this->tester->haveImportJob([
            ImportJobTransfer::TYPE => DemoCsvImportSchemaPlugin::TYPE,
            ImportJobTransfer::CONFIGURATION => $importJobConfiguration,
        ]);

        return $this->tester->haveImportJobRun([
            ImportJobRunTransfer::FK_IMPORT_JOB => $importJobTransfer->getIdImportJobOrFail(),
        ]);
    }

    protected function haveImportJobRunWithStoredFile(string $originalFileName): ImportJobRunTransfer
    {
        $rootDirectory = $this->tester->configureLocalFileSystems();
        $importJobRunFileInfoTransfer = $this->tester->haveImportFile($rootDirectory, static::STORED_PATH, static::STORED_FILE_CONTENT);

        return $this->haveImportJobRunWithFileInfo($importJobRunFileInfoTransfer->setOriginalFileName($originalFileName));
    }

    protected function haveImportJobRunWithMissingStoredFile(): ImportJobRunTransfer
    {
        $this->tester->configureLocalFileSystems();

        return $this->haveImportJobRunWithFileInfo(
            (new ImportJobRunFileInfoTransfer())
                ->setFileSystemName(ImportJobHelper::FILE_SYSTEM_NAME_IMPORTS)
                ->setStoredPath(static::STORED_PATH)
                ->setOriginalFileName(static::ORIGINAL_FILE_NAME),
        );
    }

    protected function createFileInfoOnFileSystemThatCannotBeRead(): ImportJobRunFileInfoTransfer
    {
        return (new ImportJobRunFileInfoTransfer())
            ->setFileSystemName(static::FILE_SYSTEM_NAME_NOT_CONFIGURED)
            ->setStoredPath(static::STORED_PATH)
            ->setOriginalFileName(static::ORIGINAL_FILE_NAME);
    }

    protected function haveImportJobRunWithFileInfo(ImportJobRunFileInfoTransfer $importJobRunFileInfoTransfer): ImportJobRunTransfer
    {
        $importJobTransfer = $this->tester->haveImportJob([ImportJobTransfer::TYPE => DemoCsvImportSchemaPlugin::TYPE]);

        return $this->tester->haveImportJobRun([
            ImportJobRunTransfer::FK_IMPORT_JOB => $importJobTransfer->getIdImportJobOrFail(),
            ImportJobRunTransfer::FILE_INFO => $importJobRunFileInfoTransfer->toArray(true, true),
        ]);
    }

    protected function createRunControllerWithMessenger(): RunController
    {
        return (new RunController())->setApplication($this->tester->getApplicationContainerWithMessenger());
    }

    protected function getStreamedContent(Response $response): string
    {
        ob_start();
        $response->sendContent();

        return (string)ob_get_clean();
    }

    protected function createRunController(DataExchangeCommunicationFactory $dataExchangeCommunicationFactory): RunController
    {
        return new class ($dataExchangeCommunicationFactory) extends RunController {
            public function __construct(DataExchangeCommunicationFactory $dataExchangeCommunicationFactory)
            {
                $this->factory = $dataExchangeCommunicationFactory;
            }
        };
    }

    protected function createRequest(int $idImportJobRun): Request
    {
        return new Request([static::PARAM_ID_IMPORT_JOB_RUN => $idImportJobRun]);
    }
}
