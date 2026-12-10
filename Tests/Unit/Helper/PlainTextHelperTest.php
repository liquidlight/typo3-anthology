<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Unit\Helper;

use LiquidLight\Anthology\Helper\PlainTextHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Stringable;

/**
 * @covers \LiquidLight\Anthology\Helper\PlainTextHelper
 */
class PlainTextHelperTest extends TestCase
{
	/**
	 * @covers \LiquidLight\Anthology\Helper\PlainTextHelper::normalise
	 */
	#[DataProvider('textProvider')]
	public function testNormalise(mixed $value, string $expected): void
	{
		self::assertSame($expected, PlainTextHelper::normalise($value));
	}

	public static function textProvider(): array
	{
		return [
			'plain text is untouched' => ['Fish and chips', 'Fish and chips'],
			'tags are removed' => ['<p>Fish <b>and</b> chips</p>', 'Fish and chips'],
			'entities are decoded' => ['Fish &amp; chips &quot;to go&quot;', 'Fish & chips "to go"'],
			'non-breaking spaces are collapsed' => ['Fish&nbsp;&nbsp;chips', 'Fish chips'],
			'whitespace and newlines are collapsed' => ["  Fish \n\t chips  ", 'Fish chips'],
			'escaped markup is kept as text, not stripped' => ['1 &lt; 2 &gt; 0', '1 < 2 > 0'],
			'markup only' => ['<br><p> </p>', ''],
			'empty string' => ['', ''],
			'null' => [null, ''],
			'array' => [['Fish'], ''],
			'integer' => [42, '42'],
			'stringable' => [
				new class () implements Stringable {
					public function __toString(): string
					{
						return '<i>Fish</i>';
					}
				},
				'Fish',
			],
		];
	}
}
