<?php
/**
 * Outgoing HTTPS calls to payment gateways: JSON and SOAP 1.1 over wp_remote_post().
 *
 * @package Optikit
 */

namespace Optikit\Payments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every call: POST, 20 s timeout (filter optikit_payments_http_timeout),
 * TLS certificates verified, no redirects followed. Responses are parsed
 * strictly; XML is parsed without network access or entity expansion.
 * Tests replace responses with the core `pre_http_request` filter.
 */
final class Http {

	/**
	 * Request arguments shared by all calls.
	 *
	 * @param array<string, string> $headers Headers.
	 * @param string                $body    Body.
	 * @return array<string, mixed>
	 */
	private static function args( array $headers, string $body ): array {
		/**
		 * Filters the timeout of calls to payment gateways, in seconds (5–60).
		 *
		 * @param int $timeout Default 20.
		 */
		$timeout = (int) apply_filters( 'optikit_payments_http_timeout', 20 );
		return array(
			'method'      => 'POST',
			'timeout'     => max( 5, min( 60, $timeout ) ),
			'redirection' => 0,
			'sslverify'   => true,
			'headers'     => $headers,
			'body'        => $body,
			'user-agent'  => 'OptiKit/' . OPTIKIT_VERSION . '; ' . home_url( '/' ),
		);
	}

	/**
	 * POSTs JSON and decodes the JSON answer.
	 *
	 * @param string                $url     HTTPS URL.
	 * @param array<string, mixed>  $body    Body.
	 * @param array<string, string> $headers Extra headers.
	 * @return array{ok: bool, status: int, json: array<string, mixed>, error: string}
	 */
	public static function json( string $url, array $body, array $headers = array() ): array {
		$response = wp_remote_post(
			$url,
			self::args(
				array_merge(
					array(
						'Content-Type' => 'application/json',
						'Accept'       => 'application/json',
					),
					$headers
				),
				(string) wp_json_encode( $body )
			)
		);
		if ( is_wp_error( $response ) ) {
			return array(
				'ok'     => false,
				'status' => 0,
				'json'   => array(),
				'error'  => 'http_error',
			);
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$json   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		return array(
			'ok'     => is_array( $json ),
			'status' => $status,
			'json'   => is_array( $json ) ? $json : array(),
			'error'  => is_array( $json ) ? '' : 'invalid_response',
		);
	}

	/**
	 * Calls a SOAP 1.1 operation with a hand-built envelope (no ext-soap,
	 * no third-party SOAP library) and returns the text of its `return` element.
	 *
	 * @param string               $url       Service URL (without ?wsdl).
	 * @param string               $xmlns     Target namespace of the operation.
	 * @param string               $operation Operation name, e.g. bpPayRequest.
	 * @param array<string, mixed> $params    Parameters in the order of the WSDL.
	 * @return array{ok: bool, status: int, value: string, error: string}
	 */
	public static function soap( string $url, string $xmlns, string $operation, array $params ): array {
		$parts = '';
		foreach ( $params as $name => $value ) {
			$parts .= '<' . $name . '>' . htmlspecialchars( (string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . '</' . $name . '>';
		}
		$envelope = '<?xml version="1.0" encoding="UTF-8"?>'
			. '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="' . htmlspecialchars( $xmlns, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . '">'
			. '<soapenv:Body><ns1:' . $operation . '>' . $parts . '</ns1:' . $operation . '></soapenv:Body></soapenv:Envelope>';
		$response = wp_remote_post(
			$url,
			self::args(
				array(
					'Content-Type' => 'text/xml; charset=utf-8',
					'SOAPAction'   => '""',
				),
				$envelope
			)
		);
		if ( is_wp_error( $response ) ) {
			return array(
				'ok'     => false,
				'status' => 0,
				'value'  => '',
				'error'  => 'http_error',
			);
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$value  = self::soap_return( (string) wp_remote_retrieve_body( $response ) );
		return array(
			'ok'     => null !== $value,
			'status' => $status,
			'value'  => null === $value ? '' : $value,
			'error'  => null === $value ? 'invalid_response' : '',
		);
	}

	/**
	 * Text of the first `return` element of a SOAP response, or null.
	 *
	 * @param string $xml Response body.
	 * @return string|null
	 */
	public static function soap_return( string $xml ): ?string {
		if ( '' === trim( $xml ) || false !== stripos( $xml, '<!DOCTYPE' ) || ! class_exists( '\DOMDocument' ) ) {
			return null;
		}
		$previous = libxml_use_internal_errors( true );
		$document = new \DOMDocument();
		$loaded   = $document->loadXML( $xml, LIBXML_NONET | LIBXML_NOBLANKS );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		if ( ! $loaded ) {
			return null;
		}
		$nodes = $document->getElementsByTagName( 'return' );
		if ( 0 === $nodes->length || null === $nodes->item( 0 ) ) {
			return null;
		}
		return trim( (string) $nodes->item( 0 )->textContent );
	}
}
