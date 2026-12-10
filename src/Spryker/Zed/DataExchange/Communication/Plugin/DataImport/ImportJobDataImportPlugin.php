<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Plugin\DataImport;

use Generated\Shared\Transfer\DataImporterConfigurationTransfer;
use Generated\Shared\Transfer\DataImporterReportTransfer;
use Spryker\Zed\DataExchange\DataExchangeConfig;
use Spryker\Zed\DataImport\Dependency\Plugin\DataImportPluginInterface;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;

/**
 * @method \Spryker\Zed\DataExchange\Business\DataExchangeBusinessFactory getBusinessFactory()
 * @method \Spryker\Zed\DataExchange\DataExchangeConfig getConfig()
 */
class ImportJobDataImportPlugin extends AbstractPlugin implements DataImportPluginInterface
{
    /**
     * {@inheritDoc}
     * - Seeds import jobs from a CSV with the columns `reference`, `type`, `name`, `description`, `definition`.
     * - An empty `definition` takes the column mapping of the schema plugin of the type; a JSON array of mappings is stored as given.
     * - Skips a row whose reference already has a job, so the import can run repeatedly.
     * - Fails a row whose type has no registered import schema plugin.
     *
     * @api
     */
    public function import(?DataImporterConfigurationTransfer $dataImporterConfigurationTransfer = null): DataImporterReportTransfer
    {
        return $this->getBusinessFactory()->getImportJobDataImporter($dataImporterConfigurationTransfer)->import($dataImporterConfigurationTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getImportType(): string
    {
        return DataExchangeConfig::IMPORT_TYPE_IMPORT_JOB;
    }
}
