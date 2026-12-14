<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Fixtures\Output;

use LiquidLight\Anthology\Output\OutputInterface;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Extbase\Persistence\Generic\QueryResult;

class UnattributedOutput implements OutputInterface
{
	public function getResponse(): ResponseInterface
	{
		return new JsonResponse([]);
	}

	public function injectConfiguration(
		array $settings,
		array|QueryResult $records,
		array $paginatedRecords,
		ViewInterface $view,
		RequestInterface $request
	): void {
	}
}
