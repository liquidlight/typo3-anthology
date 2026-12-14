<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Unit\Factory;

use LiquidLight\Anthology\Factory\OutputFactory;
use LiquidLight\Anthology\Registry\AnthologyOutputRegistry;
use LiquidLight\Anthology\Tests\Fixtures\Output\AttributedOutput;
use LiquidLight\Anthology\Tests\Fixtures\Output\NotAnOutput;
use LiquidLight\Anthology\Tests\Fixtures\Output\UnattributedOutput;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use RuntimeException;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;

/**
 * @covers \LiquidLight\Anthology\Factory\OutputFactory
 * @uses \LiquidLight\Anthology\Registry\AbstractAnthologyRegistry
 * @uses \LiquidLight\Anthology\Registry\AnthologyOutputRegistry
 * @uses \LiquidLight\Anthology\Attribute\AsAnthologyOutput
 * @uses \LiquidLight\Anthology\Events\GetAnthologyRegistryEvent
 */
class OutputFactoryTest extends TestCase
{
	protected function tearDown(): void
	{
		GeneralUtility::purgeInstances();

		parent::tearDown();
	}

	/**
	 * @covers \LiquidLight\Anthology\Factory\OutputFactory::getOutputs
	 */
	public function testGetOutputsKeysClassesByOutputType(): void
	{
		$subject = $this->createSubject([AttributedOutput::class]);

		self::assertSame(
			['fixture' => AttributedOutput::class],
			$subject->getOutputs()
		);
	}

	/**
	 * @covers \LiquidLight\Anthology\Factory\OutputFactory::getOutputs
	 */
	public function testGetOutputsReturnsEmptyListWhenNothingIsRegistered(): void
	{
		self::assertSame([], $this->createSubject([])->getOutputs());
	}

	/**
	 * @covers \LiquidLight\Anthology\Factory\OutputFactory::getOutputs
	 */
	public function testGetOutputsReadsTheRegistryOnlyOnce(): void
	{
		$dispatcher = $this->createMock(EventDispatcherInterface::class);
		$dispatcher->expects(self::once())->method('dispatch')->willReturnArgument(0);

		$subject = $this->createSubject([AttributedOutput::class], $dispatcher);

		self::assertSame($subject->getOutputs(), $subject->getOutputs());
	}

	/**
	 * @covers \LiquidLight\Anthology\Factory\OutputFactory::getOutput
	 */
	public function testGetOutputInjectsConfigurationIntoTheInstance(): void
	{
		$view = $this->createMock(ViewInterface::class);
		$request = $this->createMock(RequestInterface::class);
		$settings = ['allowOutputFields' => 'title'];
		$records = ['a', 'b'];
		$paginated = ['page' => 1];

		$output = $this->createSubject([])->getOutput(
			AttributedOutput::class,
			$settings,
			$records,
			$paginated,
			$view,
			$request
		);

		self::assertInstanceOf(AttributedOutput::class, $output);
		self::assertSame($settings, $output->settings);
		self::assertSame($records, $output->records);
		self::assertSame($paginated, $output->paginatedRecords);
		self::assertSame($view, $output->view);
		self::assertSame($request, $output->request);
	}

	/**
	 * @covers \LiquidLight\Anthology\Factory\OutputFactory::getOutput
	 */
	public function testGetOutputTrimsALeadingBackslashFromTheClassName(): void
	{
		$output = $this->createSubject([])->getOutput(
			'\\' . AttributedOutput::class,
			[],
			[],
			[],
			$this->createMock(ViewInterface::class),
			$this->createMock(RequestInterface::class)
		);

		self::assertInstanceOf(AttributedOutput::class, $output);
	}

	/**
	 * @covers \LiquidLight\Anthology\Factory\OutputFactory::getOutput
	 */
	public function testGetOutputRejectsClassesThatAreNotOutputs(): void
	{
		$this->expectException(RuntimeException::class);
		$this->expectExceptionCode(1758814328);

		$this->createSubject([])->getOutput(
			NotAnOutput::class,
			[],
			[],
			[],
			$this->createMock(ViewInterface::class),
			$this->createMock(RequestInterface::class)
		);
	}

	/**
	 * @covers \LiquidLight\Anthology\Factory\OutputFactory::getOutputLabel
	 */
	public function testGetOutputLabelReturnsTheAttributeName(): void
	{
		$subject = $this->createSubject([]);

		self::assertSame('Fixture label', $subject->getOutputLabel(AttributedOutput::class));
		self::assertSame('Fixture label', $subject->getOutputLabel(new AttributedOutput()));
	}

	/**
	 * @covers \LiquidLight\Anthology\Factory\OutputFactory::getOutputLabel
	 */
	public function testGetOutputLabelReturnsNullWithoutTheAttribute(): void
	{
		self::assertNull(
			$this->createSubject([])->getOutputLabel(UnattributedOutput::class)
		);
	}

	private function createSubject(
		array $outputClasses,
		?EventDispatcherInterface $dispatcher = null
	): OutputFactory {
		$registry = new AnthologyOutputRegistry(
			$dispatcher ?? $this->createMock(EventDispatcherInterface::class)
		);

		foreach ($outputClasses as $outputClass) {
			$registry->add($outputClass);
		}

		return new OutputFactory($registry);
	}
}
