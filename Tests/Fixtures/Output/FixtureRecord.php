<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Fixtures\Output;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class FixtureRecord extends AbstractEntity
{
	public function __construct(
		protected string $title = '',
		protected string $seoTitle = '',
		protected string $abstract = ''
	) {
	}

	public function getTitle(): string
	{
		return $this->title;
	}

	public function getSeoTitle(): string
	{
		return $this->seoTitle;
	}

	public function getAbstract(): string
	{
		return $this->abstract;
	}
}
