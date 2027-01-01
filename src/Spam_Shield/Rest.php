<?php
/**
 * Spam Shield: the challenge endpoint (R139, ADR-0060).
 *
 * @package Optikit
 */

namespace Optikit\Spam_Shield;

use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GET optikit/v1/shield/challenge?form=<id>: a fresh signed challenge,
 * never cached. The script asks for it after the page loaded, so pages
 * with protected forms can be fully cached (the HTML holds no token).
 */
final class Rest {

	/**
	 * Evaluator (difficulty).
	 *
	 * @var Guard
	 */
	private $guard;

	/**
	 * Creates the endpoint.
	 *
	 * @param Guard $guard Evaluator.
	 */
	public function __construct( Guard $guard ) {
		$this->guard = $guard;
	}

	/**
	 * Registers the route.
	 *
	 * @return void
	 */
	public function register(): void {
		register_rest_route(
			'optikit/v1',
			'/shield/challenge',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'challenge' ),
				// Public by design: the challenge only costs the browser a little work.
				'permission_callback' => '__return_true',
				'args'                => array(
					'form' => array(
						'type'     => 'string',
						'enum'     => Token::FORMS,
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * A challenge.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function challenge( WP_REST_Request $request ): WP_REST_Response {
		$bits     = $this->guard->pow_bits();
		$response = new WP_REST_Response(
			array(
				'token' => Token::issue( Guard::key(), (string) $request['form'], time(), $bits ),
				'bits'  => $bits,
				'ttl'   => Guard::max_age(),
			)
		);
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private' );
		$response->header( 'Pragma', 'no-cache' );
		return $response;
	}
}
