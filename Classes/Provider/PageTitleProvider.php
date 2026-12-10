<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Provider;

use LiquidLight\Anthology\Helper\PlainTextHelper;
use TYPO3\CMS\Core\PageTitle\AbstractPageTitleProvider;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Reflection\ObjectAccess;

class PageTitleProvider extends AbstractPageTitleProvider
{
	public function setTitle(AbstractEntity $record, string $tcaName): void
	{
		$this->title = $this->resolveTitle($record, $tcaName);
	}

	/**
	 * The record's SEO title if it has one, otherwise the title built from
	 * the TCA label fields. Either way it is reduced to plain text, and it is
	 * also what is used for og:title so the two always match
	 */
	protected function resolveTitle(AbstractEntity $record, string $tcaName): string
	{
		if (ObjectAccess::isPropertyGettable($record, 'seoTitle')) {
			$seoTitle = PlainTextHelper::normalise(ObjectAccess::getProperty($record, 'seoTitle'));

			if ($seoTitle !== '') {
				return $seoTitle;
			}
		}

		return PlainTextHelper::normalise($this->resolveLabelTitle($record, $tcaName));
	}

	protected function resolveLabelTitle(AbstractEntity $record, string $tcaName): string
	{
		global $TCA;

		$labelKey = $TCA[$tcaName]['ctrl']['label'] ?? null;

		if (!$labelKey) {
			return '';
		}

		if (
			!($TCA[$tcaName]['ctrl']['label_alt'] ?? false)
			|| !($TCA[$tcaName]['ctrl']['label_alt_force'] ?? false)
		) {
			return (string)ObjectAccess::getProperty(
				$record,
				GeneralUtility::underscoredToLowerCamelCase($labelKey)
			);
		}

		$labelKeys = array_filter(
			GeneralUtility::trimExplode(
				',',
				$TCA[$tcaName]['ctrl']['label_alt'] ?? ''
			)
		);

		array_unshift($labelKeys, $labelKey);

		$titleComponents = array_map(
			fn ($labelKey) => (string)ObjectAccess::getProperty(
				$record,
				GeneralUtility::underscoredToLowerCamelCase($labelKey)
			),
			$labelKeys
		);

		return implode(' ', $titleComponents);
	}
}
