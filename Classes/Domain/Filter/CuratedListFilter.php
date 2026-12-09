<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Domain\Filter;

use LiquidLight\Anthology\Attribute\AsAnthologyPreFilter;
use LiquidLight\Anthology\Domain\Filter\AbstractFilter;
use LiquidLight\Anthology\Domain\Filter\FilterInterface;
use LiquidLight\Anthology\Domain\Model\Filter;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\Generic\Qom\ComparisonInterface;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;

#[AsAnthologyPreFilter('llanthology_curatedlist')]
class CuratedListFilter extends AbstractFilter implements FilterInterface
{
	protected const LABEL = 'LLL:EXT:ll_anthology/Resources/Private/Language/locallang_tca.xlf:tx_anthology_domain_model_filter.filter_type.curatedList';

	public static function getConstraint(
		Filter $filter,
		QueryInterface $query
	): ?ComparisonInterface {
		$parameter = $filter->getParameter();

		$uids = is_scalar($parameter)
			? array_values(array_filter(GeneralUtility::intExplode(',', (string)$parameter, true)))
			: [];

		// An empty curated list must match nothing; an empty IN() list throws
		return $query->in('uid', $uids ?: [0]);
	}
}
