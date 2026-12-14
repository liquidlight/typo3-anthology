<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Output;

use LiquidLight\Anthology\Attribute\AsAnthologyOutput;
use TYPO3\CMS\Core\Http\JsonResponse;

#[AsAnthologyOutput('json', 'LLL:EXT:ll_anthology/Resources/Private/Language/locallang_be.xlf:output.format.json')]
class JsonOutput extends AbstractAnthologyOutput implements OutputInterface
{
	public function getResponse(): JsonResponse
	{
		return new JsonResponse(
			$this->getRecordsOutput($this->getOutputFields())
		);
	}
}
