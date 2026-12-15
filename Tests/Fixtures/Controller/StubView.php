<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Fixtures\Controller;

use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3Fluid\Fluid\Core\Rendering\RenderingContextInterface;

/**
 * FluidViewAdapter is a readonly class, which PHPUnit's mock generator cannot
 * double, and getRenderingContext() is not part of any view interface
 */
class StubView implements ViewInterface
{
	public function __construct(
		private readonly RenderingContextInterface $renderingContext
	) {
	}

	public function getRenderingContext(): RenderingContextInterface
	{
		return $this->renderingContext;
	}

	public function assign(string $key, mixed $value): self
	{
		return $this;
	}

	public function assignMultiple(array $values): self
	{
		return $this;
	}

	public function render(string $templateFileName = ''): string
	{
		return '';
	}
}
