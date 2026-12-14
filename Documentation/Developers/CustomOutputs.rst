.. include:: ../Includes.rst.txt

==============
Custom Outputs
==============

By default, list and single views render as a normal page. An *output* is an alternative response format for either view, requested with the :samp:`output` argument and enabled per plugin by an integrator (see :doc:`../Integrators/Plugin`). Anthology ships with two outputs, :php:`HtmlOutput` (:samp:`html`) and :php:`JsonOutput` (:samp:`json`), and you can add your own, for example CSV, XML or an iCal feed.

The Components of an Output
===========================

An output is a single PHP class that:

1. Implements :php:`LiquidLight\Anthology\Output\OutputInterface`
2. Has the :php:`AsAnthologyOutput` attribute

The Output Class
================

**Classes/Output/CsvOutput.php**

.. code-block:: php

	<?php

	declare(strict_types=1);

	namespace Vendor\MyExtension\Output;

	use LiquidLight\Anthology\Attribute\AsAnthologyOutput;
	use LiquidLight\Anthology\Output\OutputInterface;
	use Psr\Http\Message\ResponseInterface;
	use TYPO3\CMS\Core\Http\Response;
	use TYPO3\CMS\Core\Utility\GeneralUtility;
	use TYPO3\CMS\Core\View\ViewInterface;
	use TYPO3\CMS\Extbase\Mvc\RequestInterface;
	use TYPO3\CMS\Extbase\Persistence\Generic\QueryResult;
	use TYPO3\CMS\Extbase\Reflection\ObjectAccess;

	#[AsAnthologyOutput('csv', 'LLL:EXT:my_extension/Resources/Private/Language/locallang_be.xlf:output.csv')]
	class CsvOutput implements OutputInterface
	{
		private array $settings;

		private array $records;

		public function injectConfiguration(
			array $settings,
			array|QueryResult $records,
			array $paginatedRecords,
			ViewInterface $view,
			RequestInterface $request
		): void {
			$this->settings = $settings;
			$this->records = $records instanceof QueryResult ? $records->toArray() : $records;
		}

		public function getResponse(): ResponseInterface
		{
			// Fields the integrator selected in "Enable output fields"
			$fields = array_map(
				GeneralUtility::underscoredToLowerCamelCase(...),
				GeneralUtility::trimExplode(',', $this->settings['allowOutputFields'] ?? '', true)
			);

			$handle = fopen('php://temp', 'r+');
			fputcsv($handle, $fields);

			foreach ($this->records as $record) {
				fputcsv(
					$handle,
					array_map(
						fn (string $field) => ObjectAccess::getProperty($record, $field),
						$fields
					)
				);
			}

			rewind($handle);

			$response = new Response();
			$response->getBody()->write(stream_get_contents($handle));

			return $response->withHeader('Content-Type', 'text/csv; charset=utf-8');
		}
	}

- **AsAnthologyOutput**: The first argument is the output *type*, the value used in the :samp:`output` argument (:samp:`?tx_llanthology_anthologyview[output]=csv`). The second is the name shown to integrators in the plugin settings and should be an XLIFF reference.
- **injectConfiguration()**: Called by Anthology before :php:`getResponse()`, to give the output everything it needs:

  - :php:`$settings`: the plugin's settings, including :php:`allowOutputFields` (a comma separated list of the fields the integrator selected)
  - :php:`$records`: in the list view, every record matching the current filters, **not** paginated. In the single view, an array containing only the current record
  - :php:`$paginatedRecords`: in the list view, the values assigned to the view for the current page (the paginator, pagination and so on). In the single view, an array containing only the current record
  - :php:`$view`: the list or single view, already populated with the same values the normal page uses
  - :php:`$request`: the current Extbase request

- **getResponse()**: Returns the PSR-7 response sent to the browser. Anthology sends it immediately and stops rendering the page.

.. important::
   It is the output's responsibility to respect :php:`allowOutputFields`. Never output a field the integrator has not selected, as the list of fields exists to stop sensitive data from being exposed.

Registering the Output
======================

There is nothing further to register. Anthology finds classes with the :php:`AsAnthologyOutput` attribute when the dependency injection container is built, as it does for filters and repositories, so the class only needs to be a service. The extension's :samp:`Services.yaml` needs autowiring and autoconfiguration enabled for the class (the default for most extensions):

**Configuration/Services.yaml**

.. code-block:: yaml

	services:
	  _defaults:
		autowire: true
		autoconfigure: true
		public: false

	  Vendor\MyExtension\:
		resource: '../Classes/*'

Clear the cache after adding the class. The output then appears in the **Enable output formats** field of every Anthology plugin, in both list and single mode.

A few things to be aware of:

- The class name (not the type) is stored in the plugin's settings. If you rename or move an output class, plugins that used it will need the format re-selecting
- Output types should be unique. If two classes use the same type, only one of them is available, so prefix yours with your extension name if you are concerned about clashes
- To remove or reorder the outputs offered, listen to :ref:`GetAnthologyRegistryEvent` for :php:`AnthologyOutputRegistry`

Built-in outputs
================

The :php:`HtmlOutput` and :php:`JsonOutput` classes in :samp:`Classes/Output` are small and are a good reference for writing your own.

- :php:`HtmlOutput` renders the list or single view template and returns it directly as an HTML response, rather than as part of the page. It does not use :php:`allowOutputFields`
- :php:`JsonOutput` returns the selected fields of each record as a JSON list (a list of one in the single view). Values are encoded as they are read from the model, so relationships and objects are not converted - add an output of your own if you need them transformed
