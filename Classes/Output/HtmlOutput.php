<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Output;

use LiquidLight\Anthology\Attribute\AsAnthologyOutput;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\CMS\Extbase\Persistence\Generic\QueryResult;

#[AsAnthologyOutput('html', 'LLL:EXT:ll_anthology/Resources/Private/Language/locallang_be.xlf:output.format.html')]
class HtmlOutput implements OutputInterface
{
	private ViewInterface $view;

	public function injectConfiguration(
		array $settings,
		array|QueryResult $records,
		array $paginatedRecords,
		ViewInterface $view
	): void {
		$this->view = $view;
	}

	public function getResponse(): HtmlResponse
	{
		return new HtmlResponse(
			$this->view->render()
		);
	}
}
