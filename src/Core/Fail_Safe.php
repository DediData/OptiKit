<?php
/**
 * Fail-safe for fatal errors, safe mode and debug logging.
 *
 * @package Optikit
 */

namespace Optikit\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns off the module that caused a PHP fatal error (ADR-0013).
 *
 * Exceptions thrown while a module loads, boots or runs an admin action are
 * caught by Registry::safely(). Fatal errors (parse errors, out-of-memory,
 * calls to undefined functions) end the request, so they are handled at
 * shutdown: the file of the error is mapped to modules/<id>/ (or to an
 * add-on module's directory) and a failure is recorded for that module only.
 * A module is turned off after `threshold()` failures within `window()`
 * seconds (default 2 within 10 minutes), or at once when its metadata says
 * `'failsafe' => 'immediate'`.
 */
final class Fail_Safe {

	const FATAL_TYPES = array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR );

	/**
	 * Module registry.
	 *
	 * @var Registry
	 */
	private $registry;

	/**
	 * Whether the current fatal error was handled already.
	 *
	 * @var bool
	 */
	private $handled = false;

	/**
	 * Creates the fail-safe.
	 *
	 * @param Registry $registry Module registry.
	 */
	public function __construct( Registry $registry ) {
		$this->registry = $registry;
	}

	/**
	 * Hooks the fatal-error handling. WordPress' own fatal error handler runs
	 * first and may stop the request with wp_die() before later shutdown
	 * functions run, so the fault is recorded from its `wp_php_error_message`
	 * filter too; a shutdown function covers the cases where WordPress does
	 * not show its error page.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'wp_php_error_message', array( $this, 'on_wp_error_page' ), 1, 2 );
		register_shutdown_function( array( $this, 'on_shutdown' ) );
	}

	/**
	 * Filter wp_php_error_message: record the fault, return the message unchanged.
	 *
	 * @param mixed $message Error page message.
	 * @param mixed $error   error_get_last() array.
	 * @return mixed
	 */
	public function on_wp_error_page( $message, $error ) {
		if ( is_array( $error ) ) {
			$this->handle( $error );
		}
		return $message;
	}

	/**
	 * Shutdown: handle the last error if it is fatal.
	 *
	 * @return void
	 */
	public function on_shutdown(): void {
		$error = error_get_last();
		if ( is_array( $error ) ) {
			$this->handle( $error );
		}
	}

	/**
	 * Records a fatal error for the module whose file caused it.
	 *
	 * @param array<string, mixed> $error error_get_last() array.
	 * @return void
	 */
	public function handle( array $error ): void {
		if ( $this->handled || ! isset( $error['type'], $error['file'] ) || ! in_array( (int) $error['type'], self::FATAL_TYPES, true ) ) {
			return;
		}
		$this->handled = true;
		$id            = $this->registry->module_for_file( (string) $error['file'] );
		if ( null === $id ) {
			return;
		}
		$message = isset( $error['message'] ) ? strtok( (string) $error['message'], "\n" ) : '';
		// on_disable() is not called after a fatal error: the module's code cannot be trusted to load.
		$this->registry->fail( $id, 'Fatal error: ' . $message, (string) $error['file'], isset( $error['line'] ) ? (int) $error['line'] : 0, false );
	}

	/**
	 * Whether OPTIKIT_SAFE_MODE is on: no module boots.
	 *
	 * @return bool
	 */
	public static function safe_mode(): bool {
		return defined( 'OPTIKIT_SAFE_MODE' ) && OPTIKIT_SAFE_MODE;
	}

	/**
	 * Failures needed before a module is turned off.
	 *
	 * @return int
	 */
	public static function threshold(): int {
		/**
		 * Filters how many errors within the window turn a module off (default 2; 1 = at once).
		 *
		 * @param int $threshold Errors.
		 */
		return max( 1, (int) apply_filters( 'optikit_failsafe_threshold', 2 ) );
	}

	/**
	 * Seconds within which the failures must happen.
	 *
	 * @return int
	 */
	public static function window(): int {
		/**
		 * Filters the fail-safe window in seconds (default 600).
		 *
		 * @param int $window Seconds.
		 */
		return max( 1, (int) apply_filters( 'optikit_failsafe_window', 600 ) );
	}

	/**
	 * With OPTIKIT_DEBUG, writes the error (and its stack trace) to the PHP error log.
	 *
	 * @param string          $id      Module id.
	 * @param string          $message Message.
	 * @param string          $file    File.
	 * @param int             $line    Line.
	 * @param \Throwable|null $error   Throwable, for the stack trace.
	 * @return void
	 */
	public static function log( string $id, string $message, string $file, int $line, ?\Throwable $error = null ): void {
		if ( ! defined( 'OPTIKIT_DEBUG' ) || ! OPTIKIT_DEBUG ) {
			return;
		}
		$text = sprintf( 'OptiKit module "%1$s" failed: %2$s in %3$s:%4$d', $id, $message, $file, $line );
		if ( null !== $error ) {
			$text .= "\n" . $error->getTraceAsString();
		}
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Opt-in debug logging (OPTIKIT_DEBUG).
		error_log( $text );
	}
}
