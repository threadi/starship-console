<?php
/**
 * Base class for the tests of this theme.
 *
 * @package starship-console
 */

namespace StarshipConsole\Tests;

use WP_Error;
use WP_HTTP_Requests_Response;
use WP_UnitTestCase;

/**
 * Base class for the tests of this theme.
 */
abstract class starshipConsoleTests extends WP_UnitTestCase {

	/**
	 * The responses for HTTP requests, by URL (see add_http_response()).
	 *
	 * @var array<string,array{code: int, headers: array<string,string>, body: string}>
	 */
	private static array $http_responses = array();

	/**
	 * The HTTP requests during the actual test.
	 *
	 * @var array<int,array<string,mixed>>
	 */
	private static array $http_requests = array();

	/**
	 * Prepare each test: no HTTP request leaves the tests.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		self::$http_responses = array();
		self::$http_requests  = array();
		add_filter( 'pre_http_request', array( self::class, 'filter_http_requests' ), 10, 3 );
	}

	/**
	 * Answer HTTP requests with the responses set by the test, instead of sending them.
	 *
	 * @param false|array<string,mixed>|WP_Error $response    The return value.
	 * @param array<string,mixed>                $parsed_args The used parameters.
	 * @param string                             $url         The requested URL.
	 *
	 * @return false|array<string,mixed>|WP_Error
	 */
	public static function filter_http_requests( false|array|WP_Error $response, array $parsed_args, string $url ): false|array|WP_Error {
		// let requests through, which a test has already answered.
		if ( false !== $response ) {
			return $response;
		}

		// log the request.
		self::$http_requests[] = array(
			'url'  => $url,
			'args' => $parsed_args,
		);

		// fail if no response is set for this URL, as the tests must not connect to external URLs.
		if ( ! isset( self::$http_responses[ $url ] ) ) {
			self::fail( 'Trying an external URL connection, which should not happen during PHP Unit Tests. Used URL: ' . $url );
		}

		// return the configured response.
		$configured = self::$http_responses[ $url ];
		$requests_response              = new \WpOrg\Requests\Response();
		$requests_response->status_code = $configured['code'];
		$requests_response->url         = $url;
		$requests_response->body        = $configured['body'];
		$requests_response->headers     = new \WpOrg\Requests\Response\Headers( $configured['headers'] );
		$requests_response->success     = $configured['code'] < 400;

		$http_response             = new WP_HTTP_Requests_Response( $requests_response, '' );
		$result                    = $http_response->to_array();
		$result['http_response'] = $http_response;
		return $result;
	}

	/**
	 * Set the response for HTTP requests to a URL.
	 *
	 * @param string               $url         The URL.
	 * @param int                  $status_code The HTTP status code.
	 * @param array<string,string> $headers     The response headers.
	 * @param string               $body        The response body.
	 *
	 * @return void
	 */
	protected function add_http_response( string $url, int $status_code, array $headers = array(), string $body = '' ): void {
		self::$http_responses[ $url ] = array(
			'code'    => $status_code,
			'headers' => $headers,
			'body'    => $body,
		);
	}

	/**
	 * Return the HTTP requests during the actual test.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	protected function get_http_requests(): array {
		return self::$http_requests;
	}

	/**
	 * Remove the style and the options of the theme set by a test, so the next test starts without them.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		wp_dequeue_style( 'starship-console' );
		wp_deregister_style( 'starship-console' );
		$_GET  = array();
		$_POST = array();

		parent::tear_down();
	}

	/**
	 * Create a user with the given role and log in as this user.
	 *
	 * @param string $role The role of the user.
	 *
	 * @return int The ID of the user.
	 */
	protected function log_in( string $role = 'administrator' ): int {
		$user_id = self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $user_id );

		return $user_id;
	}

	/**
	 * Return the script modules, which are enqueued, with their HTML.
	 *
	 * @return string
	 */
	protected function get_enqueued_script_modules_html(): string {
		ob_start();
		wp_script_modules()->print_enqueued_script_modules();
		return (string) ob_get_clean();
	}
}
