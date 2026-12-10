<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business;

use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Generated\Shared\Transfer\DataImporterDataSourceConfigurationTransfer;
use Spryker\Service\FileSystem\FileSystemServiceInterface;
use Spryker\Service\UtilEncoding\UtilEncodingServiceInterface;
use Spryker\Zed\DataExchange\Business\DataImport\Step\ImportJobWriterStep;
use Spryker\Zed\DataExchange\Business\Export\ColumnResolver\ExportColumnResolver;
use Spryker\Zed\DataExchange\Business\Export\ColumnResolver\ExportColumnResolverInterface;
use Spryker\Zed\DataExchange\Business\Export\Exporter\Exporter;
use Spryker\Zed\DataExchange\Business\Export\Exporter\ExporterInterface;
use Spryker\Zed\DataExchange\Business\Export\Writer\ExportFileWriter;
use Spryker\Zed\DataExchange\Business\Export\Writer\ExportFileWriterInterface;
use Spryker\Zed\DataExchange\Business\ImportJob\Validator\ImportJobConfigurationKeyValidator;
use Spryker\Zed\DataExchange\Business\ImportJob\Validator\ImportJobConfigurationKeyValidatorInterface;
use Spryker\Zed\DataExchange\Business\ImportJob\Validator\ImportJobConfigurationValidator;
use Spryker\Zed\DataExchange\Business\ImportJob\Validator\ImportJobConfigurationValidatorInterface;
use Spryker\Zed\DataExchange\Business\ImportJob\Validator\ImportJobConfigurationValueValidator;
use Spryker\Zed\DataExchange\Business\ImportJob\Validator\ImportJobConfigurationValueValidatorInterface;
use Spryker\Zed\DataExchange\Business\ImportJob\Validator\ImportJobValidator;
use Spryker\Zed\DataExchange\Business\ImportJob\Validator\ImportJobValidatorInterface;
use Spryker\Zed\DataExchange\Business\ImportJob\Writer\ImportJobWriter;
use Spryker\Zed\DataExchange\Business\ImportJob\Writer\ImportJobWriterInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Claimer\ImportJobRunClaimer;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Claimer\ImportJobRunClaimerInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Collector\ImportJobRunErrorCollector;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Collector\ImportJobRunErrorCollectorInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Deleter\ImportJobRunDeleter;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Deleter\ImportJobRunDeleterInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Importer\ImportJobRunBatchImporter;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Importer\ImportJobRunBatchImporterInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Importer\ImportJobRunImporter;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Importer\ImportJobRunImporterInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Manager\ImportJobRunManager;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Manager\ImportJobRunManagerInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Mapper\CsvHeaderMapper;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Mapper\CsvHeaderMapperInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Pruner\ImportJobRunPruner;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Pruner\ImportJobRunPrunerInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Reader\CsvHeaderReader;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Reader\CsvHeaderReaderInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Reader\ImportJobRunReader;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Reader\ImportJobRunReaderInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Resolver\ImportJobRunClaimSettingsResolver;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Resolver\ImportJobRunClaimSettingsResolverInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Validator\CsvHeaderValidator;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Validator\CsvHeaderValidatorInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Writer\ExhaustedImportJobRunWriter;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Writer\ExhaustedImportJobRunWriterInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Writer\ImportFileWriter;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Writer\ImportFileWriterInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Writer\ImportJobRunProgressWriter;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Writer\ImportJobRunProgressWriterInterface;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Writer\ImportJobRunWriter;
use Spryker\Zed\DataExchange\Business\ImportJobRun\Writer\ImportJobRunWriterInterface;
use Spryker\Zed\DataExchange\Business\SchemaPlugin\SchemaPluginResolver;
use Spryker\Zed\DataExchange\Business\SchemaPlugin\SchemaPluginResolverInterface;
use Spryker\Zed\DataExchange\Business\StepConfiguration\Reader\ImportStepConfigurationReader;
use Spryker\Zed\DataExchange\Business\StepConfiguration\Reader\ImportStepConfigurationReaderInterface;
use Spryker\Zed\DataExchange\DataExchangeDependencyProvider;
use Spryker\Zed\DataImport\Business\DataImportFactoryTrait;
use Spryker\Zed\DataImport\Business\Model\DataImporterInterface;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\Event\Business\EventFacadeInterface;
use Spryker\Zed\Kernel\Business\AbstractBusinessFactory;

/**
 * @method \Spryker\Zed\DataExchange\DataExchangeConfig getConfig()
 * @method \Spryker\Zed\DataExchange\Persistence\DataExchangeRepositoryInterface getRepository()
 * @method \Spryker\Zed\DataExchange\Persistence\DataExchangeEntityManagerInterface getEntityManager()
 */
class DataExchangeBusinessFactory extends AbstractBusinessFactory
{
    use DataImportFactoryTrait;

    public function createImportJobRunManager(): ImportJobRunManagerInterface
    {
        return new ImportJobRunManager(
            $this->createImportJobRunClaimer(),
            $this->createExhaustedImportJobRunWriter(),
            $this->getEntityManager(),
            $this->getRepository(),
            $this->createImportJobRunImporter(),
            $this->getConfig(),
            $this->getImportPreProcessorPlugins(),
            $this->getImportPostProcessorPlugins(),
        );
    }

    public function createImportJobRunReader(): ImportJobRunReaderInterface
    {
        return new ImportJobRunReader($this->getRepository());
    }

    public function createImportJobRunClaimer(): ImportJobRunClaimerInterface
    {
        return new ImportJobRunClaimer(
            $this->getRepository(),
            $this->getEntityManager(),
            $this->getConfig(),
            $this->createImportJobRunClaimSettingsResolver(),
        );
    }

    public function createExhaustedImportJobRunWriter(): ExhaustedImportJobRunWriterInterface
    {
        return new ExhaustedImportJobRunWriter(
            $this->getRepository(),
            $this->getEntityManager(),
            $this->getConfig(),
            $this->createImportJobRunClaimSettingsResolver(),
        );
    }

    public function createImportJobRunPruner(): ImportJobRunPrunerInterface
    {
        return new ImportJobRunPruner(
            $this->getRepository(),
            $this->createImportJobRunDeleter(),
            $this->getConfig(),
        );
    }

    public function createImportJobRunDeleter(): ImportJobRunDeleterInterface
    {
        return new ImportJobRunDeleter($this->getEntityManager(), $this->getFileSystemService(), $this->getConfig());
    }

    public function createImportJobRunClaimSettingsResolver(): ImportJobRunClaimSettingsResolverInterface
    {
        return new ImportJobRunClaimSettingsResolver($this->getConfig());
    }

    public function createImportJobRunImporter(): ImportJobRunImporterInterface
    {
        return new ImportJobRunImporter(
            $this->getFileSystemService(),
            $this->getConfig(),
            $this->createCsvHeaderMapper(),
            $this->createCsvHeaderReader(),
            $this->createCsvHeaderValidator(),
            $this->createSchemaPluginResolver(),
            $this->createImportJobRunBatchImporter(),
            $this->createImportJobRunErrorCollector(),
            $this->createImportJobRunProgressWriter(),
        );
    }

    public function createImportJobRunBatchImporter(): ImportJobRunBatchImporterInterface
    {
        return new ImportJobRunBatchImporter(
            $this->getEventFacade(),
            $this->createImportJobRunErrorCollector(),
        );
    }

    public function createImportJobRunErrorCollector(): ImportJobRunErrorCollectorInterface
    {
        return new ImportJobRunErrorCollector($this->getConfig());
    }

    public function createImportJobRunProgressWriter(): ImportJobRunProgressWriterInterface
    {
        return new ImportJobRunProgressWriter(
            $this->getEntityManager(),
            $this->getConfig(),
            $this->createImportJobRunClaimSettingsResolver(),
        );
    }

    public function createCsvHeaderReader(): CsvHeaderReaderInterface
    {
        return new CsvHeaderReader();
    }

    public function createCsvHeaderMapper(): CsvHeaderMapperInterface
    {
        return new CsvHeaderMapper();
    }

    public function createCsvHeaderValidator(): CsvHeaderValidatorInterface
    {
        return new CsvHeaderValidator();
    }

    public function createImportJobRunWriter(): ImportJobRunWriterInterface
    {
        return new ImportJobRunWriter(
            $this->createImportFileWriter(),
            $this->getEntityManager(),
            $this->getRepository(),
            $this->getConfig(),
        );
    }

    public function createImportFileWriter(): ImportFileWriterInterface
    {
        return new ImportFileWriter(
            $this->getFileSystemService(),
            $this->getConfig(),
        );
    }

    public function getImportJobDataImporter(?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null): DataImporterInterface
    {
        /** @var \Spryker\Zed\DataImport\Business\Model\DataImporterInterface&\Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerAwareInterface $dataImporter */
        $dataImporter = $this->getCsvDataImporter(
            $this->getConfig()->getImportJobDataImporterConfiguration(),
            $dataImporterConfigurationTransfer,
        );

        /** @var \Spryker\Zed\DataImport\Business\Model\DataSet\DataSetStepBrokerInterface&\Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepAwareInterface $dataSetStepBroker */
        $dataSetStepBroker = $this->createTransactionAwareDataSetStepBroker();
        $dataSetStepBroker->addStep($this->createImportJobWriterStep());

        $dataImporter->addDataSetStepBroker($dataSetStepBroker);

        return $dataImporter;
    }

    public function getCsvDataImporter(
        DataImporterDataSourceConfigurationTransfer $dataImporterDataSourceConfigurationTransfer,
        ?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null,
    ): DataImporterInterface {
        return $dataImporterConfigurationTransfer?->getReaderConfiguration() !== null
            ? $this->getDataImportFactory()->getCsvDataImporterFromConfig($dataImporterConfigurationTransfer)
            : $this->getCsvDataImporterFromConfig($dataImporterDataSourceConfigurationTransfer);
    }

    public function createImportJobWriterStep(): DataImportStepInterface
    {
        return new ImportJobWriterStep(
            $this->getRepository(),
            $this->createImportJobWriter(),
            $this->getUtilEncodingService(),
        );
    }

    public function createImportJobWriter(): ImportJobWriterInterface
    {
        return new ImportJobWriter(
            $this->getEntityManager(),
            $this->createSchemaPluginResolver(),
            $this->createImportJobValidator(),
        );
    }

    public function createImportJobValidator(): ImportJobValidatorInterface
    {
        return new ImportJobValidator(
            $this->getRepository(),
            $this->createImportJobConfigurationValidator(),
        );
    }

    public function createImportStepConfigurationReader(): ImportStepConfigurationReaderInterface
    {
        return new ImportStepConfigurationReader(
            $this->createSchemaPluginResolver(),
        );
    }

    public function createImportJobConfigurationValidator(): ImportJobConfigurationValidatorInterface
    {
        return new ImportJobConfigurationValidator(
            $this->createImportStepConfigurationReader(),
            $this->createImportJobConfigurationKeyValidator(),
            $this->createImportJobConfigurationValueValidator(),
        );
    }

    public function createImportJobConfigurationKeyValidator(): ImportJobConfigurationKeyValidatorInterface
    {
        return new ImportJobConfigurationKeyValidator();
    }

    public function createImportJobConfigurationValueValidator(): ImportJobConfigurationValueValidatorInterface
    {
        return new ImportJobConfigurationValueValidator();
    }

    public function createExportColumnResolver(): ExportColumnResolverInterface
    {
        return new ExportColumnResolver();
    }

    public function createExporter(): ExporterInterface
    {
        return new Exporter(
            $this->getRepository(),
            $this->createExportColumnResolver(),
            $this->createSchemaPluginResolver(),
            $this->getConfig(),
            $this->createExportFileWriter(),
        );
    }

    public function createSchemaPluginResolver(): SchemaPluginResolverInterface
    {
        return new SchemaPluginResolver(
            $this->getImportSchemaPlugins(),
            $this->getExportSchemaPlugins(),
        );
    }

    public function createExportFileWriter(): ExportFileWriterInterface
    {
        return new ExportFileWriter(
            $this->getFileSystemService(),
            $this->getConfig(),
        );
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportSchemaPluginInterface>
     */
    public function getImportSchemaPlugins(): array
    {
        return $this->getProvidedDependency(DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA);
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ExportSchemaPluginInterface>
     */
    public function getExportSchemaPlugins(): array
    {
        return $this->getProvidedDependency(DataExchangeDependencyProvider::PLUGINS_EXPORT_SCHEMA);
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportPreProcessorPluginInterface>
     */
    public function getImportPreProcessorPlugins(): array
    {
        return $this->getProvidedDependency(DataExchangeDependencyProvider::PLUGINS_IMPORT_PRE_PROCESSOR);
    }

    /**
     * @return array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportPostProcessorPluginInterface>
     */
    public function getImportPostProcessorPlugins(): array
    {
        return $this->getProvidedDependency(DataExchangeDependencyProvider::PLUGINS_IMPORT_POST_PROCESSOR);
    }

    public function getFileSystemService(): FileSystemServiceInterface
    {
        return $this->getProvidedDependency(DataExchangeDependencyProvider::SERVICE_FILE_SYSTEM);
    }

    public function getUtilEncodingService(): UtilEncodingServiceInterface
    {
        return $this->getProvidedDependency(DataExchangeDependencyProvider::SERVICE_UTIL_ENCODING);
    }

    public function getEventFacade(): EventFacadeInterface
    {
        return $this->getProvidedDependency(DataExchangeDependencyProvider::FACADE_EVENT);
    }
}
