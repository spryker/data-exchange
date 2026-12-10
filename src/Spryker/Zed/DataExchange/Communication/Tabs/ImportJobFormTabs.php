<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\DataExchange\Communication\Tabs;

use Generated\Shared\Transfer\TabItemTransfer;
use Generated\Shared\Transfer\TabsViewTransfer;
use Spryker\Zed\DataExchange\Communication\Form\ImportJobForm;
use Spryker\Zed\Gui\Communication\Tabs\AbstractTabs;
use Symfony\Component\Form\FormInterface;

class ImportJobFormTabs extends AbstractTabs
{
    protected const string TAB_NAME_GENERAL = 'general';

    protected const string TAB_TITLE_GENERAL = 'General';

    protected const string TAB_TEMPLATE_GENERAL = '@DataExchange/_partials/job-general-tab.twig';

    protected const string TAB_NAME_CONFIGURATION = 'configuration';

    protected const string TAB_TITLE_CONFIGURATION = 'Options';

    protected const string TAB_TEMPLATE_CONFIGURATION = '@DataExchange/_partials/job-configuration-tab.twig';

    protected const array GENERAL_FIELDS = [
        ImportJobForm::FIELD_NAME,
        ImportJobForm::FIELD_DESCRIPTION,
        ImportJobForm::FIELD_TYPE,
    ];

    public function __construct(protected FormInterface $importJobForm)
    {
    }

    protected function build(TabsViewTransfer $tabsViewTransfer): TabsViewTransfer
    {
        return $tabsViewTransfer
            ->addTab($this->createTabItemTransfer(static::TAB_NAME_GENERAL, static::TAB_TITLE_GENERAL, static::TAB_TEMPLATE_GENERAL))
            ->addTab($this->createTabItemTransfer(static::TAB_NAME_CONFIGURATION, static::TAB_TITLE_CONFIGURATION, static::TAB_TEMPLATE_CONFIGURATION))
            ->setActiveTabName($this->isOnlyConfigurationInvalid() ? static::TAB_NAME_CONFIGURATION : static::TAB_NAME_GENERAL)
            ->setIsNavigable(false);
    }

    protected function isOnlyConfigurationInvalid(): bool
    {
        if (!$this->importJobForm->isSubmitted() || $this->importJobForm->get(ImportJobForm::FIELD_CONFIGURATION)->isValid()) {
            return false;
        }

        foreach (static::GENERAL_FIELDS as $generalField) {
            if (!$this->importJobForm->get($generalField)->isValid()) {
                return false;
            }
        }

        return true;
    }

    protected function createTabItemTransfer(string $name, string $title, string $template): TabItemTransfer
    {
        return (new TabItemTransfer())
            ->setName($name)
            ->setTitle($title)
            ->setTemplate($template);
    }
}
