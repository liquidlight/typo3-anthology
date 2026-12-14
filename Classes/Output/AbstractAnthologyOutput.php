<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Output;

use LiquidLight\Anthology\Output\OutputInterface;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Extbase\Persistence\Generic\QueryResult;
use TYPO3\CMS\Extbase\Reflection\ObjectAccess;

abstract class AbstractAnthologyOutput implements OutputInterface
{
	protected array $settings;

	protected array $records;

	protected array $paginatedRecords;

	protected ViewInterface $view;

	protected RequestInterface $request;

	public function injectConfiguration(
		array $settings,
		array|QueryResult $records,
		array $paginatedRecords,
		ViewInterface $view,
		RequestInterface $request
	): void {
		$this->settings = $settings;
		$this->records = $records instanceof QueryResult ? $records->toArray() : $records;
		$this->paginatedRecords = $paginatedRecords;
		$this->view = $view;
		$this->request = $request;
	}

	abstract public function getResponse(): ResponseInterface;

	protected function getRecordsOutput(array $outputFields): array
	{
		return $this->getRecordOutputFields($this->records);
	}

	protected function getRecordOutputFields(array $records): array
	{
		return array_map(
			fn (AbstractEntity $record) => array_filter(
				ObjectAccess::getGettableProperties($record),
				fn ($key) => in_array($key, $this->getOutputFields(), true),
				ARRAY_FILTER_USE_KEY
			),
			$records
		);
	}

	protected function getOutputFields(): array
	{
		return array_map(
			GeneralUtility::underscoredToLowerCamelCase(...),
			GeneralUtility::trimExplode(',', $this->settings['allowOutputFields'] ?? '', true)
		);
	}
}
