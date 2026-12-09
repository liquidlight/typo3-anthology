<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Unit\Hook;

use Doctrine\DBAL\Result;
use LiquidLight\Anthology\Factory\FilterFactory;
use LiquidLight\Anthology\Factory\OutputFactory;
use LiquidLight\Anthology\Factory\PreFilterFactory;
use LiquidLight\Anthology\Factory\RepositoryFactory;
use LiquidLight\Anthology\Hook\AbstractConfigurationHook;
use LiquidLight\Anthology\Hook\FilterConfigurationHook;
use LiquidLight\Anthology\Tests\Fixtures\Filter\Both;
use LiquidLight\Anthology\Tests\Fixtures\Filter\FilterOnly;
use LiquidLight\Anthology\Tests\Fixtures\Filter\PreFilterOnly;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Configuration\Tca\TcaMigration;
use TYPO3\CMS\Core\Configuration\Tca\TcaPreparation;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Expression\ExpressionBuilder;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Service\FlexFormService;

/**
 * @covers \LiquidLight\Anthology\Hook\FilterConfigurationHook
 * @uses \LiquidLight\Anthology\Hook\AbstractConfigurationHook
 */
class FilterConfigurationHookTest extends TestCase
{
	protected function tearDown(): void
	{
		unset($GLOBALS['TCA']['tx_example']);
	}

	public function testExtendsAbstractConfigurationHook(): void
	{
		$reflection = new \ReflectionClass(FilterConfigurationHook::class);
		self::assertTrue($reflection->isSubclassOf(AbstractConfigurationHook::class));
	}

	/**
	 * @covers \LiquidLight\Anthology\Hook\FilterConfigurationHook::getSearchFields
	 */
	public function testGetSearchFieldsDelegatesWithSearchFieldTypes(): void
	{
		$recordedAllowedTypes = [];
		$subject = $this->createSubject($recordedAllowedTypes);
		$params = [];

		$subject->getSearchFields($params);

		self::assertSame(['input', 'text'], $recordedAllowedTypes);
	}

	/**
	 * @covers \LiquidLight\Anthology\Hook\FilterConfigurationHook::getDateFields
	 */
	public function testGetDateFieldsDelegatesWithDateFieldTypes(): void
	{
		$recordedAllowedTypes = [];
		$subject = $this->createSubject($recordedAllowedTypes);
		$params = [];

		$subject->getDateFields($params);

		self::assertSame(['datetime'], $recordedAllowedTypes);
	}

	/**
	 * @covers \LiquidLight\Anthology\Hook\FilterConfigurationHook::getAvailableFilters
	 */
	public function testGetAvailableFiltersUsesFilterFactoryByDefault(): void
	{
		$params = ['inlineParentFieldName' => 'settings.filters'];

		$this->createFilterSubject()->getAvailableFilters($params);

		self::assertSame(
			['both', 'filter_only'],
			array_column(array_slice($params['items'], 1), 'value')
		);
	}

	/**
	 * @covers \LiquidLight\Anthology\Hook\FilterConfigurationHook::getAvailableFilters
	 */
	public function testGetAvailableFiltersUsesPreFilterFactoryForPreFilters(): void
	{
		$params = ['inlineParentFieldName' => 'settings.preFilters'];

		$this->createFilterSubject()->getAvailableFilters($params);

		self::assertSame(
			['both', 'pre_filter_only'],
			array_column(array_slice($params['items'], 1), 'value')
		);
	}

	/**
	 * @covers \LiquidLight\Anthology\Hook\FilterConfigurationHook::getAvailableRecords
	 */
	public function testGetAvailableRecordsLeavesItemsUntouchedWithoutAPluginUid(): void
	{
		$connectionPool = $this->createMock(ConnectionPool::class);
		$connectionPool->expects(self::never())->method('getQueryBuilderForTable');

		$params = [];

		$this->createRecordsSubject(0, 'tx_example', $connectionPool)->getAvailableRecords($params);

		self::assertArrayNotHasKey('items', $params);
	}

	/**
	 * @covers \LiquidLight\Anthology\Hook\FilterConfigurationHook::getAvailableRecords
	 */
	public function testGetAvailableRecordsLeavesItemsUntouchedForAnUnknownTable(): void
	{
		$connectionPool = $this->createMock(ConnectionPool::class);
		$connectionPool->expects(self::never())->method('getQueryBuilderForTable');

		$params = [];

		$this->createRecordsSubject(1, 'tx_missing', $connectionPool)->getAvailableRecords($params);

		self::assertArrayNotHasKey('items', $params);
	}

	/**
	 * @covers \LiquidLight\Anthology\Hook\FilterConfigurationHook::getAvailableRecords
	 */
	public function testGetAvailableRecordsOnlyListsDefaultLanguageRecordsForTranslatableTables(): void
	{
		$GLOBALS['TCA']['tx_example']['ctrl'] = ['languageField' => 'sys_language_uid'];

		$queryBuilder = $this->createQueryBuilderMock();
		$queryBuilder->expects(self::once())->method('where');
		$queryBuilder->expr()
			->expects(self::once())
			->method('eq')
			->with('sys_language_uid', ':languageParameter')
		;

		$params = [];

		$this->createRecordsSubject(1, 'tx_example', $this->createConnectionPool($queryBuilder))
			->getAvailableRecords($params)
		;

		self::assertSame([], $params['items']);
	}

	/**
	 * @covers \LiquidLight\Anthology\Hook\FilterConfigurationHook::getAvailableRecords
	 */
	public function testGetAvailableRecordsDoesNotFilterLanguageForUntranslatableTables(): void
	{
		$GLOBALS['TCA']['tx_example']['ctrl'] = [];

		$queryBuilder = $this->createQueryBuilderMock();
		$queryBuilder->expects(self::never())->method('where');

		$params = [];

		$this->createRecordsSubject(1, 'tx_example', $this->createConnectionPool($queryBuilder))
			->getAvailableRecords($params)
		;

		self::assertSame([], $params['items']);
	}

	/**
	 * @covers \LiquidLight\Anthology\Hook\FilterConfigurationHook::getAvailableRecords
	 */
	#[DataProvider('tcaSortingProvider')]
	public function testGetAvailableRecordsFollowsTheTcaSortOrder(array $ctrl, array $expectedOrderings): void
	{
		$GLOBALS['TCA']['tx_example']['ctrl'] = $ctrl;

		$queryBuilder = $this->createQueryBuilderMock();
		$recordedOrderings = [];
		$queryBuilder
			->method('addOrderBy')
			->willReturnCallback(function (string $field, ?string $order) use (&$recordedOrderings, $queryBuilder) {
				$recordedOrderings[] = [$field, $order];

				return $queryBuilder;
			})
		;

		$params = [];

		$this->createRecordsSubject(1, 'tx_example', $this->createConnectionPool($queryBuilder))
			->getAvailableRecords($params)
		;

		self::assertSame($expectedOrderings, $recordedOrderings);
	}

	public static function tcaSortingProvider(): array
	{
		return [
			'manual sorting' => [['sortby' => 'sorting'], [['sorting', 'ASC']]],
			'manual sorting wins over default sorting' => [
				['sortby' => 'sorting', 'default_sortby' => 'title DESC'],
				[['sorting', 'ASC']],
			],
			'default sorting' => [['default_sortby' => 'title DESC'], [['title', 'DESC']]],
			'multiple default sorting fields' => [
				['default_sortby' => 'ORDER BY title ASC, crdate DESC'],
				[['title', 'ASC'], ['crdate', 'DESC']],
			],
			'no sorting' => [[], []],
		];
	}

	private function createQueryBuilderMock(): QueryBuilder
	{
		$expressionBuilder = $this->createMock(ExpressionBuilder::class);

		$queryBuilder = $this->createMock(QueryBuilder::class);
		$queryBuilder->method('select')->willReturnSelf();
		$queryBuilder->method('from')->willReturnSelf();
		$queryBuilder->method('expr')->willReturn($expressionBuilder);
		$queryBuilder
			->method('createNamedParameter')
			->with(0, Connection::PARAM_INT)
			->willReturn(':languageParameter')
		;

		$result = $this->createMock(Result::class);
		$result->method('fetchAllAssociative')->willReturn([]);
		$queryBuilder->method('executeQuery')->willReturn($result);

		return $queryBuilder;
	}

	private function createConnectionPool(QueryBuilder $queryBuilder): ConnectionPool
	{
		$connectionPool = $this->createMock(ConnectionPool::class);
		$connectionPool->method('getQueryBuilderForTable')->with('tx_example')->willReturn($queryBuilder);

		return $connectionPool;
	}

	private function createRecordsSubject(
		int $pluginUid,
		?string $tcaName,
		ConnectionPool $connectionPool
	): FilterConfigurationHook {
		return new class (
			$this->createMock(FilterFactory::class),
			$this->createMock(PreFilterFactory::class),
			$this->createMock(RepositoryFactory::class),
			$this->createMock(OutputFactory::class),
			$this->createFlexFormService(),
			$connectionPool,
			$pluginUid,
			$tcaName
		) extends FilterConfigurationHook {
			public function __construct(
				FilterFactory $filterFactory,
				PreFilterFactory $preFilterFactory,
				RepositoryFactory $repositoryFactory,
				OutputFactory $outputFactory,
				FlexFormService $flexFormService,
				ConnectionPool $connectionPool,
				private int $pluginUid,
				private ?string $tcaName
			) {
				parent::__construct($filterFactory, $preFilterFactory, $repositoryFactory, $outputFactory, $flexFormService, $connectionPool);
			}

			protected function getAnthologyPluginUid(array $params): int
			{
				return $this->pluginUid;
			}

			protected function getAnthologyPluginTca(int $anthologyPluginUid): ?string
			{
				return $this->tcaName;
			}
		};
	}

	private function createFilterSubject(): FilterConfigurationHook
	{
		$filterFactory = $this->createMock(FilterFactory::class);
		$filterFactory->method('getFilters')->willReturn([
			'filter_only' => FilterOnly::class,
			'both' => Both::class,
		]);

		$preFilterFactory = $this->createMock(PreFilterFactory::class);
		$preFilterFactory->method('getFilters')->willReturn([
			'both' => Both::class,
			'pre_filter_only' => PreFilterOnly::class,
		]);

		return new FilterConfigurationHook(
			$filterFactory,
			$preFilterFactory,
			$this->createMock(RepositoryFactory::class),
			$this->createMock(OutputFactory::class),
			$this->createFlexFormService(),
			$this->createMock(ConnectionPool::class)
		);
	}

	private function createFlexFormService(): FlexFormService
	{
		// FlexFormService is a readonly class alias, which PHPUnit's mock
		// generator cannot double; a real instance is used instead.
		return new FlexFormService(
			$this->createMock(EventDispatcherInterface::class),
			new TcaMigration(),
			new TcaPreparation()
		);
	}

	private function createSubject(array &$recordedAllowedTypes): FilterConfigurationHook
	{
		return new class (
			$this->createMock(FilterFactory::class),
			$this->createMock(PreFilterFactory::class),
			$this->createMock(RepositoryFactory::class),
			$this->createMock(OutputFactory::class),
			$this->createFlexFormService(),
			$this->createMock(ConnectionPool::class),
			$recordedAllowedTypes
		) extends FilterConfigurationHook {
			public function __construct(
				FilterFactory $filterFactory,
				PreFilterFactory $preFilterFactory,
				RepositoryFactory $repositoryFactory,
				OutputFactory $outputFactory,
				FlexFormService $flexFormService,
				ConnectionPool $connectionPool,
				private array &$recordedAllowedTypes
			) {
				parent::__construct($filterFactory, $preFilterFactory, $repositoryFactory, $outputFactory, $flexFormService, $connectionPool);
			}

			public function getFields(array &$params, array $allowedTypes, ?int $anthologyPluginUid = null): void
			{
				$this->recordedAllowedTypes = $allowedTypes;
			}
		};
	}
}
