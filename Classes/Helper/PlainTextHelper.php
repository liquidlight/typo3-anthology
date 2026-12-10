<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Helper;

use Stringable;

class PlainTextHelper
{
	/**
	 * Strip markup (e.g. from RTE fields), decode entities and collapse whitespace
	 */
	public static function normalise(mixed $value): string
	{
		if (!is_scalar($value) && !$value instanceof Stringable) {
			return '';
		}

		$text = html_entity_decode(strip_tags((string)$value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

		return trim((string)preg_replace('/\s+/u', ' ', $text));
	}
}
