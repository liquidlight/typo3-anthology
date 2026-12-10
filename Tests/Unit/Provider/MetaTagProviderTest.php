<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Unit\Provider;

use LiquidLight\Anthology\Provider\MetaTagProvider;
use LiquidLight\Anthology\Tests\Fixtures\Provider\StubImageService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use TYPO3\CMS\Core\MetaTag\MetaTagManagerInterface;
use TYPO3\CMS\Core\MetaTag\MetaTagManagerRegistry;
use TYPO3\CMS\Core\Resource\FileReference as CoreFileReference;
use TYPO3\CMS\Core\Text\TextCropper;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Service\ImageService;

/**
 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider
 */
class MetaTagProviderTest extends TestCase
{
	/**
	 * @var array<int, array{string, string, array, bool}>
	 */
	private array $recordedProperties = [];

	protected function setUp(): void
	{
		parent::setUp();

		$this->recordedProperties = [];
	}

	/**
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::addTitle
	 */
	#[DataProvider('titleProvider')]
	public function testAddTitle(?string $seoTitle, ?string $title, ?string $expected): void
	{
		$this->createSubject()->addTitle($this->createRecord(seoTitle: $seoTitle, title: $title));

		self::assertSame(
			$expected === null ? [] : [['og:title', $expected, [], true]],
			$this->recordedProperties
		);
	}

	public static function titleProvider(): array
	{
		return [
			'seo title wins over title' => ['SEO title', 'Title', 'SEO title'],
			'title is used without a seo title' => [null, 'Title', 'Title'],
			'blank seo title falls back to title' => ['  ', 'Title', 'Title'],
			'seo title that is only markup falls back to title' => ['<br>', 'Title', 'Title'],
			'markup and entities are removed' => ['<b>Fish</b> &amp; chips', null, 'Fish & chips'],
			'whitespace is collapsed' => ["  Two \n lines ", null, 'Two lines'],
			'nothing to use' => [null, null, null],
			'only blank values' => ['', '   ', null],
		];
	}

	/**
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::addTitle
	 */
	public function testAddTitleIgnoresRecordsWithoutTitleProperties(): void
	{
		$this->createSubject()->addTitle(new class () extends AbstractEntity {
		});

		self::assertSame([], $this->recordedProperties);
	}

	/**
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::addTitle
	 */
	public function testAddTitleReadsGettersAndPublicProperties(): void
	{
		$withGetters = new class () extends AbstractEntity {
			public function getSeoTitle(): string
			{
				return 'From getter';
			}
		};

		$withPublicProperty = new class () extends AbstractEntity {
			public string $title = 'From property';
		};

		$subject = $this->createSubject();
		$subject->addTitle($withGetters);
		$subject->addTitle($withPublicProperty);

		self::assertSame(
			[
				['og:title', 'From getter', [], true],
				['og:title', 'From property', [], true],
			],
			$this->recordedProperties
		);
	}

	/**
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::addDescription
	 */
	#[DataProvider('descriptionProvider')]
	public function testAddDescription(?string $seoDescription, ?string $abstract, ?string $expected): void
	{
		$this->createSubject()->addDescription(
			$this->createRecord(seoDescription: $seoDescription, abstract: $abstract)
		);

		self::assertSame(
			$expected === null
				? []
				: [
					['og:description', $expected, [], true],
					['description', $expected, [], true],
				],
			$this->recordedProperties
		);
	}

	public static function descriptionProvider(): array
	{
		return [
			'seo description wins over abstract' => ['SEO', 'Abstract', 'SEO'],
			'abstract is used without a seo description' => [null, 'Abstract', 'Abstract'],
			'blank seo description falls back to abstract' => [' ', 'Abstract', 'Abstract'],
			'rich text is reduced to plain text' => [null, "<p>Foo&nbsp;bar</p>\n<p>baz &lt;3</p>", 'Foo bar baz <3'],
			'nothing to use' => [null, null, null],
		];
	}

	/**
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::addDescription
	 */
	public function testAddDescriptionCropsAtAWordBoundary(): void
	{
		$abstract = trim(str_repeat('word ', 100));

		$this->createSubject()->addDescription($this->createRecord(abstract: $abstract));

		$description = $this->recordedProperties[0][1];

		self::assertSame('description', $this->recordedProperties[1][0]);
		self::assertStringEndsWith('word…', $description);
		self::assertLessThanOrEqual(301, mb_strlen($description));
		self::assertSame(
			trim(str_repeat('word ', substr_count($description, 'word'))) . '…',
			$description,
			'The text should be cut between words, not inside one'
		);
	}

	/**
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::addDescription
	 */
	public function testAddDescriptionLeavesShortTextUntouched(): void
	{
		$this->createSubject()->addDescription($this->createRecord(abstract: 'Short text'));

		self::assertSame('Short text', $this->recordedProperties[0][1]);
	}

	/**
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::addImage
	 */
	public function testAddImageUsesTheSeoImageBeforeTheImage(): void
	{
		$this->createSubject(new StubImageService('https://example.com/seo.jpg'))->addImage(
			$this->createRecord(seoImage: $this->createFileReference(), image: $this->createFileReference())
		);

		self::assertSame([['og:image', 'https://example.com/seo.jpg', [], true]], $this->recordedProperties);
	}

	/**
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::addImage
	 */
	#[DataProvider('unusableSeoImageProvider')]
	public function testAddImageFallsBackToTheImageWhenTheSeoImageIsUnusable(mixed $seoImage): void
	{
		$this->createSubject()->addImage(
			$this->createRecord(seoImage: $seoImage, image: $this->createFileReference())
		);

		self::assertSame(
			[['og:image', 'https://example.com/image.jpg', [], true]],
			$this->recordedProperties
		);
	}

	public static function unusableSeoImageProvider(): array
	{
		return [
			'null' => [null],
			'string' => ['image.jpg'],
			'array' => [[]],
		];
	}

	/**
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::addImage
	 */
	public function testAddImageDoesNothingWithoutAFileReference(): void
	{
		$this->createSubject()->addImage($this->createRecord(seoImage: null, image: 'not-a-reference'));
		$this->createSubject()->addImage(new class () extends AbstractEntity {
		});

		self::assertSame([], $this->recordedProperties);
	}

	/**
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::addImage
	 */
	public function testAddImageAddsTheAlternativeTextAsASubProperty(): void
	{
		$this->createSubject()->addImage(
			$this->createRecord(image: $this->createFileReference('A red bicycle'))
		);

		self::assertSame(
			[['og:image', 'https://example.com/image.jpg', ['alt' => 'A red bicycle'], true]],
			$this->recordedProperties
		);
	}

	/**
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::addImage
	 */
	public function testAddImageOmitsTheSubPropertyForABlankAlternative(): void
	{
		$this->createSubject()->addImage($this->createRecord(image: $this->createFileReference('   ')));

		self::assertSame([], $this->recordedProperties[0][2]);
	}

	/**
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::addImage
	 */
	public function testAddImageSkipsTheTagWhenTheImageCannotBeProcessed(): void
	{
		$subject = $this->createSubject(new StubImageService(exception: new RuntimeException('Missing file')));

		$subject->addImage($this->createRecord(image: $this->createFileReference()));

		self::assertSame([], $this->recordedProperties);
	}

	/**
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::assignMetaTags
	 * @covers \LiquidLight\Anthology\Provider\MetaTagProvider::addProperty
	 */
	public function testAssignMetaTagsAddsTitleDescriptionAndImage(): void
	{
		$this->createSubject()->assignMetaTags(
			$this->createRecord(
				title: 'Title',
				abstract: 'Abstract',
				image: $this->createFileReference()
			)
		);

		self::assertSame(
			['og:title', 'og:description', 'description', 'og:image'],
			array_column($this->recordedProperties, 0)
		);
	}

	private function createSubject(?ImageService $imageService = null): MetaTagProvider
	{
		$manager = $this->createMock(MetaTagManagerInterface::class);
		$manager
			->method('addProperty')
			->willReturnCallback(function (
				string $property,
				string $content,
				array $subProperties = [],
				bool $replace = false
			): void {
				$this->recordedProperties[] = [$property, $content, $subProperties, $replace];
			})
		;

		$registry = $this->createMock(MetaTagManagerRegistry::class);
		$registry->method('getManagerForProperty')->willReturn($manager);

		return new MetaTagProvider(
			$imageService ?? new StubImageService(),
			$registry,
			new TextCropper()
		);
	}

	private function createFileReference(string $alternative = ''): FileReference
	{
		$coreFileReference = $this->createMock(CoreFileReference::class);
		$coreFileReference->method('getAlternative')->willReturn($alternative);

		$fileReference = $this->createMock(FileReference::class);
		$fileReference->method('getOriginalResource')->willReturn($coreFileReference);

		return $fileReference;
	}

	private function createRecord(
		mixed $seoTitle = null,
		mixed $title = null,
		mixed $seoDescription = null,
		mixed $abstract = null,
		mixed $seoImage = null,
		mixed $image = null
	): AbstractEntity {
		return new class ($seoTitle, $title, $seoDescription, $abstract, $seoImage, $image) extends AbstractEntity {
			public function __construct(
				public mixed $seoTitle,
				public mixed $title,
				public mixed $seoDescription,
				public mixed $abstract,
				public mixed $seoImage,
				public mixed $image
			) {
			}
		};
	}
}
