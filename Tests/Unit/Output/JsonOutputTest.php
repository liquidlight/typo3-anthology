<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Unit\Output;

use LiquidLight\Anthology\Output\JsonOutput;
use LiquidLight\Anthology\Tests\Fixtures\Output\FixtureRecord;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Cache\Frontend\NullFrontend;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Extbase\Persistence\Generic\QueryResult;
use TYPO3\CMS\Extbase\Reflection\ReflectionService;

/**
 * @covers \LiquidLight\Anthology\Output\JsonOutput
 */
class JsonOutputTest extends TestCase
{
	protected function setUp(): void
	{
		parent::setUp();

		// ObjectAccess resolves ReflectionService through GeneralUtility, whose
		// constructor needs a cache, so a null-cache instance is supplied
		GeneralUtility::setSingletonInstance(
			ReflectionService::class,
			new ReflectionService(new NullFrontend('extbase'), 'fixture')
		);
	}

	protected function tearDown(): void
	{
		GeneralUtility::resetSingletonInstances([]);

		parent::tearDown();
	}

	/**
	 * @covers \LiquidLight\Anthology\Output\JsonOutput::getResponse
	 */
	public function testOnlyTheConfiguredFieldsAreReturned(): void
	{
		$payload = $this->render(
			['allowOutputFields' => 'title'],
			[new FixtureRecord('First', 'SEO one', 'Abstract one'), new FixtureRecord('Second')]
		);

		self::assertSame([['title' => 'First'], ['title' => 'Second']], $payload);
	}

	/**
	 * @covers \LiquidLight\Anthology\Output\JsonOutput::getResponse
	 */
	public function testSnakeCaseFieldNamesMapToCamelCaseProperties(): void
	{
		$payload = $this->render(
			['allowOutputFields' => ' seo_title , abstract '],
			[new FixtureRecord('First', 'SEO one', 'Abstract one')]
		);

		// Output order follows the record's properties, not the setting
		self::assertEqualsCanonicalizing(['seoTitle' => 'SEO one', 'abstract' => 'Abstract one'], $payload[0]);
		self::assertCount(1, $payload);
	}

	/**
	 * @covers \LiquidLight\Anthology\Output\JsonOutput::getResponse
	 */
	public function testUnknownFieldsAreIgnored(): void
	{
		$payload = $this->render(
			['allowOutputFields' => 'title,doesNotExist'],
			[new FixtureRecord('First')]
		);

		self::assertSame([['title' => 'First']], $payload);
	}

	/**
	 * @covers \LiquidLight\Anthology\Output\JsonOutput::getResponse
	 */
	public function testNoConfiguredFieldsGivesAnEmptyEntryPerRecord(): void
	{
		$records = [new FixtureRecord('First'), new FixtureRecord('Second')];

		self::assertSame([[], []], $this->render([], $records));
		self::assertSame([[], []], $this->render(['allowOutputFields' => ''], $records));
	}

	/**
	 * @covers \LiquidLight\Anthology\Output\JsonOutput::getResponse
	 */
	public function testSingleViewRecordIsReturnedAsAListOfOne(): void
	{
		// The single view passes the current record as a one element array
		$payload = $this->render(
			['allowOutputFields' => 'title,seo_title'],
			[new FixtureRecord('Only', 'Only SEO', 'Hidden abstract')]
		);

		self::assertCount(1, $payload);
		self::assertEqualsCanonicalizing(
			['title' => 'Only', 'seoTitle' => 'Only SEO'],
			$payload[0]
		);
		self::assertTrue(array_is_list($payload));
	}

	/**
	 * @covers \LiquidLight\Anthology\Output\JsonOutput::getResponse
	 */
	public function testNoRecordsGivesAnEmptyList(): void
	{
		self::assertSame([], $this->render(['allowOutputFields' => 'title'], []));
	}

	/**
	 * @covers \LiquidLight\Anthology\Output\JsonOutput::getResponse
	 */
	public function testQueryResultIsConvertedToAnArray(): void
	{
		$queryResult = $this->createMock(QueryResult::class);
		$queryResult->expects(self::once())->method('toArray')->willReturn([new FixtureRecord('First')]);

		self::assertSame(
			[['title' => 'First']],
			$this->render(['allowOutputFields' => 'title'], $queryResult)
		);
	}

	/**
	 * @covers \LiquidLight\Anthology\Output\JsonOutput::getResponse
	 */
	public function testResponseIsSuccessfulJson(): void
	{
		$response = $this->createSubject(['allowOutputFields' => 'title'], [new FixtureRecord('First')])->getResponse();

		self::assertSame(200, $response->getStatusCode());
		self::assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));
	}

	private function render(array $settings, array|QueryResult $records): array
	{
		return json_decode(
			(string)$this->createSubject($settings, $records)->getResponse()->getBody(),
			true,
			flags: JSON_THROW_ON_ERROR
		);
	}

	private function createSubject(array $settings, array|QueryResult $records): JsonOutput
	{
		$subject = new JsonOutput();
		$subject->injectConfiguration(
			$settings,
			$records,
			[],
			$this->createMock(ViewInterface::class),
			$this->createMock(RequestInterface::class)
		);

		return $subject;
	}
}
