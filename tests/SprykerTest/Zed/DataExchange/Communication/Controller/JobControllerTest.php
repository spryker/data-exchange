<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\DataExchange\Communication\Controller;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ImportJobConditionsTransfer;
use Generated\Shared\Transfer\ImportJobCriteriaTransfer;
use Generated\Shared\Transfer\ImportJobTransfer;
use Orm\Zed\DataExchange\Persistence\SpyImportJobQuery;
use Spryker\Zed\DataExchange\Communication\Controller\JobController;
use Spryker\Zed\DataExchange\Communication\DataExchangeCommunicationFactory;
use Spryker\Zed\DataExchange\Communication\Form\ImportJobForm;
use Spryker\Zed\DataExchange\DataExchangeDependencyProvider;
use SprykerTest\Zed\DataExchange\DataExchangeCommunicationTester;
use SprykerTest\Zed\DataExchange\Plugin\DemoCsvImportSchemaPlugin;
use SprykerTest\Zed\DataExchange\Plugin\DemoFormatConfigurationImportStep;
use SprykerTest\Zed\DataExchange\Plugin\DemoMultiselectConfigurationImportStep;
use SprykerTest\Zed\DataExchange\Plugin\DemoPlainImportStep;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\Util\StringUtil;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Validator\Validation;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group DataExchange
 * @group Communication
 * @group Controller
 * @group JobControllerTest
 * Add your own group annotations below this line
 */
class JobControllerTest extends Unit
{
    public const string TYPE_OTHER = 'demo-csv-other';

    protected const string TAB_NAME_GENERAL = 'general';

    protected const string TYPE_UNKNOWN = 'unknown-type';

    protected const string URL_OPTIONS = '/demo/suggest';

    protected const string AUTOCOMPLETE_VALUE = 'found-by-search-42';

    protected const string BLOCK_PREFIX_SELECT2 = 'select2';

    protected const string ATTRIBUTE_AUTOCOMPLETE_URL = 'data-autocomplete-url';

    protected const string URL_JOB_CREATE = '/data-exchange/job/create';

    protected const string STEP_KEY_OTHER_TYPE = 'demo_other_type';

    protected const string CONFIGURATION_KEY_OTHER_TYPE = 'demo_other_type_format';

    protected const int ID_IMPORT_JOB_UNKNOWN = 999999999;

    protected const string ERROR_MESSAGE_IMPORT_JOB_DOES_NOT_EXIST_FORMAT = 'Import job with ID %d does not exist.';

    protected const string RUN_TABLE_IDENTIFIER_FORMAT = 'import-job-run-table-%d';

    protected DataExchangeCommunicationTester $tester;

    public function testCreateActionPreselectsTheDefaultOptionOnANewJob(): void
    {
        // Arrange
        $this->registerSchemaPlugin([new DemoFormatConfigurationImportStep()]);

        // Act
        $viewData = $this->createJobController()->createAction(new Request());

        // Assert
        $this->assertSame(
            DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST,
            $this->getConfigurationFormView($viewData)[DemoFormatConfigurationImportStep::STEP_KEY][DemoFormatConfigurationImportStep::CONFIGURATION_KEY]->vars['value'],
        );
    }

    public function testCreateActionMarksOnlyARequiredConfigurationAsRequired(): void
    {
        // Arrange
        $this->registerSchemaPlugin([
            new DemoFormatConfigurationImportStep(),
            new DemoFormatConfigurationImportStep(DemoFormatConfigurationImportStep::OPTIONAL_STEP_KEY, DemoFormatConfigurationImportStep::OPTIONAL_CONFIGURATION_KEY, false),
        ]);

        // Act
        $viewData = $this->createJobController()->createAction(new Request());

        // Assert
        $configurationFormView = $this->getConfigurationFormView($viewData);
        $this->assertTrue($configurationFormView[DemoFormatConfigurationImportStep::STEP_KEY][DemoFormatConfigurationImportStep::CONFIGURATION_KEY]->vars['required']);
        $this->assertFalse($configurationFormView[DemoFormatConfigurationImportStep::OPTIONAL_STEP_KEY][DemoFormatConfigurationImportStep::OPTIONAL_CONFIGURATION_KEY]->vars['required']);
    }

    public function testCreateActionPassesTheHelpTextAndTheOptionDescriptionsToTheField(): void
    {
        // Arrange
        $this->registerSchemaPlugin([new DemoFormatConfigurationImportStep()]);

        // Act
        $viewData = $this->createJobController()->createAction(new Request());

        // Assert
        $fieldView = $this->getConfigurationFormView($viewData)[DemoFormatConfigurationImportStep::STEP_KEY][DemoFormatConfigurationImportStep::CONFIGURATION_KEY];
        $this->assertSame(DemoFormatConfigurationImportStep::CONFIGURATION_DESCRIPTION, $fieldView->vars['help']);
        $this->assertSame(
            [DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND => DemoFormatConfigurationImportStep::OPTION_DESCRIPTION_SECOND],
            $fieldView->vars['choice_descriptions'],
        );
    }

    public function testCreateActionRendersAnAutocompleteConfigurationAsASearchableSelectWithTheDefaultValue(): void
    {
        // Arrange
        $this->registerSchemaPlugin([
            new DemoFormatConfigurationImportStep(DemoFormatConfigurationImportStep::STEP_KEY, DemoFormatConfigurationImportStep::CONFIGURATION_KEY, true, static::URL_OPTIONS),
        ]);

        // Act
        $viewData = $this->createJobController()->createAction(new Request());

        // Assert
        $fieldView = $this->getConfigurationFormView($viewData)[DemoFormatConfigurationImportStep::STEP_KEY][DemoFormatConfigurationImportStep::CONFIGURATION_KEY];
        $this->assertContains(static::BLOCK_PREFIX_SELECT2, $fieldView->vars['block_prefixes']);
        $this->assertSame(static::URL_OPTIONS, $fieldView->vars['attr'][static::ATTRIBUTE_AUTOCOMPLETE_URL]);
        $this->assertSame(DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST, $fieldView->vars['value']);
    }

    public function testCreateActionStoresAnAutocompleteValueThatIsNotAmongTheStaticOptions(): void
    {
        // Arrange
        $this->registerSchemaPlugin([
            new DemoFormatConfigurationImportStep(DemoFormatConfigurationImportStep::STEP_KEY, DemoFormatConfigurationImportStep::CONFIGURATION_KEY, true, static::URL_OPTIONS),
        ]);
        $jobName = 'Autocomplete job ' . uniqid();

        // Act
        $response = $this->createJobController()->createAction(
            $this->createSubmitRequest($jobName, [DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => static::AUTOCOMPLETE_VALUE]]),
        );

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(
            [DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => static::AUTOCOMPLETE_VALUE]],
            $this->findImportJobByName($jobName)?->getConfiguration(),
        );
    }

    public function testCreateActionBuildsOnlyTheConfigurationOfTheFirstTypeOnANewJob(): void
    {
        // Arrange
        $this->registerSchemaPluginsOfTwoTypes();

        // Act
        $viewData = $this->createJobController()->createAction(new Request());

        // Assert
        $configurationFormView = $this->getConfigurationFormView($viewData);
        $this->assertSame([DemoFormatConfigurationImportStep::STEP_KEY], array_keys($configurationFormView->children));
        $this->assertSame([DemoFormatConfigurationImportStep::CONFIGURATION_KEY], array_keys($configurationFormView[DemoFormatConfigurationImportStep::STEP_KEY]->children));
    }

    public function testConfigurationActionReturnsTheFieldsOfTheTypeWithTheDefaultOptionPreselected(): void
    {
        // Arrange
        $this->registerSchemaPluginsOfTwoTypes();

        // Act
        $viewData = $this->createJobController()->configurationAction(new Request([JobController::PARAM_TYPE => static::TYPE_OTHER]));

        // Assert
        $this->assertSame([static::STEP_KEY_OTHER_TYPE], array_keys($viewData['configurationFormView']->children));
        $this->assertSame([static::CONFIGURATION_KEY_OTHER_TYPE], array_keys($viewData['configurationFormView'][static::STEP_KEY_OTHER_TYPE]->children));
        $this->assertSame(
            DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST,
            $viewData['configurationFormView'][static::STEP_KEY_OTHER_TYPE][static::CONFIGURATION_KEY_OTHER_TYPE]->vars['value'],
        );
    }

    /**
     * @dataProvider typeWithoutConfigurationDataProvider
     *
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface> $importSteps
     */
    public function testConfigurationActionReturnsNoFieldsForATypeWithoutConfiguration(array $importSteps, string $type): void
    {
        // Arrange
        $this->registerSchemaPlugin($importSteps);

        // Act
        $viewData = $this->createJobController()->configurationAction(new Request([JobController::PARAM_TYPE => $type]));

        // Assert
        $this->assertCount(0, $viewData['configurationFormView']->children);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function typeWithoutConfigurationDataProvider(): array
    {
        return [
            'type without configurable steps' => [[new DemoPlainImportStep()], DemoCsvImportSchemaPlugin::TYPE],
            'unknown type' => [[new DemoFormatConfigurationImportStep()], static::TYPE_UNKNOWN],
        ];
    }

    public function testCreateActionReturnsNoConfigurationFieldsForATypeWithoutConfigurableSteps(): void
    {
        // Arrange
        $this->registerSchemaPlugin([new DemoPlainImportStep()]);

        // Act
        $viewData = $this->createJobController()->createAction(new Request());

        // Assert
        $this->assertCount(0, $this->getConfigurationFormView($viewData)->children);
    }

    public function testCreateActionIgnoresSubmittedConfigurationOfAnotherType(): void
    {
        // Arrange
        $this->registerSchemaPluginsOfTwoTypes();
        $jobName = 'Selected type job ' . uniqid();

        // Act
        $response = $this->createJobController()->createAction($this->createSubmitRequest($jobName, [
            DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND],
            static::STEP_KEY_OTHER_TYPE => [static::CONFIGURATION_KEY_OTHER_TYPE => DemoFormatConfigurationImportStep::OPTION_VALUE_FIRST],
        ]));

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(
            [DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND]],
            $this->findImportJobByName($jobName)?->getConfiguration(),
        );
    }

    public function testCreateActionPassesTheDisabledOptionsToTheField(): void
    {
        // Arrange
        $this->registerSchemaPlugin([new DemoMultiselectConfigurationImportStep(false, true)]);

        // Act
        $viewData = $this->createJobController()->createAction(new Request());

        // Assert
        $fieldView = $this->getConfigurationFormView($viewData)[DemoMultiselectConfigurationImportStep::STEP_KEY][DemoMultiselectConfigurationImportStep::CONFIGURATION_KEY];
        $this->assertSame([DemoMultiselectConfigurationImportStep::OPTION_VALUE_DISABLED], $fieldView->vars['disabled_choices']);
    }

    public function testCreateActionStoresAnEmptyListWhenNoOptionOfAnOptionalMultiselectIsChecked(): void
    {
        // Arrange
        $this->registerSchemaPlugin([new DemoMultiselectConfigurationImportStep(false)]);
        $jobName = 'Empty multiselect job ' . uniqid();

        // Act
        $response = $this->createJobController()->createAction($this->createSubmitRequest($jobName, []));

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(
            [DemoMultiselectConfigurationImportStep::STEP_KEY => [DemoMultiselectConfigurationImportStep::CONFIGURATION_KEY => []]],
            $this->findImportJobByName($jobName)?->getConfiguration(),
        );
    }

    public function testCreateActionStoresTheConfigurationOfTheSubmittedType(): void
    {
        // Arrange
        $this->registerSchemaPluginsOfTwoTypes();
        $jobName = 'Other type job ' . uniqid();

        // Act
        $response = $this->createJobController()->createAction($this->createSubmitRequest(
            $jobName,
            [static::STEP_KEY_OTHER_TYPE => [static::CONFIGURATION_KEY_OTHER_TYPE => DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND]],
            static::TYPE_OTHER,
        ));

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(
            [static::STEP_KEY_OTHER_TYPE => [static::CONFIGURATION_KEY_OTHER_TYPE => DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND]],
            $this->findImportJobByName($jobName)?->getConfiguration(),
        );
    }

    public function testCreateActionRendersTheFormAgainAndCreatesNoJobWhenTheConfigurationIsRejected(): void
    {
        // Arrange
        $this->registerSchemaPlugin([new DemoFormatConfigurationImportStep()]);
        $jobName = 'Unconfigured job ' . uniqid();

        // Act
        $viewData = $this->createJobController()->createAction($this->createSubmitRequest($jobName, []));

        // Assert
        $this->assertIsArray($viewData);
        $this->assertNull($this->findImportJobByName($jobName));
        $this->assertNotEmpty($this->tester->getStoredErrorMessages());
    }

    public function testCreateActionRendersTheSubmittedTypeAgainWhenItsConfigurationIsRejected(): void
    {
        // Arrange
        $this->registerSchemaPluginsOfTwoTypes();

        // Act
        $viewData = $this->createJobController()->createAction(
            $this->createSubmitRequest('Unconfigured other job ' . uniqid(), [], static::TYPE_OTHER),
        );

        // Assert
        $this->assertIsArray($viewData);
        $configurationFormView = $this->getConfigurationFormView($viewData);
        $this->assertSame([static::STEP_KEY_OTHER_TYPE], array_keys($configurationFormView->children));
        $this->assertSame([static::CONFIGURATION_KEY_OTHER_TYPE], array_keys($configurationFormView[static::STEP_KEY_OTHER_TYPE]->children));
        $this->assertNotEmpty($this->tester->getStoredErrorMessages());
    }

    /**
     * @dataProvider generalTabRequestDataProvider
     */
    public function testCreateActionOpensTheGeneralTab(Request $request): void
    {
        // Arrange
        $this->registerSchemaPlugin([new DemoFormatConfigurationImportStep()]);

        // Act
        $viewData = $this->createJobController()->createAction($request);

        // Assert
        $this->assertIsArray($viewData);
        $this->assertSame(static::TAB_NAME_GENERAL, $viewData['importJobFormTabs']->getActiveTabName());
    }

    /**
     * @return array<string, array<\Symfony\Component\HttpFoundation\Request>>
     */
    public function generalTabRequestDataProvider(): array
    {
        return [
            'new job' => [new Request()],
            'invalid general field' => [$this->createSubmitRequest('', [])],
            'configuration rejected by the facade' => [$this->createSubmitRequest('Unconfigured job', [])],
        ];
    }

    public function testViewActionRedirectsToTheJobListWhenNoJobIsGiven(): void
    {
        // Act
        $response = $this->createJobController()->viewAction(new Request());

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(DataExchangeCommunicationTester::URL_JOB_INDEX, $response->getTargetUrl());
    }

    public function testViewActionRedirectsToTheJobListWithAnErrorWhenTheJobDoesNotExist(): void
    {
        // Act
        $response = $this->createJobController()->viewAction(new Request([DataExchangeCommunicationTester::PARAM_ID_IMPORT_JOB => static::ID_IMPORT_JOB_UNKNOWN]));

        // Assert
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(DataExchangeCommunicationTester::URL_JOB_INDEX, $response->getTargetUrl());
        $this->assertContains(sprintf(static::ERROR_MESSAGE_IMPORT_JOB_DOES_NOT_EXIST_FORMAT, static::ID_IMPORT_JOB_UNKNOWN), $this->tester->getStoredErrorMessages());
    }

    public function testViewActionReturnsTheJobItsOptionSectionsAndItsRunTable(): void
    {
        // Arrange
        $this->registerSchemaPlugin([new DemoFormatConfigurationImportStep()]);
        $idImportJob = $this->tester->haveImportJob([
            ImportJobTransfer::TYPE => DemoCsvImportSchemaPlugin::TYPE,
            ImportJobTransfer::CONFIGURATION => [DemoFormatConfigurationImportStep::STEP_KEY => [DemoFormatConfigurationImportStep::CONFIGURATION_KEY => DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND]],
        ])->getIdImportJobOrFail();
        $this->tester->setTableRenderingServices();

        // Act
        $viewData = $this->createJobController()->viewAction(new Request([DataExchangeCommunicationTester::PARAM_ID_IMPORT_JOB => $idImportJob]));

        // Assert
        $this->assertIsArray($viewData);
        $this->assertSame($idImportJob, $viewData['importJob']->getIdImportJob());
        $this->assertSame(
            [$this->tester->buildDemoFormatSectionView(DemoFormatConfigurationImportStep::STEP_KEY, DemoFormatConfigurationImportStep::OPTION_VALUE_SECOND, 'Second', DemoFormatConfigurationImportStep::OPTION_DESCRIPTION_SECOND)],
            $viewData['configurationSections'],
        );
        $this->assertStringContainsString(sprintf(static::RUN_TABLE_IDENTIFIER_FORMAT, $idImportJob), $viewData['runTable']);
    }

    /**
     * @param array<\Spryker\Zed\DataExchangeExtension\Dependency\Plugin\ImportStepInterface> $importSteps
     */
    protected function registerSchemaPlugin(array $importSteps): void
    {
        $this->tester->setDependency(
            DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA,
            [new DemoCsvImportSchemaPlugin($importSteps)],
        );
    }

    protected function registerSchemaPluginsOfTwoTypes(): void
    {
        $otherTypeSchemaPlugin = new class ([new DemoFormatConfigurationImportStep(static::STEP_KEY_OTHER_TYPE, static::CONFIGURATION_KEY_OTHER_TYPE)]) extends DemoCsvImportSchemaPlugin {
            public function getType(): string
            {
                return JobControllerTest::TYPE_OTHER;
            }
        };

        $this->tester->setDependency(
            DataExchangeDependencyProvider::PLUGINS_IMPORT_SCHEMA,
            [new DemoCsvImportSchemaPlugin([new DemoFormatConfigurationImportStep()]), $otherTypeSchemaPlugin],
        );
    }

    protected function createJobController(): JobController
    {
        $this->tester->setDependency(
            DataExchangeCommunicationFactory::FORM_FACTORY,
            Forms::createFormFactoryBuilder()
                ->addExtension(new HttpFoundationExtension())
                ->addExtension(new ValidatorExtension(Validation::createValidator()))
                ->getFormFactory(),
        );

        return (new JobController())->setApplication($this->tester->getApplicationContainerWithMessenger());
    }

    /**
     * @param array<string, array<string, string>> $configuration
     */
    protected function createSubmitRequest(string $jobName, array $configuration, string $type = DemoCsvImportSchemaPlugin::TYPE): Request
    {
        return Request::create(static::URL_JOB_CREATE, Request::METHOD_POST, [
            StringUtil::fqcnToBlockPrefix(ImportJobForm::class) => [
                ImportJobForm::FIELD_NAME => $jobName,
                ImportJobForm::FIELD_TYPE => $type,
                ImportJobForm::FIELD_CONFIGURATION => $configuration,
            ],
        ]);
    }

    /**
     * @param \Symfony\Component\HttpFoundation\Response|array<string, mixed> $viewData
     */
    protected function getConfigurationFormView(Response|array $viewData): FormView
    {
        $this->assertIsArray($viewData);

        return $viewData['form'][ImportJobForm::FIELD_CONFIGURATION];
    }

    protected function findImportJobByName(string $jobName): ?ImportJobTransfer
    {
        $importJobEntity = SpyImportJobQuery::create()->findOneByName($jobName);

        if ($importJobEntity === null) {
            return null;
        }

        $importJobCriteriaTransfer = (new ImportJobCriteriaTransfer())
            ->setImportJobConditions((new ImportJobConditionsTransfer())->addIdImportJob($importJobEntity->getIdImportJob()));

        return $this->tester->getFacade()->getImportJobCollection($importJobCriteriaTransfer)->getImportJobs()->getIterator()->current() ?: null;
    }
}
