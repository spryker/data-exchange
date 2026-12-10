<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange;

use Codeception\Actor;
use Spryker\Service\Container\ContainerInterface;
use Spryker\Shared\Kernel\Container\GlobalContainer;
use Spryker\Zed\DataExchange\Communication\Builder\ImportJobConfigurationViewBuilder;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;

/**
 * Inherited Methods
 *
 * @method void wantTo($text)
 * @method void wantToTest($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method void pause($vars = [])
 * @method \Spryker\Zed\DataExchange\Business\DataExchangeFacadeInterface getFacade(?string $moduleName = null)
 *
 * @SuppressWarnings(\SprykerTest\Zed\DataExchange\PHPMD)
 */
class DataExchangeCommunicationTester extends Actor
{
    use _generated\DataExchangeCommunicationTesterActions;

    public const string URL_JOB_INDEX = '/data-exchange/job/index';

    public const string PARAM_ID_IMPORT_JOB = 'idImportJob';

    protected const string STEP_NAME_DEMO = 'Demo';

    protected const string CONFIGURATION_NAME_DEMO = 'Demo format';

    protected const string SERVICE_MESSENGER = 'messenger';

    /**
     * @uses \Spryker\Zed\Gui\Communication\Table\AbstractTable::getRequest()
     */
    protected const string SERVICE_REQUEST = 'request';

    /**
     * @uses \Spryker\Zed\Gui\Communication\Table\AbstractTable::SERVICE_TWIG
     */
    protected const string SERVICE_TWIG = 'twig';

    /**
     * @uses \Spryker\Zed\Gui\Communication\Table\AbstractTable::render()
     */
    protected const string TEMPLATE_TABLE = 'index.twig';

    protected const string TEMPLATE_TABLE_CONTENT = '{{ config.tableId }}';

    public function getApplicationContainerWithMessenger(): ContainerInterface
    {
        $container = $this->getContainer();
        $container->set(static::SERVICE_MESSENGER, $this->getLocator()->messenger()->facade());

        return $container;
    }

    public function setTableRenderingServices(): void
    {
        $container = $this->getContainer();
        $container->set(static::SERVICE_REQUEST, new Request());
        $container->set(static::SERVICE_TWIG, new Environment(new ChainLoader([
            new ArrayLoader([static::TEMPLATE_TABLE => static::TEMPLATE_TABLE_CONTENT]),
        ])));

        GlobalContainer::setContainer($container);
    }

    /**
     * @return array<string>
     */
    public function getStoredErrorMessages(): array
    {
        return $this->getLocator()->messenger()->facade()->getStoredMessages()->getErrorMessages();
    }

    /**
     * @return list<array<string, string|null>>
     */
    public function buildDemoFormatConfigurationViews(?string $value, ?string $label, ?string $description): array
    {
        return [[
            ImportJobConfigurationViewBuilder::VIEW_KEY_STEP_NAME => static::STEP_NAME_DEMO,
            ImportJobConfigurationViewBuilder::VIEW_KEY_CONFIGURATION_NAME => static::CONFIGURATION_NAME_DEMO,
            ImportJobConfigurationViewBuilder::VIEW_KEY_VALUE => $value,
            ImportJobConfigurationViewBuilder::VIEW_KEY_LABEL => $label,
            ImportJobConfigurationViewBuilder::VIEW_KEY_DESCRIPTION => $description,
        ]];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildDemoFormatSectionView(string $stepKey, ?string $value, ?string $label, ?string $description): array
    {
        return [
            ImportJobConfigurationViewBuilder::VIEW_KEY_STEP_KEY => $stepKey,
            ImportJobConfigurationViewBuilder::VIEW_KEY_STEP_NAME => static::STEP_NAME_DEMO,
            ImportJobConfigurationViewBuilder::VIEW_KEY_CONFIGURATIONS => $this->buildDemoFormatConfigurationViews($value, $label, $description),
        ];
    }
}
