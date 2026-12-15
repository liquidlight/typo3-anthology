<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\EventListener;

use LiquidLight\Anthology\Controller\AnthologyController;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Throwable;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Extbase\Event\Configuration\BeforeFlexFormConfigurationOverrideEvent;

/**
 * Only keep the FlexForm values that the plugin's FlexForm actually defines,
 * so template paths can't be set through `settings.view`
 *
 * Applies to AnthologyController and any controller extending it
 */
#[AsEventListener]
class RestrictFlexFormConfigurationEventListener implements LoggerAwareInterface
{
	use LoggerAwareTrait;

	private const TABLE_NAME = 'tt_content';

	private const FIELD_NAME = 'pi_flexform';

	/**
	 * @var array<string, string[]>
	 */
	private array $allowedPaths = [];

	public function __construct(
		private readonly FlexFormTools $flexFormTools,
		private readonly TcaSchemaFactory $tcaSchemaFactory
	) {
	}

	public function __invoke(BeforeFlexFormConfigurationOverrideEvent $event): void
	{
		$frameworkConfiguration = $event->getFrameworkConfiguration();

		if (!$this->isAnthologyPlugin($frameworkConfiguration)) {
			return;
		}

		$flexFormConfiguration = $event->getFlexFormConfiguration();
		$restrictedConfiguration = [];

		foreach ($this->getAllowedPaths($this->getPluginSignature($frameworkConfiguration)) as $path) {
			if (ArrayUtility::isValidPath($flexFormConfiguration, $path, '.')) {
				$restrictedConfiguration = ArrayUtility::setValueByPath(
					$restrictedConfiguration,
					$path,
					ArrayUtility::getValueByPath($flexFormConfiguration, $path, '.'),
					'.'
				);
			}
		}

		// Template paths are only ever taken from TypoScript
		if (is_array($restrictedConfiguration['settings'] ?? null)) {
			unset($restrictedConfiguration['settings']['view']);
		}

		$event->setFlexFormConfiguration($restrictedConfiguration);
	}

	/**
	 * Returns the parsed FlexForm data structure of the given plugin
	 */
	protected function getDataStructure(string $pluginSignature): array
	{
		$schema = $this->tcaSchemaFactory->get(self::TABLE_NAME);

		// TYPO3 v13 has no `$schema` parameter and ignores the extra argument,
		// v14 needs it to resolve the data structure from the record type.
		// This line registers the plugin as a `list` plugin, so the data structure
		// key is `<signature>,list` and the signature has to be the `list_type`
		$identifier = $this->flexFormTools->getDataStructureIdentifier(
			$GLOBALS['TCA'][self::TABLE_NAME]['columns'][self::FIELD_NAME] ?? [],
			self::TABLE_NAME,
			self::FIELD_NAME,
			[
				'list_type' => $pluginSignature,
				'CType' => 'list',
			],
			$schema
		);

		return $this->flexFormTools->parseDataStructureByIdentifier($identifier, $schema);
	}

	/**
	 * @return string[] Dot separated paths, e.g. `settings.mode`
	 */
	private function getAllowedPaths(string $pluginSignature): array
	{
		if (isset($this->allowedPaths[$pluginSignature])) {
			return $this->allowedPaths[$pluginSignature];
		}

		try {
			$dataStructure = $this->getDataStructure($pluginSignature);
		} catch (Throwable $exception) {
			// Without a data structure nothing can be trusted, so nothing is kept
			$this->logger?->warning(
				'FlexForm data structure for plugin "{plugin}" could not be resolved, ignoring all FlexForm values: {message}',
				[
					'plugin' => $pluginSignature,
					'message' => $exception->getMessage(),
				]
			);

			$dataStructure = [];
		}

		$paths = [];

		foreach ($dataStructure['sheets'] ?? [] as $sheet) {
			if (!is_array($sheet['ROOT']['el'] ?? null)) {
				continue;
			}

			foreach (array_keys($sheet['ROOT']['el']) as $fieldName) {
				$paths[] = (string)$fieldName;
			}
		}

		return $this->allowedPaths[$pluginSignature] = array_values(array_unique($paths));
	}

	private function isAnthologyPlugin(array $frameworkConfiguration): bool
	{
		foreach ($frameworkConfiguration['controllerConfiguration'] ?? [] as $controller) {
			$className = $controller['className'] ?? null;

			if (is_string($className) && is_a($className, AnthologyController::class, true)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Builds the CType the same way ExtensionUtility::registerPlugin() does
	 */
	private function getPluginSignature(array $frameworkConfiguration): string
	{
		$extensionName = str_replace(
			' ',
			'',
			ucwords(str_replace('_', ' ', (string)($frameworkConfiguration['extensionName'] ?? '')))
		);

		return strtolower($extensionName . '_' . (string)($frameworkConfiguration['pluginName'] ?? ''));
	}
}
