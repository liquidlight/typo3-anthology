<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Hook;

use LiquidLight\Anthology\Hook\AbstractConfigurationHook;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\Query\QueryHelper;

class FilterConfigurationHook extends AbstractConfigurationHook
{
	private const SEARCH_FIELD_TYPES = [
		'input',
		'text',
	];

	private const DATE_FIELD_TYPES = [
		'datetime',
	];

	private const PRE_FILTERS_FIELD_NAME = 'settings.preFilters';

	public function getAvailableFilters(array &$params): void
	{
		$filters = ($params['inlineParentFieldName'] ?? null) === self::PRE_FILTERS_FIELD_NAME
			? $this->preFilterFactory->getFilters()
			: $this->filterFactory->getFilters();

		$filterItems = array_map(
			fn ($filterType, $filterClass) => [
				'label' => $filterClass::getLabel(),
				'value' => $filterType,
			],
			array_keys($filters),
			$filters
		);

		usort($filterItems, fn ($a, $b) => $a['label'] <=> $b['label']);

		$params['items'] = [
			[
				'label' => 'LLL:EXT:ll_anthology/Resources/Private/Language/locallang_tca.xlf:tx_anthology_domain_model_filter.filter_type.please_select',
				'value' => 0,
			],
			...$filterItems,
		];
	}

	public function getSearchFields(array &$params): void
	{
		$this->getFields($params, self::SEARCH_FIELD_TYPES);
	}

	public function getDateFields(array &$params): void
	{
		$this->getFields($params, self::DATE_FIELD_TYPES);
	}

	public function getAvailableRecords(array &$params): void
	{
		$anthologyPluginUid = $this->getAnthologyPluginUid($params);

		if (!$anthologyPluginUid) {
			return;
		}

		$tcaName = $this->getAnthologyPluginTca($anthologyPluginUid);

		if (!$tcaName || !isset($GLOBALS['TCA'][$tcaName])) {
			return;
		}

		$queryBuilder = $this->connectionPool->getQueryBuilderForTable($tcaName);

		$queryBuilder
			->select('*')
			->from($tcaName)
		;

		// Skip translations to avoid duplicate entries
		$languageField = $GLOBALS['TCA'][$tcaName]['ctrl']['languageField'] ?? null;

		if ($languageField) {
			$queryBuilder->where(
				$queryBuilder->expr()->eq(
					$languageField,
					$queryBuilder->createNamedParameter(0, Connection::PARAM_INT)
				)
			);
		}

		// Match the TCA's sort order
		$tcaCtrl = $GLOBALS['TCA'][$tcaName]['ctrl'];

		$orderings = isset($tcaCtrl['sortby'])
			? [[$tcaCtrl['sortby'], 'ASC']]
			: QueryHelper::parseOrderBy((string)($tcaCtrl['default_sortby'] ?? ''));

		foreach ($orderings as [$fieldName, $direction]) {
			$queryBuilder->addOrderBy($fieldName, $direction);
		}

		// Add options
		$params['items'] = array_map(
			fn ($row) => [
				'label' => BackendUtility::getRecordTitle($tcaName, $row),
				'value' => (int)$row['uid'],
			],
			$queryBuilder->executeQuery()->fetchAllAssociative()
		);
	}
}
