<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Communication\Table;

use Spryker\Service\UtilDateTime\UtilDateTimeServiceInterface;
use Spryker\Zed\DataExchange\Communication\Table\ImportJobRunTable;
use Symfony\Component\HttpFoundation\Request;

class ImportJobRunTableMock extends ImportJobRunTable
{
    /**
     * @param array<string, mixed> $requestQuery
     */
    public function __construct(
        int $idImportJob,
        UtilDateTimeServiceInterface $utilDateTimeService,
        protected array $requestQuery = [],
    ) {
        parent::__construct($idImportJob, $utilDateTimeService);
    }

    protected function init(): static
    {
        $this->request = new Request($this->requestQuery);
        $config = $this->newTableConfiguration();
        $config->setPageLength($this->getLimit());
        $this->setConfiguration($this->configure($config));

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPreparedConfig(): array
    {
        return $this->init()->prepareConfig();
    }

    protected function buildStatusLabel(string $status): string
    {
        return $status;
    }

    /**
     * @param array<string, mixed> $item
     */
    protected function buildActionButtons(array $item): string
    {
        return (string)$item[static::COL_ID];
    }
}
