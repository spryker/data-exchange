<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Plugin;

use Generated\Shared\Transfer\DataExchangeStepConfigurationCollectionTransfer;
use Generated\Shared\Transfer\DataExchangeStepConfigurationOptionTransfer;
use Generated\Shared\Transfer\DataExchangeStepConfigurationTransfer;
use Generated\Shared\Transfer\ImportStepRequestTransfer;
use Generated\Shared\Transfer\ImportStepResponseTransfer;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ConfigurableDataExchangeStepInterface;
use Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface;

/**
 * Declares the `demo_format` configuration (a radio with two options, or an autocomplete when an options URL is given)
 * and records the configuration values every batch receives.
 */
class DemoFormatConfigurationImportStep implements ImportStepInterface, ConfigurableDataExchangeStepInterface
{
    public const string STEP_KEY = 'demo';

    public const string CONFIGURATION_KEY = 'demo_format';

    public const string OPTIONAL_STEP_KEY = 'demo_optional';

    public const string OPTIONAL_CONFIGURATION_KEY = 'demo_optional_format';

    public const string OPTION_VALUE_FIRST = 'first';

    public const string OPTION_VALUE_SECOND = 'second';

    public const string OPTION_DESCRIPTION_SECOND = 'Second demo format';

    public const string CONFIGURATION_DESCRIPTION = 'How the demo values are written.';

    /**
     * @var array<int, array<string, mixed>>
     */
    protected array $receivedImportJobConfigurations = [];

    public function __construct(
        protected string $stepKey = self::STEP_KEY,
        protected string $configurationKey = self::CONFIGURATION_KEY,
        protected bool $isConfigurationRequired = true,
        protected ?string $optionsDataSourceUrl = null,
    ) {
    }

    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        $this->receivedImportJobConfigurations[] = $importStepRequestTransfer->getImportJobConfiguration();

        return (new ImportStepResponseTransfer())->setIsSuccessful(true);
    }

    public function getStepConfiguration(): DataExchangeStepConfigurationCollectionTransfer
    {
        $firstDataExchangeStepConfigurationOptionTransfer = (new DataExchangeStepConfigurationOptionTransfer())
            ->setValue(static::OPTION_VALUE_FIRST)
            ->setLabel('First');

        $dataExchangeStepConfigurationTransfer = (new DataExchangeStepConfigurationTransfer())
            ->setConfigurationKey($this->configurationKey)
            ->setConfigurationName('Demo format')
            ->setConfigurationDescription(static::CONFIGURATION_DESCRIPTION)
            ->setIsConfigurationRequired($this->isConfigurationRequired)
            ->setDefaultConfigurationOption($firstDataExchangeStepConfigurationOptionTransfer);

        if ($this->optionsDataSourceUrl !== null) {
            $dataExchangeStepConfigurationTransfer
                ->setConfigurationType(ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_AUTOCOMPLETE)
                ->setOptionsDataSourceUrl($this->optionsDataSourceUrl);

            return $this->createStepConfigurationCollection($dataExchangeStepConfigurationTransfer);
        }

        $dataExchangeStepConfigurationTransfer
            ->setConfigurationType(ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_RADIO)
            ->addConfigurationOption($firstDataExchangeStepConfigurationOptionTransfer)
            ->addConfigurationOption(
                (new DataExchangeStepConfigurationOptionTransfer())
                    ->setValue(static::OPTION_VALUE_SECOND)
                    ->setLabel('Second')
                    ->setDescription(static::OPTION_DESCRIPTION_SECOND),
            );

        return $this->createStepConfigurationCollection($dataExchangeStepConfigurationTransfer);
    }

    protected function createStepConfigurationCollection(
        DataExchangeStepConfigurationTransfer $dataExchangeStepConfigurationTransfer
    ): DataExchangeStepConfigurationCollectionTransfer {
        return (new DataExchangeStepConfigurationCollectionTransfer())
            ->setStepKey($this->stepKey)
            ->setStepName('Demo')
            ->addConfiguration($dataExchangeStepConfigurationTransfer);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getReceivedImportJobConfigurations(): array
    {
        return $this->receivedImportJobConfigurations;
    }
}
