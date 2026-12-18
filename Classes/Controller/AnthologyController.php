<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Controller;

use LiquidLight\Anthology\Domain\Repository\FilterRepository;
use LiquidLight\Anthology\EventListener\RecordHrefLangEventListener;
use LiquidLight\Anthology\Events\BeforeAnthologyListViewRenderEvent;
use LiquidLight\Anthology\Events\BeforeAnthologySingleViewRenderEvent;
use LiquidLight\Anthology\Events\BeforeGetRecordsEvent;
use LiquidLight\Anthology\Factory\FilterFactory;
use LiquidLight\Anthology\Factory\OutputFactory;
use LiquidLight\Anthology\Factory\PreFilterFactory;
use LiquidLight\Anthology\Factory\RepositoryFactory;
use LiquidLight\Anthology\Provider\MetaTagProvider;
use LiquidLight\Anthology\Provider\PageTitleProvider;
use Psr\Http\Message\ResponseInterface;
use ReflectionClass;
use RuntimeException;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\ImmediateResponseException;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Pagination\SlidingWindowPagination;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Http\ForwardResponse;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Pagination\QueryResultPaginator;
use TYPO3\CMS\Extbase\Persistence\Generic\Qom\ConstraintInterface;
use TYPO3\CMS\Extbase\Persistence\Generic\QueryResult;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;
use TYPO3\CMS\Frontend\Controller\ErrorController;
use TYPO3\CMS\Frontend\Page\PageAccessFailureReasons;

class AnthologyController extends ActionController
{
	protected const LIST_MODE = 'list';

	protected const SINGLE_MODE = 'single';

	protected const DEFAULT_PER_PAGE = 10;

	protected const DEFAULT_MAXIMUM_LINKS = 8;

	protected Repository $repository;

	protected int $recordUid;

	protected AbstractEntity $record;

	public function __construct(
		protected RepositoryFactory $repositoryFactory,
		protected FilterFactory $filterFactory,
		protected PreFilterFactory $preFilterFactory,
		protected FilterRepository $filterRepository,
		protected OutputFactory $outputFactory,
		protected PageTitleProvider $pageTitleProvider,
		protected RecordHrefLangEventListener $recordHrefLangEventListener,
		protected PackageManager $packageManager,
		protected MetaTagProvider $metaTagProvider
	) {
	}

	public function viewAction(): ResponseInterface
	{
		switch ($this->settings['mode']) {
			case static::LIST_MODE:
				return new ForwardResponse(static::LIST_MODE);

			case static::SINGLE_MODE:
				return new ForwardResponse(static::SINGLE_MODE);

			default:
				throw new ImmediateResponseException(
					$this->pageNotFoundAction(
						sprintf(
							'Invalid mode "%s" selected',
							$this->settings['mode']
						),
					),
					1759164121
				);
		}
	}

	public function listAction(): ResponseInterface
	{
		$this->addTemplatePaths();
		$this->assignDefaults();

		$this->view->assign('filters', $this->getFilters());

		$paginatedItems = $this->getPaginatedItems();
		$this->view->assignMultiple($paginatedItems);

		$this->eventDispatcher->dispatch(
			new BeforeAnthologyListViewRenderEvent(
				$this->settings,
				$this->view,
				$this->request
			)
		);

		[$outputFormat, $availableOutputs] = $this->getOutputFormat();

		if ($outputFormat && $availableOutputs) {
			throw new ImmediateResponseException(
				$this->outputFactory->getOutput(
					$availableOutputs[$outputFormat],
					$this->settings,
					$this->getRecords(),
					$paginatedItems,
					$this->view,
					$this->request
				)->getResponse()
			);
		}

		return $this->htmlResponse();
	}

	public function singleAction(): ResponseInterface
	{
		$this->addTemplatePaths();
		$this->assignDefaults();

		$recordUid = $this->request->hasArgument('record')
			? $this->request->getArgument('record')
			: 0;

		if (!$recordUid) {
			throw new ImmediateResponseException(
				$this->pageNotFoundAction(
					'Invalid or no record UID supplied',
				),
				1759233850
			);
		}

		$this->recordUid = (int)$recordUid;

		/** @var ?AbstractEntity */
		$record = $this->getRepository()->findByUid((int)$recordUid);

		if (!$record) {
			throw new ImmediateResponseException(
				$this->pageNotFoundAction(
					sprintf(
						'Record with UID %d not found',
						$recordUid
					)
				),
				1759233928
			);
		}

		$this->record = $record;
		$tableName = $this->repositoryFactory->getTcaName($this->getRepository());

		$this->pageTitleProvider->setTitle($record, $tableName);
		$this->recordHrefLangEventListener
			->setTableName($tableName)
			->setRecordUid($record->getUid() ?? 0)
		;

		$this->view->assign('record', $record);
		$this->metaTagProvider->assignMetaTags($record, $this->pageTitleProvider->getTitle());

		$this->eventDispatcher->dispatch(
			new BeforeAnthologySingleViewRenderEvent(
				$record,
				$this->settings,
				$this->view,
				$this->request
			)
		);

		[$outputFormat, $availableOutputs] = $this->getOutputFormat();

		if ($outputFormat && $availableOutputs) {
			throw new ImmediateResponseException(
				$this->outputFactory->getOutput(
					$availableOutputs[$outputFormat],
					$this->settings,
					[$record],
					[$record],
					$this->view,
					$this->request
				)->getResponse()
			);
		}

		return $this->htmlResponse();
	}

	protected function pageNotFoundAction(string $reason = ''): ResponseInterface
	{
		return GeneralUtility::makeInstance(ErrorController::class)
			->pageNotFoundAction(
				$this->request,
				$reason,
				[
					'code' => PageAccessFailureReasons::PAGE_NOT_FOUND,
				]
			)
		;
	}

	// Shared variables
	protected function assignDefaults(): void
	{
		$context = Environment::getContext();
		$environment = match (true) {
			$context->isDevelopment() => 'Development',
			$context->isProduction() => 'Production',
			default => (string)$context,
		};

		$this->view->assignMultiple([
			'environment' => $environment,
			'configuration' => $this->request->getAttribute('site')->getConfiguration(),
			'pageUid' => (string)$this->request->getAttribute('routing')?->getPageId(),
			'modelName' => $this->getModelName(),
		]);
	}

	protected function addTemplatePaths(): void
	{
		$repositoryPackageKey = $this->getRepositoryPackageKey();

		if (!$repositoryPackageKey) {
			return;
		}

		$repositoryExtensionPath = ExtensionManagementUtility::extPath($repositoryPackageKey);

		$modelName = $this->getModelName();

		$renderingContext = $this->view->getRenderingContext();
		$templatePaths = $renderingContext->getTemplatePaths();

		// Get current paths
		$layoutRootPaths = $templatePaths->getLayoutRootPaths();
		$templateRootPaths = $templatePaths->getTemplateRootPaths();
		$partialRootPaths = $templatePaths->getPartialRootPaths();

		// Compile paths in current extension
		$layoutRootPaths[] = $repositoryExtensionPath . 'Resources/Private/Layouts/';
		$templateRootPaths[] = $repositoryExtensionPath . 'Resources/Private/Templates/';
		$partialRootPaths[] = $repositoryExtensionPath . 'Resources/Private/Partials/';

		// Compile global Anthology paths configured in Typoscript
		$layoutRootPaths = array_replace($layoutRootPaths, $this->resolveRootPaths($this->settings['view']['layoutRootPaths'] ?? []));
		$templateRootPaths = array_replace($templateRootPaths, $this->resolveRootPaths($this->settings['view']['templateRootPaths'] ?? []));
		$partialRootPaths = array_replace($partialRootPaths, $this->resolveRootPaths($this->settings['view']['partialRootPaths'] ?? []));

		// Compile model specific paths configured in Typoscript
		$layoutRootPaths = array_replace($layoutRootPaths, $this->resolveRootPaths($this->settings['view'][strtolower($modelName)]['layoutRootPaths'] ?? []));
		$templateRootPaths = array_replace($templateRootPaths, $this->resolveRootPaths($this->settings['view'][strtolower($modelName)]['templateRootPaths'] ?? []));
		$partialRootPaths = array_replace($partialRootPaths, $this->resolveRootPaths($this->settings['view'][strtolower($modelName)]['partialRootPaths'] ?? []));

		// Set compiled paths
		$templatePaths->setLayoutRootPaths($layoutRootPaths);
		$templatePaths->setTemplateRootPaths($templateRootPaths);
		$templatePaths->setPartialRootPaths($partialRootPaths);

		// If the template has been set in the plugin settings, add it here
		$template = $this->getTemplateOverride();

		if ($template !== null) {
			$this->view->getRenderingContext()->setControllerAction($template);
		}
	}

	/**
	 * The template name comes from the FlexForm, so only a plain name is accepted
	 */
	protected function getTemplateOverride(): ?string
	{
		$template = $this->settings['template'] ?? null;

		return is_string($template) && preg_match('#^[A-Za-z0-9]+(?:/[A-Za-z0-9]+)*$#D', $template) === 1
			? $template
			: null;
	}

	protected function resolveRootPaths(array $rootPaths): array
	{
		return array_filter(
			array_map(
				GeneralUtility::getFileAbsFileName(...),
				$rootPaths
			)
		);
	}

	protected function getRepositoryPackageKey(): ?string
	{
		foreach ($this->packageManager->getActivePackages() as $package) {
			foreach (array_keys((array)($package->getValueFromComposerManifest()?->autoload?->{'psr-4'})) as $namespace) {
				if (strpos($this->getRepository()::class, $namespace) === 0) {
					return $package->getPackageKey();
				}
			}
		}

		return null;
	}

	protected function getModelName(): ?string
	{
		$modelClass = $this->repository->createQuery()->getType();
		$modelReflection = new ReflectionClass($modelClass);

		return $modelReflection?->getShortName();
	}

	protected function getPaginatedItems(): array
	{
		$currentPage = $this->request->hasArgument('currentPage')
			&& (bool)($this->settings['enablePagination'] ?? false)
			? (int)$this->request->getArgument('currentPage')
			: 1;

		$records = $this->getRecords();

		$paginator = new QueryResultPaginator(
			$records,
			$currentPage,
			(int)(
				$this->settings['itemsPerPage'] ?? false
				? $this->settings['itemsPerPage']
				: static::DEFAULT_PER_PAGE
			)
		);

		$pagination = new SlidingWindowPagination(
			$paginator,
			(int)(
				$this->settings['maximumPaginationLinks'] ?? false
				? $this->settings['maximumPaginationLinks']
				: static::DEFAULT_MAXIMUM_LINKS
			)
		);

		return [
			'currentPage' => $currentPage,
			'pagination' => $pagination,
			'paginator' => $paginator,
		];
	}

	protected function getRecords(): QueryResult
	{
		$repository = $this->getRepository();
		$filters = $this->getFilters(true);
		$preFilters = $this->getPreFilters();

		$query = $repository->createQuery();

		if (!empty($this->settings['sortBy'])) {
			$query->setOrderings([
				$this->settings['sortBy'] => !empty($this->settings['sortByDirection']) ? $this->settings['sortByDirection'] : QueryInterface::ORDER_ASCENDING,
			]);
		}

		$constraints = $this->filterFactory->getConstraints($filters, $query);
		$preFilterConstraints = $this->preFilterFactory->getConstraints($preFilters, $query);

		$constraintModeMethod = $this->getConstraintModeMethod($this->settings['filterMode']);
		$preFilterConstraintModeMethod = $this->getConstraintModeMethod($this->settings['preFilterMode'] ?? 'and');

		$this->eventDispatcher->dispatch(
			new BeforeGetRecordsEvent(
				$repository,
				$query,
				$constraints,
				$constraintModeMethod,
				$preFilterConstraints,
				$preFilterConstraintModeMethod,
				$this->view,
				$this->request,
				$this->settings
			)
		);

		/**
		 * Each group is combined by its own mode, then ANDed together, so
		 * pre-filters always constrain the result regardless of `filterMode`.
		 * An empty group is treated as "no constraint" rather than calling
		 * `logicalOr()` with zero arguments, which TYPO3 resolves to an
		 * always-false constraint (unlike `logicalAnd()`, which is always-true).
		 */
		$topLevelConstraints = array_filter([
			$this->combineConstraints($query, $constraints, $constraintModeMethod),
			$this->combineConstraints($query, $preFilterConstraints, $preFilterConstraintModeMethod),
		]);

		return $query
			->matching(
				empty($topLevelConstraints)
					? $query->logicalAnd()
					: $query->logicalAnd(...$topLevelConstraints)
			)
			->execute()
		;
	}

	protected function getConstraintModeMethod(string $mode): string
	{
		return match ($mode) {
			'and' => 'logicalAnd',
			'or' => 'logicalOr',
			default => throw new RuntimeException(
				'Invalid filter mode selected',
				1761738397
			),
		};
	}

	protected function combineConstraints(
		QueryInterface $query,
		array $constraints,
		string $constraintModeMethod
	): ?ConstraintInterface {
		if (empty($constraints)) {
			return null;
		}

		return $query->{$constraintModeMethod}(...$constraints);
	}

	protected function getRepository(): Repository
	{
		if (isset($this->repository)) {
			return $this->repository;
		}

		$this->repository = $this->repositoryFactory->getRepository(
			$this->settings['repository']
		);

		return $this->repository;
	}

	protected function getFilters(bool $ignoreUnsetFilters = false): array
	{
		$filterQuerySettings = $this->filterRepository->createQuery()->getQuerySettings();
		$filterQuerySettings->setRespectStoragePage(false);
		$this->filterRepository->setDefaultQuerySettings($filterQuerySettings);

		$activeFilters = $this->getActiveFilters();
		$filterUids = GeneralUtility::intExplode(',', $this->settings['filters'], true);
		$requestedUids = $ignoreUnsetFilters
			? array_intersect($filterUids, array_keys($activeFilters ?? []))
			: $filterUids;

		$filters = $this->orderFiltersByUids(
			$this->filterRepository->findByUids($requestedUids),
			$requestedUids
		);

		$this->settings['recordStorageUids'] = $filterQuerySettings->getStoragePageIds();
		$this->settings['tca'] = $this->repositoryFactory->getTcaName($this->settings['repository']);

		foreach ($filters as $filter) {
			// @extensionScannerIgnoreLine
			$filter->setOptions($this->filterFactory->getFilters()[$filter->filterType]::getOptions($filter, $this->settings));
			$filter->setParameter($activeFilters[$filter->getUid()] ?? null);
		}

		return $filters;
	}

	protected function getPreFilters(): array
	{
		$filterQuerySettings = $this->filterRepository->createQuery()->getQuerySettings();
		$filterQuerySettings->setRespectStoragePage(false);
		$this->filterRepository->setDefaultQuerySettings($filterQuerySettings);

		$filterUids = GeneralUtility::intExplode(',', $this->settings['preFilters'] ?? '', true);

		$filters = $this->orderFiltersByUids(
			$this->filterRepository->findByUids($filterUids),
			$filterUids
		);

		foreach ($filters as $filter) {
			$filter->setParameter($filter->getParsedSettings()['preFilterValue'] ?? null);
		}

		return $filters;
	}

	protected function orderFiltersByUids(iterable $filters, array $uids): array
	{
		$filtersByUid = [];
		foreach ($filters as $filter) {
			$filtersByUid[$filter->getUid()] = $filter;
		}

		$orderedFilters = [];
		foreach ($uids as $uid) {
			if (isset($filtersByUid[$uid])) {
				$orderedFilters[] = $filtersByUid[$uid];
			}
		}

		return $orderedFilters;
	}

	protected function getActiveFilters(): ?array
	{
		$activeFilters = $this->request->hasArgument('filter')
			? array_filter($this->request->getArgument('filter'))
			: [];

		// @extensionScannerIgnoreLine
		unset($activeFilters['init']);

		return count($activeFilters) ? $activeFilters : null;
	}

	protected function getOutputFormat(): ?array
	{
		$outputFormat = $this->request->hasArgument('output')
			? $this->request->getArgument('output')
			: null;

		if (!$outputFormat) {
			return null;
		}

		$availableOutputs = $this->outputFactory->getOutputs();

		return is_scalar($outputFormat)
			&& ($availableOutputs[$outputFormat] ?? false)
			&& in_array(
				$availableOutputs[$outputFormat],
				GeneralUtility::trimExplode(',', $this->settings['enableOutputs'] ?? '', true)
			)
			? [$outputFormat, $availableOutputs]
			: null;
	}
}
