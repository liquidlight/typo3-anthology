<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Unit\Domain\Filter;

use LiquidLight\Anthology\Domain\Filter\CuratedListFilter;
use LiquidLight\Anthology\Domain\Filter\FilterInterface;
use LiquidLight\Anthology\Domain\Model\Filter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Extbase\Persistence\Generic\Qom\ComparisonInterface;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;

/**
 * @covers \LiquidLight\Anthology\Domain\Filter\CuratedListFilter
 */
class CuratedListFilterTest extends TestCase
{
	public function testImplementsFilterInterface(): void
	{
		$reflection = new \ReflectionClass(CuratedListFilter::class);
		self::assertTrue($reflection->implementsInterface(FilterInterface::class));
	}

	/**
	 * @covers \LiquidLight\Anthology\Domain\Filter\CuratedListFilter::getLabel
	 */
	public function testGetLabelReturnsExpectedValue(): void
	{
		self::assertSame(
			'LLL:EXT:ll_anthology/Resources/Private/Language/locallang_tca.xlf:tx_anthology_domain_model_filter.filter_type.curatedList',
			CuratedListFilter::getLabel()
		);
	}

	/**
	 * @covers \LiquidLight\Anthology\Domain\Filter\CuratedListFilter::getConstraint
	 * @uses \LiquidLight\Anthology\Domain\Model\Filter::getParameter
	 * @uses \LiquidLight\Anthology\Domain\Model\Filter::setParameter
	 */
	#[DataProvider('selectedUidsProvider')]
	public function testGetConstraintMatchesSelectedUids(mixed $parameter, array $expectedUids): void
	{
		$filter = new Filter();
		$filter->setParameter($parameter);

		$comparisonMock = $this->createMock(ComparisonInterface::class);

		$queryMock = $this->createMock(QueryInterface::class);
		$queryMock
			->expects(self::once())
			->method('in')
			->with('uid', $expectedUids)
			->willReturn($comparisonMock)
		;

		self::assertSame($comparisonMock, CuratedListFilter::getConstraint($filter, $queryMock));
	}

	public static function selectedUidsProvider(): array
	{
		return [
			'single uid' => ['5', [5]],
			'integer parameter' => [5, [5]],
			'comma separated uids' => ['1,2,3', [1, 2, 3]],
			'whitespace is trimmed' => [' 1 , 2 ', [1, 2]],
			'zero entries are dropped' => ['0,4,0', [4]],
		];
	}

	/**
	 * An empty IN() list throws in Extbase, and an empty curated list should
	 * list nothing rather than everything, so it falls back to a uid no record has
	 *
	 * @covers \LiquidLight\Anthology\Domain\Filter\CuratedListFilter::getConstraint
	 * @uses \LiquidLight\Anthology\Domain\Model\Filter::getParameter
	 * @uses \LiquidLight\Anthology\Domain\Model\Filter::setParameter
	 */
	#[DataProvider('emptySelectionProvider')]
	public function testGetConstraintMatchesNothingWhenNoValidUids(mixed $parameter): void
	{
		$filter = new Filter();
		$filter->setParameter($parameter);

		$comparisonMock = $this->createMock(ComparisonInterface::class);

		$queryMock = $this->createMock(QueryInterface::class);
		$queryMock
			->expects(self::once())
			->method('in')
			->with('uid', [0])
			->willReturn($comparisonMock)
		;

		self::assertSame($comparisonMock, CuratedListFilter::getConstraint($filter, $queryMock));
	}

	public static function emptySelectionProvider(): array
	{
		return [
			'empty string' => [''],
			'null' => [null],
			'zero' => ['0'],
			'only commas' => [',,'],
			'array' => [['1', '2']],
		];
	}
}
