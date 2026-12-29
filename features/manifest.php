<?php
/**
 * Free Features shipped in features/<id>/ (ADR-0033, ADR-0040).
 * Kept in sync by tools/build-manifest.php.
 *
 * @package Optikit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array( 'payment-forms', 'payments' );
