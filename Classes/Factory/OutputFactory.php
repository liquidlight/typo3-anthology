<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Factory;

use LiquidLight\Anthology\Attribute\AsAnthologyOutput;
use LiquidLight\Anthology\Output\OutputInterface;
use LiquidLight\Anthology\Registry\AnthologyOutputRegistry;
use ReflectionClass;
use RuntimeException;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Extbase\Persistence\Generic\QueryResult;

class OutputFactory
{
	private array $outputs = [];

	public function __construct(
		private readonly AnthologyOutputRegistry $outputRegistry
	) {
	}

	public function getOutputs(): array
	{
		if ($this->outputs !== []) {
			return $this->outputs;
		}

		$outputClasses = $this->outputRegistry->get();

		$this->outputs = array_combine(
			array_map(
				function ($outputClass) {
					$reflectionClass = new ReflectionClass($outputClass);

					foreach ($reflectionClass->getAttributes(AsAnthologyOutput::class) as $outputAttribute) {
						return $outputAttribute->newInstance()->outputType;
					}
				},
				$outputClasses
			),
			$outputClasses
		);

		return $this->outputs;
	}

	public function getOutput(
		string $outputClass,
		array $settings,
		array|QueryResult $records,
		array $paginatedRecords,
		ViewInterface $view,
		RequestInterface $request
	): OutputInterface {
		$outputClass = trim($outputClass, '\\');

		$output = GeneralUtility::makeInstance($outputClass);

		if (!$output instanceof OutputInterface) {
			throw new RuntimeException(
				sprintf(
					'"%s" is not a valid instance of "%s"',
					$output::class,
					OutputInterface::class,
				),
				1758814328
			);
		}

		$output->injectConfiguration(
			$settings,
			$records,
			$paginatedRecords,
			$view,
			$request
		);

		return $output;
	}

	public function getOutputLabel(string|OutputInterface $output): ?string
	{
		return $this->getOutputProperty(
			output: $output,
			propertyName: 'outputName'
		);
	}

	private function getOutputProperty(
		string|OutputInterface $output,
		string $propertyName
	): ?string {
		$outputReflection = new ReflectionClass($output);
		$outputAttributes = $outputReflection->getAttributes(
			AsAnthologyOutput::class
		);

		if (count($outputAttributes) === 0) {
			return null;
		}

		return $outputAttributes[array_key_first($outputAttributes)]
			->newInstance()
			?->{$propertyName} ?? null
		;
	}
}
