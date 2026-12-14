<?php

declare(strict_types=1);

// Bootstrap file for ll_anthology PHPUnit tests

if (!defined('TYPO3')) {
	define('TYPO3', true);
}

// Set up autoloading for the extension classes
$autoloadFile = __DIR__ . '/../.Build/vendor/autoload.php';
if (file_exists($autoloadFile)) {
	require_once $autoloadFile;
} else {
	// Fallback: try to load from project root
	$projectAutoloadFile = __DIR__ . '/../../../../vendor/autoload.php';
	if (file_exists($projectAutoloadFile)) {
		require_once $projectAutoloadFile;
	}
}

// TYPO3 14 only keeps FlexFormService as a class alias of FlexFormTools, which the
// class-alias-loader does not apply when running from this extension's own .Build
if (
	!class_exists(\TYPO3\CMS\Core\Service\FlexFormService::class)
	&& class_exists(\TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools::class)
) {
	class_alias(
		\TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools::class,
		\TYPO3\CMS\Core\Service\FlexFormService::class
	);
}

// Set up minimal TCA configuration for testing
global $TCA;
if (!isset($TCA)) {
	$TCA = [];
}

// Set error reporting for tests
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Set timezone to avoid warnings
if (!ini_get('date.timezone')) {
	date_default_timezone_set('UTC');
}
