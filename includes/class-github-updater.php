<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KM_MCP_Admin_GitHub_Updater {

	private $file;
	private $plugin_slug;
	private $username;
	private $repository;
	private $version;
	private $github_token;
	private $github_response;

	public function __construct( $file, $username, $repository, $version, $github_token = '' ) {
		$this->file         = $file;
		$this->plugin_slug  = plugin_basename( $file );
		$this->username     = $username;
		$this->repository   = $repository;
		$this->version      = $version;
		$this->github_token = $github_token;

		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'modify_transient' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_popup' ), 10, 3 );
		add_filter( 'upgrader_post_install', array( $this, 'post_install' ), 10, 3 );
	}

	private function get_repository_info() {
		if ( ! empty( $this->github_response ) ) {
			return $this->github_response;
		}

		$url  = "https://api.github.com/repos/{$this->username}/{$this->repository}/releases/latest";
		$args = array(
			'headers' => array(
				'Accept' => 'application/vnd.github.v3+json',
			),
		);

		if ( ! empty( $this->github_token ) ) {
			$args['headers']['Authorization'] = "token {$this->github_token}";
		}

		$response = wp_remote_get( $url, $args );

		if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
			return false;
		}

		$this->github_response = json_decode( wp_remote_retrieve_body( $response ) );
		return $this->github_response;
	}

	public function modify_transient( $transient ) {
		if ( empty( $transient->checked ) ) {
			return $transient;
		}

		$release = $this->get_repository_info();
		if ( ! $release ) {
			return $transient;
		}

		$new_version = ltrim( $release->tag_name, 'v' );
		if ( version_compare( $this->version, $new_version, '<' ) ) {
			$download_url = '';
			if ( ! empty( $release->assets ) && is_array( $release->assets ) ) {
				foreach ( $release->assets as $asset ) {
					if ( str_ends_with( $asset->name, '.zip' ) ) {
						$download_url = $asset->browser_download_url;
						break;
					}
				}
			}
			if ( empty( $download_url ) ) {
				$download_url = $release->zipball_url;
			}

			if ( ! empty( $this->github_token ) ) {
				$download_url = add_query_arg( 'access_token', $this->github_token, $download_url );
			}

			$package              = new stdClass();
			$package->slug        = $this->plugin_slug;
			$package->new_version = $new_version;
			$package->url         = $release->html_url;
			$package->package     = $download_url;

			$transient->response[ $this->plugin_slug ] = $package;
		}

		return $transient;
	}

	public function plugin_popup( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || $args->slug !== $this->plugin_slug ) {
			return $result;
		}

		$release = $this->get_repository_info();
		if ( ! $release ) {
			return $result;
		}

		$plugin_info               = new stdClass();
		$plugin_info->name         = 'KM MCP Admin Panel';
		$plugin_info->slug         = $this->plugin_slug;
		$plugin_info->version      = ltrim( $release->tag_name, 'v' );
		$plugin_info->author       = $this->username;
		$plugin_info->homepage     = $release->html_url;
		$plugin_info->requires     = '6.0';
		$plugin_info->tested       = '6.7';
		$plugin_info->downloaded   = 0;
		$plugin_info->last_updated = $release->published_at;
		$plugin_info->sections     = array(
			'description' => 'Admin Panel plugin for Multi-site WordPress MCP Server daemon.',
			'changelog'   => isset( $release->body ) ? wp_markdown( $release->body ) : '',
		);

		return $plugin_info;
	}

	public function post_install( $true, $hook_extra, $result ) {
		global $wp_filesystem;
		$plugin_folder = WP_PLUGIN_DIR . '/' . dirname( $this->plugin_slug );
		$wp_filesystem->move( $result['destination'], $plugin_folder );
		$result['destination'] = $plugin_folder;
		return $result;
	}
}
