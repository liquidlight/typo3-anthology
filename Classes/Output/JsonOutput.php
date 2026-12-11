<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Output;

use LiquidLight\Anthology\Attribute\AsAnthologyOutput;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Extbase\Persistence\Generic\QueryResult;
use TYPO3\CMS\Extbase\Reflection\ObjectAccess;

#[AsAnthologyOutput('json', 'LLL:EXT:ll_anthology/Resources/Private/Language/locallang_be.xlf:output.format.json')]
class JsonOutput implements OutputInterface
{
	private array $settings;

	private array|QueryResult $records;

	public function injectConfiguration(
		array $settings,
		array|QueryResult $records,
		array $paginatedRecords,
		ViewInterface $view,
		RequestInterface $request
	): void {
		$this->settings = $settings;
		$this->records = $records;
	}

	public function getResponse(): JsonResponse
	{
		return new JsonResponse(
			$this->getRecordsOutput($this->getOutputFields())
		);
	}

	private function getRecordsOutput(array $outputFields): array
	{
		return array_map(
			fn (AbstractEntity $record) => array_filter(
				ObjectAccess::getGettableProperties($record),
				fn ($key) => in_array($key, $outputFields, true),
				ARRAY_FILTER_USE_KEY
			),
			$this->getRecords()
		);
	}

	private function getRecords(): array
	{
		if ($this->records instanceof QueryResult) {
			return $this->records->toArray();
		}

		return $this->records;
	}

	private function getOutputFields(): array
	{
		return array_map(
			GeneralUtility::underscoredToLowerCamelCase(...),
			GeneralUtility::trimExplode(',', $this->settings['allowOutputFields'] ?? '', true)
		);
	}
}
