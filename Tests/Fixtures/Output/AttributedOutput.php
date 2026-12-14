<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Fixtures\Output;

use LiquidLight\Anthology\Attribute\AsAnthologyOutput;
use LiquidLight\Anthology\Output\OutputInterface;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Extbase\Persistence\Generic\QueryResult;

#[AsAnthologyOutput('fixture', 'Fixture label')]
class AttributedOutput implements OutputInterface
{
	public array $settings = [];

	public array|QueryResult|null $records = null;

	public array $paginatedRecords = [];

	public ?ViewInterface $view = null;

	public ?RequestInterface $request = null;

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
		$this->settings = $settings;
		$this->records = $records;
		$this->paginatedRecords = $paginatedRecords;
		$this->view = $view;
		$this->request = $request;
	}
}
