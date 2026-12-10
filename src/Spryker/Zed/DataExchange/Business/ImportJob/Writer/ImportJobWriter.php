<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\ImportJob\Writer;

use Generated\Shared\Transfer\ImportJobCollectionRequestTransfer;
use Generated\Shared\Transfer\ImportJobCollectionResponseTransfer;
use Generated\Shared\Transfer\ImportJobTransfer;
use Spryker\Zed\DataExchange\Business\ImportJob\Validator\ImportJobValidatorInterface;
use Spryker\Zed\DataExchange\Business\SchemaPlugin\SchemaPluginResolverInterface;
use Spryker\Zed\DataExchange\Persistence\DataExchangeEntityManagerInterface;

class ImportJobWriter implements ImportJobWriterInterface
{
    public function __construct(
        protected DataExchangeEntityManagerInterface $entityManager,
        protected SchemaPluginResolverInterface $schemaPluginResolver,
        protected ImportJobValidatorInterface $importJobValidator,
    ) {
    }

    public function createImportJobCollection(ImportJobCollectionRequestTransfer $collectionRequestTransfer): ImportJobCollectionResponseTransfer
    {
        $importJobCollectionResponseTransfer = new ImportJobCollectionResponseTransfer();
        $requestedReferences = [];

        foreach ($collectionRequestTransfer->getImportJobs() as $importJobTransfer) {
            $importJobTransfer = $this->expandImportJob($importJobTransfer);
            $errorTransfers = $this->importJobValidator->validate(
                $importJobTransfer,
                $requestedReferences,
                (bool)$collectionRequestTransfer->getIsMissingRequiredConfigurationAllowed(),
            );
            $requestedReferences[] = $importJobTransfer->getReferenceOrFail();

            if ($errorTransfers !== []) {
                foreach ($errorTransfers as $errorTransfer) {
                    $importJobCollectionResponseTransfer->addError($errorTransfer);
                }

                continue;
            }

            $importJobCollectionResponseTransfer->addImportJob($this->entityManager->createImportJob($importJobTransfer));
        }

        return $importJobCollectionResponseTransfer;
    }

    protected function expandImportJob(ImportJobTransfer $importJobTransfer): ImportJobTransfer
    {
        if (!$importJobTransfer->getReference()) {
            $importJobTransfer->setReference($this->generateReference($importJobTransfer->getNameOrFail()));
        }

        if (!$importJobTransfer->getDefinition()) {
            $importJobTransfer->setDefinition($this->resolveDefinitionByType($importJobTransfer->getTypeOrFail()));
        }

        return $importJobTransfer->setConfiguration($this->removeEmptyConfigurationValues($importJobTransfer->getConfiguration()));
    }

    /**
     * @param array<string, mixed> $importJobConfiguration
     *
     * @return array<string, mixed>
     */
    protected function removeEmptyConfigurationValues(array $importJobConfiguration): array
    {
        foreach ($importJobConfiguration as $stepKey => $stepConfiguration) {
            if (is_array($stepConfiguration)) {
                $stepConfiguration = array_filter($stepConfiguration, $this->isConfigurationValueSet(...));
                $importJobConfiguration[$stepKey] = $stepConfiguration;
            }

            if (!$this->isConfigurationValueSet($stepConfiguration) || $stepConfiguration === []) {
                unset($importJobConfiguration[$stepKey]);
            }
        }

        return $importJobConfiguration;
    }

    protected function isConfigurationValueSet(mixed $configurationValue): bool
    {
        return $configurationValue !== null && $configurationValue !== '';
    }

    protected function generateReference(string $name): string
    {
        $slug = mb_strtolower(trim($name));
        $slug = (string)preg_replace('/[^a-z0-9]+/', '-', $slug);

        return trim($slug, '-');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function resolveDefinitionByType(string $type): array
    {
        return $this->schemaPluginResolver->findImportSchemaPlugin($type)?->getSchema() ?? [];
    }
}
