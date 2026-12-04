<?php
/**
 * Shared utilities functions for internal plugin use.
 *
 * Utilities are a domain antipattern - where ever possible, colocate methods with their related classes.
 *
 * @package OneDesign
 */

declare(strict_types = 1);

namespace OneDesign;

use OneDesign\Vendor\rtCamp\OnePress\Framework\Utils as Framework_Utils;

/**
 * Class - Utils
 *
 * `normalize_url()`, `get_current_site_url()` and `log()` come from the framework.
 */
final class Utils extends Framework_Utils {
	/**
	 * {@inheritDoc}
	 */
	protected const LOG_PREFIX = 'OneDesign';
}
