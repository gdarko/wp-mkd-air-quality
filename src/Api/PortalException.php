<?php
/**
 * Portal errors.
 *
 * @package MKDAIQ
 */

declare( strict_types=1 );

namespace MKDAIQ\Api;

use RuntimeException;

/**
 * The portal could not be reached, or answered with something unexpected.
 */
final class PortalException extends RuntimeException {}
