<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Unit\EventListener;

use LiquidLight\Anthology\Controller\AnthologyController;
use LiquidLight\Anthology\EventListener\RestrictFlexFormConfigurationEventListener;
use LiquidLight\Anthology\Tests\Fixtures\Controller\SatelliteController;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use RuntimeException;
use TYPO3\CMS\Core\Cache\Backend\TransientMemoryBackend;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Cache\Frontend\VariableFrontend;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Configuration\Tca\TcaMigration;
use TYPO3\CMS\Core\Configuration\Tca\TcaPreparation;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Service\FlexFormService;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Event\Configuration\BeforeFlexFormConfigurationOverrideEvent;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

/**
 * @covers \LiquidLight\Anthology\EventListener\RestrictFlexFormConfigurationEventListener
 */
class RestrictFlexFormConfigurationEventListenerTest extends TestCase
{
	private const VIEW_PLUGIN_XML = __DIR__ . '/../../../Configuration/FlexForms/ViewPlugin.xml';

	/**
	 * Mirrors how a satellite extension adds its own fields to the data structure
	 * (e.g. ll_anthology_news via AfterFlexFormDataStructureParsedEvent)
	 */
	private const SATELLITE_FIELDS = [
		'sheets' => [
			'sDisplay' => [
				'ROOT' => [
					'el' => [
						'settings.relatedNewsFallbackCount' => [
							'config' => ['type' => 'number'],
						],
					],
				],
			],
		],
	];

	/**
	 * FlexForm XML as stored in `pi_flexform`, with values for fields the data
	 * structure defines, plus values it does not
	 */
	private const FLEXFORM_XML = <<<'XML'
		<?xml version="1.0" encoding="utf-8" standalone="yes" ?>
		<T3FlexForms>
			<data>
				<sheet index="sDEF">
					<language index="lDEF">
						<field index="settings.mode">
							<value index="vDEF">list</value>
						</field>
						<field index="settings.repository">
							<value index="vDEF">Vendor\Extension\Domain\Repository\RecordRepository</value>
						</field>
						<field index="settings.view.templateRootPaths.100">
							<value index="vDEF">fileadmin/injected/Templates/</value>
						</field>
						<field index="settings.view.record.partialRootPaths.100">
							<value index="vDEF">fileadmin/injected/Partials/</value>
						</field>
						<field index="settings.undefinedSetting">
							<value index="vDEF">undefined</value>
						</field>
						<field index="view.layoutRootPaths.100">
							<value index="vDEF">fileadmin/injected/Layouts/</value>
						</field>
						<field index="persistence.storagePid">
							<value index="vDEF">999</value>
						</field>
					</language>
				</sheet>
				<sheet index="sDisplay">
					<language index="lDEF">
						<field index="settings.itemsPerPage">
							<value index="vDEF">12</value>
						</field>
						<field index="settings.template">
							<value index="vDEF">Grid</value>
						</field>
						<field index="settings.relatedNewsFallbackCount">
							<value index="vDEF">3</value>
						</field>
					</language>
				</sheet>
			</data>
		</T3FlexForms>
		XML;

	private const EXPECTED_CONFIGURATION = [
		'settings' => [
			'mode' => 'list',
			'repository' => 'Vendor\\Extension\\Domain\\Repository\\RecordRepository',
			'itemsPerPage' => '12',
			'template' => 'Grid',
		],
	];

	protected function setUp(): void
	{
		parent::setUp();

		// GeneralUtility::xml2array(), used to read FlexForm XML, caches in "runtime"
		$cacheManager = new CacheManager();
		$cacheManager->setCacheConfigurations([
			'runtime' => [
				'frontend' => VariableFrontend::class,
				'backend' => TransientMemoryBackend::class,
			],
		]);
		GeneralUtility::setSingletonInstance(CacheManager::class, $cacheManager);
	}

	protected function tearDown(): void
	{
		GeneralUtility::purgeInstances();

		parent::tearDown();
	}

	public function testDropsValuesTheDataStructureDoesNotDefine(): void
	{
		$listener = $this->createListener($requestedSignatures);
		$event = $this->createEvent($this->createFrameworkConfiguration());

		$listener($event);

		self::assertEquals(self::EXPECTED_CONFIGURATION, $event->getFlexFormConfiguration());
		self::assertSame(['llanthology_anthologyview'], $requestedSignatures);
	}

	public function testIgnoresTemplatePathsInjectedThroughSettingsView(): void
	{
		$listener = $this->createListener($requestedSignatures);
		$event = $this->createEvent($this->createFrameworkConfiguration());

		$listener($event);

		self::assertArrayNotHasKey('view', $event->getFlexFormConfiguration()['settings']);
		self::assertArrayNotHasKey('view', $event->getFlexFormConfiguration());
		self::assertArrayNotHasKey('persistence', $event->getFlexFormConfiguration());
	}

	public function testDropsSettingsViewEvenWhenTheDataStructureDefinesIt(): void
	{
		$listener = $this->createListener(
			$requestedSignatures,
			[
				'sheets' => [
					'sDEF' => [
						'ROOT' => [
							'el' => [
								'settings.mode' => [],
								'settings.view.templateRootPaths.100' => [],
							],
						],
					],
				],
			]
		);
		$event = $this->createEvent($this->createFrameworkConfiguration());

		$listener($event);

		self::assertSame(['settings' => ['mode' => 'list']], $event->getFlexFormConfiguration());
	}

	public function testKeepsTemplatePathsConfiguredInTypoScript(): void
	{
		$typoScriptView = [
			'templateRootPaths' => [20 => 'EXT:site_package/Resources/Private/Templates/Anthology/'],
			'record' => [
				'partialRootPaths' => [20 => 'EXT:site_package/Resources/Private/Partials/Record/'],
			],
		];

		$frameworkConfiguration = $this->createFrameworkConfiguration();
		$frameworkConfiguration['settings']['view'] = $typoScriptView;

		$listener = $this->createListener($requestedSignatures);
		$event = $this->createEvent($frameworkConfiguration);

		$listener($event);

		// Merge the same way FrontendConfigurationManager does after the event
		$settings = $frameworkConfiguration['settings'];
		ArrayUtility::mergeRecursiveWithOverrule($settings, $event->getFlexFormConfiguration()['settings']);

		self::assertSame($typoScriptView, $settings['view']);
		self::assertSame('list', $settings['mode']);
	}

	public function testRestrictsSatellitePluginsAndKeepsTheirOwnFields(): void
	{
		$listener = $this->createListener(
			$requestedSignatures,
			$this->getViewPluginDataStructure(self::SATELLITE_FIELDS)
		);
		$event = $this->createEvent(
			$this->createFrameworkConfiguration(
				'LlAnthologyNews',
				'AnthologyNewsView',
				SatelliteController::class
			)
		);

		$listener($event);

		self::assertEquals(
			array_merge_recursive(
				self::EXPECTED_CONFIGURATION,
				['settings' => ['relatedNewsFallbackCount' => '3']]
			),
			$event->getFlexFormConfiguration()
		);
		self::assertSame(['llanthologynews_anthologynewsview'], $requestedSignatures);
	}

	public function testLeavesOtherPluginsUntouched(): void
	{
		$listener = $this->createListener($requestedSignatures);
		$event = $this->createEvent(
			$this->createFrameworkConfiguration(
				'OtherExtension',
				'OtherPlugin',
				ActionController::class
			)
		);
		$original = $event->getFlexFormConfiguration();

		$listener($event);

		self::assertSame($original, $event->getFlexFormConfiguration());
		self::assertSame([], $requestedSignatures);
	}

	public function testIgnoresAllValuesWhenTheDataStructureCannotBeResolved(): void
	{
		$listener = $this->createListener($requestedSignatures, null);
		$event = $this->createEvent($this->createFrameworkConfiguration());

		$listener($event);

		self::assertSame([], $event->getFlexFormConfiguration());
	}

	public function testResolvesTheDataStructureOncePerPlugin(): void
	{
		$listener = $this->createListener($requestedSignatures);

		$listener($this->createEvent($this->createFrameworkConfiguration()));
		$listener($this->createEvent($this->createFrameworkConfiguration()));

		self::assertSame(['llanthology_anthologyview'], $requestedSignatures);
	}

	/**
	 * @param ?string[] $requestedSignatures Plugin signatures the data structure was requested for
	 * @param ?array $dataStructure Defaults to ViewPlugin.xml; null simulates a data structure that cannot be resolved
	 */
	private function createListener(?array &$requestedSignatures, ?array $dataStructure = []): RestrictFlexFormConfigurationEventListener
	{
		$requestedSignatures = [];

		if ($dataStructure === []) {
			$dataStructure = $this->getViewPluginDataStructure();
		}

		return new class (
			new FlexFormTools(
				$this->createMock(EventDispatcherInterface::class),
				new TcaMigration(),
				new TcaPreparation()
			),
			$this->createMock(TcaSchemaFactory::class),
			$requestedSignatures,
			$dataStructure
		) extends RestrictFlexFormConfigurationEventListener {
			public function __construct(
				FlexFormTools $flexFormTools,
				TcaSchemaFactory $tcaSchemaFactory,
				private array &$requestedSignatures,
				private readonly ?array $dataStructure
			) {
				parent::__construct($flexFormTools, $tcaSchemaFactory);
			}

			protected function getDataStructure(string $pluginSignature): array
			{
				$this->requestedSignatures[] = $pluginSignature;

				return $this->dataStructure
					?? throw new RuntimeException('No data structure', 1765800000);
			}
		};
	}

	private function createEvent(array $frameworkConfiguration): BeforeFlexFormConfigurationOverrideEvent
	{
		// FlexFormService is a readonly class alias, which PHPUnit's mock
		// generator cannot double; a real instance is used instead.
		$flexFormConfiguration = (new FlexFormService(
			$this->createMock(EventDispatcherInterface::class),
			new TcaMigration(),
			new TcaPreparation()
		))->convertFlexFormContentToArray(self::FLEXFORM_XML);

		return new BeforeFlexFormConfigurationOverrideEvent(
			$frameworkConfiguration,
			$flexFormConfiguration,
			$flexFormConfiguration
		);
	}

	private function createFrameworkConfiguration(
		string $extensionName = 'LlAnthology',
		string $pluginName = 'AnthologyView',
		string $controllerClassName = AnthologyController::class
	): array {
		return [
			'extensionName' => $extensionName,
			'pluginName' => $pluginName,
			'controllerConfiguration' => [
				$controllerClassName => [
					'className' => $controllerClassName,
					'alias' => 'Anthology',
					'actions' => ['view', 'list', 'single'],
				],
			],
			'settings' => [],
		];
	}

	private function getViewPluginDataStructure(array $additions = []): array
	{
		$dataStructure = GeneralUtility::xml2array((string)file_get_contents(self::VIEW_PLUGIN_XML));
		ArrayUtility::mergeRecursiveWithOverrule($dataStructure, $additions);

		return $dataStructure;
	}
}
