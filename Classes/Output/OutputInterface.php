<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Output;

use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Extbase\Persistence\Generic\QueryResult;

interface OutputInterface
{
	public function getResponse(): ResponseInterface;

	public function injectConfiguration(
		array $settings,
		array|QueryResult $records,
		array $paginatedRecords,
		ViewInterface $view,
		RequestInterface $request
	): void;
}
