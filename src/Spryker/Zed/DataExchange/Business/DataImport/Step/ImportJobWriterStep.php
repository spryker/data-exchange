<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\DataImport\Step;

use Generated\Shared\Transfer\ImportJobCollectionRequestTransfer;
use Generated\Shared\Transfer\ImportJobConditionsTransfer;
use Generated\Shared\Transfer\ImportJobCriteriaTransfer;
use Generated\Shared\Transfer\ImportJobTransfer;
use Spryker\Service\UtilEncoding\UtilEncodingServiceInterface;
use Spryker\Zed\DataExchange\Business\DataImport\DataSet\ImportJobDataSetInterface;
use Spryker\Zed\DataExchange\Business\ImportJob\Writer\ImportJobWriterInterface;
use Spryker\Zed\DataExchange\Persistence\DataExchangeRepositoryInterface;
use Spryker\Zed\DataImport\Business\Exception\InvalidDataException;
use Spryker\Zed\DataImport\Business\Model\DataImportStep\DataImportStepInterface;
use Spryker\Zed\DataImport\Business\Model\DataSet\DataSetInterface;

class ImportJobWriterStep implements DataImportStepInterface
{
    protected const string ERROR_MESSAGE_INVALID_JSON = 'The column "%s" of import job "%s" is not valid JSON, got: %s';

    protected const string ERROR_MESSAGE_DEFINITION_NOT_A_LIST = 'The column "%s" of import job "%s" must be empty or a non-empty JSON array of column mappings like [{"property_name_in_file":"SKU","system_property_name":"sku"}], got: %s';

    protected const string ERROR_MESSAGE_CONFIGURATION_NOT_AN_OBJECT = 'The column "%s" of import job "%s" must be empty or a JSON object like {"stepKey":{"configurationKey":"value"}}, got: %s';

    public function __construct(
        protected DataExchangeRepositoryInterface $repository,
        protected ImportJobWriterInterface $importJobWriter,
        protected UtilEncodingServiceInterface $utilEncodingService,
    ) {
    }

    public function execute(DataSetInterface $dataSet): void
    {
        $reference = trim((string)$dataSet[ImportJobDataSetInterface::COLUMN_REFERENCE]);

        if ($reference === '') {
            throw new InvalidDataException(sprintf('The column "%s" must not be empty.', ImportJobDataSetInterface::COLUMN_REFERENCE));
        }

        if ($this->importJobExists($reference)) {
            return;
        }

        $description = trim((string)$dataSet[ImportJobDataSetInterface::COLUMN_DESCRIPTION]);
        $importJobTransfer = (new ImportJobTransfer())
            ->setReference($reference)
            ->setType(trim((string)$dataSet[ImportJobDataSetInterface::COLUMN_TYPE]))
            ->setName(trim((string)$dataSet[ImportJobDataSetInterface::COLUMN_NAME]))
            ->setDescription($description === '' ? null : $description)
            ->setDefinition($this->resolveDefinition($reference, trim((string)$dataSet[ImportJobDataSetInterface::COLUMN_DEFINITION])))
            ->setConfiguration($this->getConfiguration($reference, $dataSet));

        $responseTransfer = $this->importJobWriter->createImportJobCollection(
            (new ImportJobCollectionRequestTransfer())
                ->addImportJob($importJobTransfer)
                ->setIsMissingRequiredConfigurationAllowed(true),
        );

        foreach ($responseTransfer->getErrors() as $errorTransfer) {
            throw new InvalidDataException(sprintf('Import job "%s": %s', $reference, $errorTransfer->getMessage()));
        }
    }

    /**
     * @throws \Spryker\Zed\DataImport\Business\Exception\InvalidDataException
     *
     * @return array<int, array<string, mixed>> empty when the schema of the type applies
     */
    protected function resolveDefinition(string $reference, string $definitionJson): array
    {
        if ($definitionJson === '') {
            return [];
        }

        $definition = $this->decodeColumnJson(ImportJobDataSetInterface::COLUMN_DEFINITION, $reference, $definitionJson);

        if (!$this->isDefinitionList($definition)) {
            throw new InvalidDataException(sprintf(static::ERROR_MESSAGE_DEFINITION_NOT_A_LIST, ImportJobDataSetInterface::COLUMN_DEFINITION, $reference, $definitionJson));
        }

        return $definition;
    }

    /**
     * @throws \Spryker\Zed\DataImport\Business\Exception\InvalidDataException
     *
     * @return array<string, mixed>
     */
    protected function getConfiguration(string $reference, DataSetInterface $dataSet): array
    {
        $configurationJson = trim((string)$dataSet[ImportJobDataSetInterface::COLUMN_CONFIGURATION]);

        if ($configurationJson === '') {
            return [];
        }

        $configuration = $this->decodeColumnJson(ImportJobDataSetInterface::COLUMN_CONFIGURATION, $reference, $configurationJson);

        if (!$this->isConfigurationObject($configuration)) {
            throw new InvalidDataException(sprintf(static::ERROR_MESSAGE_CONFIGURATION_NOT_AN_OBJECT, ImportJobDataSetInterface::COLUMN_CONFIGURATION, $reference, $configurationJson));
        }

        return $configuration;
    }

    /**
     * @throws \Spryker\Zed\DataImport\Business\Exception\InvalidDataException
     */
    protected function decodeColumnJson(string $column, string $reference, string $json): mixed
    {
        $decodedJson = $this->utilEncodingService->decodeJson($json, true);

        if ($decodedJson === null) {
            throw new InvalidDataException(sprintf(static::ERROR_MESSAGE_INVALID_JSON, $column, $reference, $json));
        }

        return $decodedJson;
    }

    /**
     * @phpstan-assert-if-true array<int, array<string, mixed>> $definition
     */
    protected function isDefinitionList(mixed $definition): bool
    {
        return is_array($definition) && $definition !== [] && array_is_list($definition);
    }

    /**
     * @phpstan-assert-if-true array<string, mixed> $configuration
     */
    protected function isConfigurationObject(mixed $configuration): bool
    {
        return is_array($configuration) && ($configuration === [] || !array_is_list($configuration));
    }

    protected function importJobExists(string $reference): bool
    {
        $criteriaTransfer = (new ImportJobCriteriaTransfer())
            ->setImportJobConditions((new ImportJobConditionsTransfer())->addReference($reference));

        return $this->repository->getImportJobCollection($criteriaTransfer)->getImportJobs()->count() > 0;
    }
}
