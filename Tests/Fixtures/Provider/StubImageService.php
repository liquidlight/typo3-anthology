<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Fixtures\Provider;

use Throwable;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Extbase\Service\ImageService;

/**
 * ImageService is a readonly class, which PHPUnit's mock generator cannot
 * double, so tests use this stub to return a fixed URI or throw
 */
readonly class StubImageService extends ImageService
{
	public function __construct(
		private string $imageUri = 'https://example.com/image.jpg',
		private ?Throwable $exception = null
	) {
	}

	public function getImageUri(FileInterface $image, bool $absolute = false): string
	{
		if ($this->exception) {
			throw $this->exception;
		}

		return $this->imageUri;
	}
}
