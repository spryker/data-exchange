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

class DemoMultiselectConfigurationImportStep implements ImportStepInterface, ConfigurableDataExchangeStepInterface
{
    public const string STEP_KEY = 'demo_roles';

    public const string CONFIGURATION_KEY = 'demo_role_names';

    public const string CONFIGURATION_NAME = 'Demo roles';

    public const string OPTION_VALUE_FIRST = 'first-role';

    public const string OPTION_VALUE_SECOND = 'second-role';

    public const string OPTION_LABEL_FIRST = 'First role';

    public const string OPTION_LABEL_SECOND = 'Second role';

    public const string OPTION_VALUE_DISABLED = 'disabled-role';

    public const string OPTION_LABEL_DISABLED = 'Disabled role';

    public function __construct(
        protected bool $isConfigurationRequired = true,
        protected bool $hasDisabledOption = false,
    ) {
    }

    public function executeBatch(ImportStepRequestTransfer $importStepRequestTransfer): ImportStepResponseTransfer
    {
        return (new ImportStepResponseTransfer())->setIsSuccessful(true);
    }

    public function getStepConfiguration(): DataExchangeStepConfigurationCollectionTransfer
    {
        $dataExchangeStepConfigurationTransfer = (new DataExchangeStepConfigurationTransfer())
            ->setConfigurationKey(static::CONFIGURATION_KEY)
            ->setConfigurationName(static::CONFIGURATION_NAME)
            ->setConfigurationType(ConfigurableDataExchangeStepInterface::CONFIGURATION_TYPE_MULTISELECT)
            ->setIsConfigurationRequired($this->isConfigurationRequired)
            ->addConfigurationOption((new DataExchangeStepConfigurationOptionTransfer())->setValue(static::OPTION_VALUE_FIRST)->setLabel(static::OPTION_LABEL_FIRST))
            ->addConfigurationOption((new DataExchangeStepConfigurationOptionTransfer())->setValue(static::OPTION_VALUE_SECOND)->setLabel(static::OPTION_LABEL_SECOND))
            ->addDefaultConfigurationValue(static::OPTION_VALUE_FIRST)
            ->addDefaultConfigurationValue(static::OPTION_VALUE_SECOND);

        if ($this->hasDisabledOption) {
            $dataExchangeStepConfigurationTransfer->addConfigurationOption(
                (new DataExchangeStepConfigurationOptionTransfer())->setValue(static::OPTION_VALUE_DISABLED)->setLabel(static::OPTION_LABEL_DISABLED)->setIsDisabled(true),
            );
        }

        return (new DataExchangeStepConfigurationCollectionTransfer())
            ->setStepKey(static::STEP_KEY)
            ->setStepName('Demo roles step')
            ->addConfiguration($dataExchangeStepConfigurationTransfer);
    }
}
