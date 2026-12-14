<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
class AsAnthologyOutput
{
	public function __construct(
		public readonly string $outputType,
		public readonly string $outputName
	) {
	}
}
