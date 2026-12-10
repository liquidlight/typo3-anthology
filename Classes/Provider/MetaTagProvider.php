<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Provider;

use LiquidLight\Anthology\Helper\PlainTextHelper;
use Throwable;
use TYPO3\CMS\Core\MetaTag\MetaTagManagerRegistry;
use TYPO3\CMS\Core\Text\TextCropper;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Reflection\ObjectAccess;
use TYPO3\CMS\Extbase\Service\ImageService;

class MetaTagProvider
{
	protected const DESCRIPTION_MAX_LENGTH = 300;

	public function __construct(
		protected readonly ImageService $imageService,
		protected readonly MetaTagManagerRegistry $metaTagManagerRegistry,
		protected readonly TextCropper $textCropper
	) {
	}

	public function assignMetaTags(AbstractEntity $record, string $title): void
	{
		$this
			->addTitle($title)
			->addDescription($record)
			->addImage($record)
		;
	}

	public function addTitle(string $title): static
	{
		if ($title !== '') {
			$this->addProperty('og:title', $title);
		}

		return $this;
	}

	public function addDescription(AbstractEntity $record): static
	{
		$description = $this->getFirstText($record, ['seoDescription', 'abstract']);

		if ($description !== '') {
			$description = $this->textCropper->crop($description, self::DESCRIPTION_MAX_LENGTH, '…', true);

			$this->addProperty('og:description', $description);
			$this->addProperty('description', $description);
		}

		return $this;
	}

	public function addImage(AbstractEntity $record): static
	{
		$image = null;

		foreach ($this->getPropertyValues($record, ['seoImage', 'image']) as $candidate) {
			if ($candidate instanceof FileReference) {
				$image = $candidate;
				break;
			}
		}

		if (!$image) {
			return $this;
		}

		try {
			$file = $image->getOriginalResource();
			$imageUri = $this->imageService->getImageUri($file, true);
		} catch (Throwable) {
			return $this;
		}

		$alternative = trim((string)$file->getAlternative());

		$this->addProperty(
			'og:image',
			$imageUri,
			$alternative !== '' ? ['alt' => $alternative] : []
		);

		return $this;
	}

	public function addProperty(
		string $propertyName,
		string $propertyValue,
		array $subProperties = [],
		bool $replace = true
	): static {
		$this->metaTagManagerRegistry
			->getManagerForProperty($propertyName)
			->addProperty($propertyName, $propertyValue, $subProperties, $replace)
		;

		return $this;
	}

	protected function getPropertyValues(AbstractEntity $record, array $properties): iterable
	{
		foreach ($properties as $property) {
			if (ObjectAccess::isPropertyGettable($record, $property)) {
				yield ObjectAccess::getProperty($record, $property);
			}
		}
	}

	protected function getFirstText(AbstractEntity $record, array $properties): string
	{
		foreach ($this->getPropertyValues($record, $properties) as $value) {
			$text = PlainTextHelper::normalise($value);

			if ($text !== '') {
				return $text;
			}
		}

		return '';
	}
}
