<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Business\StepConfiguration\Reader;

use Generated\Shared\Transfer\ImportStepConfigurationCollectionTransfer;
use Generated\Shared\Transfer\ImportStepConfigurationConditionsTransfer;
use Generated\Shared\Transfer\ImportStepConfigurationCriteriaTransfer;
use Spryker\Zed\DataExchange\Business\SchemaPlugin\SchemaPluginResolverInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ConfigurableDataExchangeStepInterface;

class ImportStepConfigurationReader implements ImportStepConfigurationReaderInterface
{
    public function __construct(
        protected SchemaPluginResolverInterface $schemaPluginResolver,
    ) {
    }

    public function getImportStepConfigurationCollection(
        ImportStepConfigurationCriteriaTransfer $importStepConfigurationCriteriaTransfer
    ): ImportStepConfigurationCollectionTransfer {
        $importStepConfigurationCollectionTransfer = new ImportStepConfigurationCollectionTransfer();
        $importSchemaPlugin = $this->schemaPluginResolver->findImportSchemaPlugin(
            $importStepConfigurationCriteriaTransfer->getImportStepConfigurationConditionsOrFail()->getImportTypeOrFail(),
        );

        if ($importSchemaPlugin === null) {
            return $importStepConfigurationCollectionTransfer;
        }

        foreach ($importSchemaPlugin->getImportSteps() as $importStep) {
            if (!$importStep instanceof ConfigurableDataExchangeStepInterface) {
                continue;
            }

            $dataExchangeStepConfigurationCollectionTransfer = $importStep->getStepConfiguration();

            if ($dataExchangeStepConfigurationCollectionTransfer->getConfigurations()->count() === 0) {
                continue;
            }

            $importStepConfigurationCollectionTransfer->addDataExchangeStepConfigurationCollection($dataExchangeStepConfigurationCollectionTransfer);
        }

        return $importStepConfigurationCollectionTransfer;
    }

    /**
     * @return array<string, array<string, \Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer>>
     */
    public function getConfigurationsIndexedByStepKey(string $importType): array
    {
        $importStepConfigurationCriteriaTransfer = (new ImportStepConfigurationCriteriaTransfer())
            ->setImportStepConfigurationConditions((new ImportStepConfigurationConditionsTransfer())->setImportType($importType));
        $dataExchangeStepConfigurationTransfers = [];

        foreach ($this->getImportStepConfigurationCollection($importStepConfigurationCriteriaTransfer)->getDataExchangeStepConfigurationCollections() as $dataExchangeStepConfigurationCollectionTransfer) {
            $stepKey = $dataExchangeStepConfigurationCollectionTransfer->getStepKeyOrFail();

            foreach ($dataExchangeStepConfigurationCollectionTransfer->getConfigurations() as $dataExchangeStepConfigurationTransfer) {
                $dataExchangeStepConfigurationTransfers[$stepKey][$dataExchangeStepConfigurationTransfer->getConfigurationKeyOrFail()] = $dataExchangeStepConfigurationTransfer;
            }
        }

        return $dataExchangeStepConfigurationTransfers;
    }
}
