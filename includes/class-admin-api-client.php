<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KM_MCP_Admin_API_Client {

	private function get_backend_url() {
		$url = get_option( 'km_mcp_admin_backend_url', 'http://127.0.0.1:8765' );
		return rtrim( $url, '/' );
	}

	private function get_admin_token() {
		if ( defined( 'KM_MCP_ADMIN_TOKEN' ) && ! empty( KM_MCP_ADMIN_TOKEN ) ) {
			return KM_MCP_ADMIN_TOKEN;
		}
		return get_option( 'km_mcp_admin_token', '' );
	}

	private function request( $method, $path, $body = null ) {
		$url   = $this->get_backend_url() . $path;
		$token = $this->get_admin_token();

		if ( empty( $token ) ) {
			return new WP_Error( 'missing_token', 'Brak skonfigurowanego tokena Admin API (X-Admin-Token).' );
		}

		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => 15,
			'headers' => array(
				'Accept'        => 'application/json',
				'X-Admin-Token' => $token,
			),
		);

		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                     = wp_json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'connection_failed', 'Błąd połączenia z serwerem MCP (127.0.0.1:8765): ' . $response->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code >= 400 ) {
			$detail = isset( $data['detail'] ) ? $data['detail'] : 'Błąd serwera HTTP ' . $code;
			return new WP_Error( 'api_error', $detail, array( 'status' => $code ) );
		}

		return $data;
	}

	public function get_status() {
		return $this->request( 'GET', '/admin/status' );
	}

	public function list_sites() {
		return $this->request( 'GET', '/admin/sites' );
	}

	public function create_site( $data ) {
		return $this->request( 'POST', '/admin/sites', $data );
	}

	public function update_site( $slug, $data ) {
		return $this->request( 'PATCH', '/admin/sites/' . rawurlencode( $slug ), $data );
	}

	public function delete_site( $slug ) {
		return $this->request( 'DELETE', '/admin/sites/' . rawurlencode( $slug ) );
	}

	public function test_site( $slug ) {
		return $this->request( 'POST', '/admin/sites/' . rawurlencode( $slug ) . '/test' );
	}

	public function get_site_health( $slug ) {
		return $this->request( 'GET', '/admin/sites/' . rawurlencode( $slug ) . '/health' );
	}

	public function list_logs( $limit = 50, $site_slug = '' ) {
		$query = '?limit=' . (int) $limit;
		if ( ! empty( $site_slug ) ) {
			$query .= '&site_slug=' . rawurlencode( $site_slug );
		}
		return $this->request( 'GET', '/admin/logs' . $query );
	}
}
