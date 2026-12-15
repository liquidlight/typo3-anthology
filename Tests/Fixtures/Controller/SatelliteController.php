<?php

declare(strict_types=1);

namespace LiquidLight\Anthology\Tests\Fixtures\Controller;

use LiquidLight\Anthology\Controller\AnthologyController;

/**
 * Stands in for a satellite extension's controller (e.g. NewsController),
 * which extends AnthologyController but is registered under its own extension
 */
class SatelliteController extends AnthologyController
{
}
