<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Unit\Controller;

use LiquidLight\Anthology\Controller\AnthologyController;
use LiquidLight\Anthology\Tests\Fixtures\Controller\StubView;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Package\PackageInterface;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3Fluid\Fluid\Core\Rendering\RenderingContext;

/**
 * Each test runs in its own process, as addTemplatePaths() resolves the
 * repository's extension path through ExtensionManagementUtility's static
 * package manager
 *
 * @covers \LiquidLight\Anthology\Controller\AnthologyController::addTemplatePaths
 * @covers \LiquidLight\Anthology\Controller\AnthologyController::getTemplateOverride
 */
#[RunTestsInSeparateProcesses]
class AnthologyControllerTest extends TestCase
{
	private const EXTENSION_PATH = '/var/www/html/vendor/vendor/record-extension/';

	protected function setUp(): void
	{
		parent::setUp();

		$package = $this->createMock(PackageInterface::class);
		$package->method('getPackagePath')->willReturn(self::EXTENSION_PATH);

		$packageManager = $this->createMock(PackageManager::class);
		$packageManager->method('isPackageActive')->willReturn(true);
		$packageManager->method('getPackage')->willReturn($package);

		ExtensionManagementUtility::setPackageManager($packageManager);
	}

	public function testAddsTemplatePathsConfiguredInTypoScript(): void
	{
		$renderingContext = $this->addTemplatePaths([
			'view' => [
				'templateRootPaths' => [20 => '/site/Templates/Anthology/'],
				'partialRootPaths' => [20 => '/site/Partials/Anthology/'],
				'layoutRootPaths' => [20 => '/site/Layouts/Anthology/'],
				'record' => [
					'templateRootPaths' => [30 => '/site/Templates/Record/'],
					'partialRootPaths' => [30 => '/site/Partials/Record/'],
				],
			],
		]);

		$templatePaths = $renderingContext->getTemplatePaths();

		self::assertSame(
			[
				self::EXTENSION_PATH . 'Resources/Private/Templates/',
				'/site/Templates/Anthology/',
				'/site/Templates/Record/',
			],
			array_values($templatePaths->getTemplateRootPaths())
		);
		self::assertSame(
			[
				self::EXTENSION_PATH . 'Resources/Private/Partials/',
				'/site/Partials/Anthology/',
				'/site/Partials/Record/',
			],
			array_values($templatePaths->getPartialRootPaths())
		);
		self::assertSame(
			[
				self::EXTENSION_PATH . 'Resources/Private/Layouts/',
				'/site/Layouts/Anthology/',
			],
			array_values($templatePaths->getLayoutRootPaths())
		);
	}

	#[DataProvider('validTemplateProvider')]
	public function testUsesAValidTemplateOverride(string $template): void
	{
		$renderingContext = $this->addTemplatePaths(['template' => $template]);

		self::assertSame($template, $renderingContext->getControllerAction());
	}

	public static function validTemplateProvider(): array
	{
		return [
			'name' => ['Grid2'],
			'sub folder' => ['Partners/List'],
			'nested sub folders' => ['Records/Partners/List'],
		];
	}

	#[DataProvider('invalidTemplateProvider')]
	public function testIgnoresAnInvalidTemplateOverride(mixed $template): void
	{
		$renderingContext = $this->addTemplatePaths(['template' => $template]);

		self::assertSame('List', $renderingContext->getControllerAction());
	}

	public static function invalidTemplateProvider(): array
	{
		return [
			'empty' => [''],
			'path traversal' => ['../../../fileadmin/Template'],
			'file extension' => ['Grid.html'],
			'sub folder with file extension' => ['Grid/Small.html'],
			'parent folder' => ['Grid/../Small'],
			'leading slash' => ['/Grid'],
			'trailing slash' => ['Grid/'],
			'empty sub folder' => ['Grid//Small'],
			'backslash' => ['Grid\\Small'],
			'absolute path' => ['/var/www/html/fileadmin/Grid'],
			'trailing newline' => ["Grid\n"],
			'underscore' => ['Grid_Small'],
			'array' => [['Grid']],
		];
	}

	private function addTemplatePaths(array $settings): RenderingContext
	{
		$renderingContext = new RenderingContext();
		$renderingContext->setControllerAction('List');

		$controller = new class (new StubView($renderingContext), $settings) extends AnthologyController {
			public function __construct(StubView $view, array $settings)
			{
				$this->view = $view;
				$this->settings = $settings;
			}

			public function callAddTemplatePaths(): void
			{
				$this->addTemplatePaths();
			}

			protected function getRepositoryPackageKey(): ?string
			{
				return 'record_extension';
			}

			protected function getModelName(): ?string
			{
				return 'Record';
			}

			// Path resolution is TYPO3's job and needs a booted environment
			protected function resolveRootPaths(array $rootPaths): array
			{
				return $rootPaths;
			}
		};

		$controller->callAddTemplatePaths();

		return $renderingContext;
	}
}
