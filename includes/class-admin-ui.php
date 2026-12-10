<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KM_MCP_Admin_UI {

	private $api;

	public function __construct() {
		$this->api = new KM_MCP_Admin_API_Client();
	}

	public function init() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this, 'handle_form_submissions' ) );
	}

	public function add_menu_page() {
		add_menu_page(
			'Serwer MCP',
			'Serwer MCP',
			'manage_options',
			'km-mcp-admin',
			array( $this, 'render_admin_page' ),
			'dashicons-rest-api',
			80
		);
	}

	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_km-mcp-admin' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'km-mcp-admin-css', KM_MCP_ADMIN_URL . 'assets/css/admin.css', array(), KM_MCP_ADMIN_VERSION );
	}

	public function handle_form_submissions() {
		if ( ! isset( $_POST['km_mcp_action'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		check_admin_referer( 'km_mcp_admin_nonce' );

		$action = sanitize_text_field( $_POST['km_mcp_action'] );

		if ( 'save_settings' === $action ) {
			$backend_url = esc_url_raw( trim( $_POST['backend_url'] ) );
			$admin_token = sanitize_text_field( trim( $_POST['admin_token'] ) );

			update_option( 'km_mcp_admin_backend_url', $backend_url );
			if ( ! empty( $admin_token ) ) {
				update_option( 'km_mcp_admin_token', $admin_token );
			}
			$this->redirect_with_message( 'Ustawienia zostały zapisane.', 'success' );
		}

		if ( 'create_site' === $action ) {
			$payload = array(
				'slug'           => sanitize_key( $_POST['slug'] ),
				'name'           => sanitize_text_field( $_POST['name'] ),
				'url'            => esc_url_raw( trim( $_POST['url'] ) ),
				'username'       => sanitize_text_field( $_POST['username'] ),
				'app_password'   => sanitize_text_field( $_POST['app_password'] ),
				'wc_key'         => sanitize_text_field( $_POST['wc_key'] ),
				'wc_secret'      => sanitize_text_field( $_POST['wc_secret'] ),
				'read_only'      => isset( $_POST['read_only'] ),
				'enabled'        => isset( $_POST['enabled'] ),
				'bridge_enabled' => isset( $_POST['bridge_enabled'] ),
				'notes'          => sanitize_textarea_field( $_POST['notes'] ),
			);

			$res = $this->api->create_site( $payload );
			if ( is_wp_error( $res ) ) {
				$this->redirect_with_message( 'Błąd dodawania strony: ' . $res->get_error_message(), 'error', 'add_site' );
			} else {
				$this->redirect_with_message( 'Strona ' . esc_html( $payload['slug'] ) . ' została pomyślnie dodana.', 'success', 'sites' );
			}
		}

		if ( 'update_site' === $action ) {
			$slug    = sanitize_key( $_POST['slug'] );
			$payload = array(
				'name'           => sanitize_text_field( $_POST['name'] ),
				'url'            => esc_url_raw( trim( $_POST['url'] ) ),
				'username'       => sanitize_text_field( $_POST['username'] ),
				'read_only'      => isset( $_POST['read_only'] ),
				'enabled'        => isset( $_POST['enabled'] ),
				'bridge_enabled' => isset( $_POST['bridge_enabled'] ),
				'notes'          => sanitize_textarea_field( $_POST['notes'] ),
			);

			if ( ! empty( $_POST['app_password'] ) ) {
				$payload['app_password'] = sanitize_text_field( $_POST['app_password'] );
			}
			if ( ! empty( $_POST['wc_key'] ) ) {
				$payload['wc_key'] = sanitize_text_field( $_POST['wc_key'] );
			}
			if ( ! empty( $_POST['wc_secret'] ) ) {
				$payload['wc_secret'] = sanitize_text_field( $_POST['wc_secret'] );
			}

			$res = $this->api->update_site( $slug, $payload );
			if ( is_wp_error( $res ) ) {
				$this->redirect_with_message( 'Błąd aktualizacji strony: ' . $res->get_error_message(), 'error', 'sites' );
			} else {
				$this->redirect_with_message( 'Strona ' . esc_html( $slug ) . ' została zaktualizowana.', 'success', 'sites' );
			}
		}

		if ( 'delete_site' === $action ) {
			$slug = sanitize_key( $_POST['slug'] );
			$res  = $this->api->delete_site( $slug );
			if ( is_wp_error( $res ) ) {
				$this->redirect_with_message( 'Błąd usuwania strony: ' . $res->get_error_message(), 'error', 'sites' );
			} else {
				$this->redirect_with_message( 'Strona ' . esc_html( $slug ) . ' została usunięta.', 'success', 'sites' );
			}
		}

		if ( 'test_site' === $action ) {
			$slug = sanitize_key( $_POST['slug'] );
			$res  = $this->api->test_site( $slug );
			if ( is_wp_error( $res ) ) {
				$this->redirect_with_message( 'Test połączenia dla ' . esc_html( $slug ) . ' nie powiódł się: ' . $res->get_error_message(), 'error', 'sites' );
			} else {
				$bridge_info = ! empty( $res['bridge_available'] ) ? ' (Bridge WP ' . esc_html( $res['wp_version'] ) . ' / PHP ' . esc_html( $res['php_version'] ) . ' OK)' : ' (Brak wtyczki Bridge)';
				$this->redirect_with_message( 'Połączenie ze stroną ' . esc_html( $slug ) . ' prawidłowe! Zalogowano jako: ' . esc_html( $res['user'] ) . $bridge_info, 'success', 'sites' );
			}
		}
	}

	private function redirect_with_message( $message, $type = 'success', $tab = 'dashboard' ) {
		set_transient( 'km_mcp_admin_notice', array( 'message' => $message, 'type' => $type ), 30 );
		wp_safe_redirect( admin_url( 'admin.php?page=km-mcp-admin&tab=' . $tab ) );
		exit;
	}

	private function render_notices() {
		$notice = get_transient( 'km_mcp_admin_notice' );
		if ( $notice ) {
			delete_transient( 'km_mcp_admin_notice' );
			$class = 'notice notice-' . ( 'error' === $notice['type'] ? 'error' : 'success' ) . ' is-dismissible';
			printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $notice['message'] ) );
		}
	}

	public function render_admin_page() {
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'dashboard';
		$tabs        = array(
			'dashboard' => 'Podsumowanie',
			'sites'     => 'Zarządzane Strony',
			'add_site'  => 'Dodaj Stronę',
			'logs'      => 'Logi Zdarzeń',
			'settings'  => 'Ustawienia Backendowe',
		);

		echo '<div class="wrap km-mcp-wrap">';
		echo '<h1><span class="dashicons dashicons-rest-api"></span> KM MCP Server Manager</h1>';
		$this->render_notices();

		echo '<h2 class="nav-tab-wrapper">';
		foreach ( $tabs as $tab_key => $tab_name ) {
			$active = ( $current_tab === $tab_key ) ? 'nav-tab-active' : '';
			echo '<a class="nav-tab ' . esc_attr( $active ) . '" href="?page=km-mcp-admin&tab=' . esc_attr( $tab_key ) . '">' . esc_html( $tab_name ) . '</a>';
		}
		echo '</h2>';

		echo '<div class="km-mcp-content">';
		switch ( $current_tab ) {
			case 'sites':
				$this->render_tab_sites();
				break;
			case 'add_site':
				$this->render_tab_add_site();
				break;
			case 'edit_site':
				$this->render_tab_edit_site();
				break;
			case 'logs':
				$this->render_tab_logs();
				break;
			case 'settings':
				$this->render_tab_settings();
				break;
			case 'dashboard':
			default:
				$this->render_tab_dashboard();
				break;
		}
		echo '</div></div>';
	}

	private function render_tab_dashboard() {
		$status = $this->api->get_status();

		if ( is_wp_error( $status ) ) {
			echo '<div class="notice notice-error inline"><p><strong>Uwaga:</strong> Nie można połączyć się z procesem serwera MCP pod <code>127.0.0.1:8765</code>.<br>Szczegóły: ' . esc_html( $status->get_error_message() ) . '</p></div>';
			return;
		}

		echo '<div class="km-mcp-cards">';
		echo '<div class="km-card"><h3>Status Usługi</h3><p class="km-big-val status-ok">Działa (' . esc_html( $status['version'] ) . ')</p><p>Demon Python 3.12 na <code>127.0.0.1:8765</code></p></div>';
		echo '<div class="km-card"><h3>Zarządzane Strony</h3><p class="km-big-val">' . (int) $status['sites_total'] . '</p><p>Aktywne: ' . (int) $status['sites_enabled'] . ' | Błędy: ' . (int) $status['sites_error'] . '</p></div>';
		echo '<div class="km-card"><h3>Ostatnie Wywołania AI</h3><p class="km-big-val">' . (int) $status['recent_logs_count'] . '</p><p>Wpisy w audycie bezbłędne</p></div>';
		echo '</div>';

		// Recent logs preview
		$logs_res = $this->api->list_logs( 10 );
		if ( ! is_wp_error( $logs_res ) && ! empty( $logs_res['logs'] ) ) {
			echo '<h3>Ostatnie 10 wywołań narządzi MCP przez Agentów AI</h3>';
			$this->render_logs_table( $logs_res['logs'] );
		}
	}

	private function render_tab_sites() {
		$res = $this->api->list_sites();
		if ( is_wp_error( $res ) ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html( $res->get_error_message() ) . '</p></div>';
			return;
		}

		$sites = isset( $res['sites'] ) ? $res['sites'] : array();

		echo '<p><a href="?page=km-mcp-admin&tab=add_site" class="button button-primary">+ Dodaj Nową Stronę</a></p>';

		if ( empty( $sites ) ) {
			echo '<p>Brak skonfigurowanych stron. Kliknij przycisk powyżej, aby dodać pierwszą witrynę.</p>';
			return;
		}

		echo '<table class="wp-list-table widefat fixed striped">';
		echo '<thead><tr>';
		echo '<th>Slug (Alias)</th><th>Nazwa & URL</th><th>Użytkownik</th><th>Uprawnienia</th><th>Status Bridge</th><th>Ostatni Status</th><th>Akcje</th>';
		echo '</tr></thead><tbody>';

		foreach ( $sites as $s ) {
			$status_badge = '<span class="km-badge km-badge-' . esc_attr( $s['last_status'] ) . '">' . esc_html( strtoupper( $s['last_status'] ) ) . '</span>';
			if ( ! empty( $s['last_checked_at'] ) ) {
				$status_badge .= '<br><small>' . esc_html( $s['last_checked_at'] ) . '</small>';
			}

			echo '<tr>';
			echo '<td><strong>' . esc_html( $s['slug'] ) . '</strong></td>';
			echo '<td><strong>' . esc_html( $s['name'] ) . '</strong><br><a href="' . esc_url( $s['url'] ) . '" target="_blank">' . esc_html( $s['url'] ) . '</a></td>';
			echo '<td><code>' . esc_html( $s['username'] ) . '</code><br><small>Pass: ' . esc_html( $s['app_password_masked'] ) . '</small></td>';
			echo '<td>' . ( $s['read_only'] ? '<span class="km-tag tag-ro">Tylko odczyt</span>' : '<span class="km-tag tag-rw">Odczyt i zapis</span>' ) . '<br>' . ( $s['enabled'] ? '<span class="km-tag tag-on">Włączona</span>' : '<span class="km-tag tag-off">Wyłączona</span>' ) . '</td>';
			echo '<td>' . ( $s['bridge_enabled'] ? 'Tak' : 'Nie' ) . '</td>';
			echo '<td>' . $status_badge . '</td>';
			echo '<td>';

			// Form for Test
			echo '<form method="post" style="display:inline-block; margin-right:4px;">';
			wp_nonce_field( 'km_mcp_admin_nonce' );
			echo '<input type="hidden" name="km_mcp_action" value="test_site">';
			echo '<input type="hidden" name="slug" value="' . esc_attr( $s['slug'] ) . '">';
			echo '<button type="submit" class="button button-small">Testuj</button>';
			echo '</form>';

			// Edit Link
			echo '<a href="?page=km-mcp-admin&tab=edit_site&slug=' . esc_attr( $s['slug'] ) . '" class="button button-small">Edytuj</a> ';

			// Form for Delete
			echo '<form method="post" style="display:inline-block;" onsubmit="return confirm(\'Czy na pewno chcesz usunąć tę stronę z MCP?\');">';
			wp_nonce_field( 'km_mcp_admin_nonce' );
			echo '<input type="hidden" name="km_mcp_action" value="delete_site">';
			echo '<input type="hidden" name="slug" value="' . esc_attr( $s['slug'] ) . '">';
			echo '<button type="submit" class="button button-small button-link-delete">Usuń</button>';
			echo '</form>';

			echo '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
	}

	private function render_tab_add_site() {
		echo '<h3>Dodaj nową stronę WordPress do serwera MCP</h3>';
		echo '<p>Hasło aplikacji (Application Password) oraz klucze WooCommerce są szyfrowane po stronie Pythona i nie są zapisywane w bazie WordPressa.</p>';
		$this->render_site_form( 'create_site' );
	}

	private function render_tab_edit_site() {
		$slug = isset( $_GET['slug'] ) ? sanitize_key( $_GET['slug'] ) : '';
		$res  = $this->api->list_sites();
		$site = null;
		if ( ! is_wp_error( $res ) && isset( $res['sites'] ) ) {
			foreach ( $res['sites'] as $s ) {
				if ( $s['slug'] === $slug ) {
					$site = $s;
					break;
				}
			}
		}

		if ( ! $site ) {
			echo '<div class="notice notice-error inline"><p>Nie znaleziono strony ' . esc_html( $slug ) . '.</p></div>';
			return;
		}

		echo '<h3>Edycja strony: ' . esc_html( $site['name'] ) . ' (' . esc_html( $site['slug'] ) . ')</h3>';
		$this->render_site_form( 'update_site', $site );
	}

	private function render_site_form( $action, $site = null ) {
		$is_edit = ( 'update_site' === $action );
		echo '<form method="post" class="km-mcp-form">';
		wp_nonce_field( 'km_mcp_admin_nonce' );
		echo '<input type="hidden" name="km_mcp_action" value="' . esc_attr( $action ) . '">';

		echo '<table class="form-table">';

		if ( ! $is_edit ) {
			echo '<tr><th><label for="slug">Slug (Alias bez spacji)</label></th><td><input type="text" name="slug" id="slug" class="regular-text" required placeholder="np. s1-wp"></td></tr>';
		} else {
			echo '<input type="hidden" name="slug" value="' . esc_attr( $site['slug'] ) . '">';
		}

		echo '<tr><th><label for="name">Nazwa Witryny</label></th><td><input type="text" name="name" id="name" class="regular-text" required value="' . esc_attr( $is_edit ? $site['name'] : '' ) . '"></td></tr>';
		echo '<tr><th><label for="url">Adres URL WordPressa</label></th><td><input type="url" name="url" id="url" class="regular-text" required placeholder="https://mojastrona.pl" value="' . esc_attr( $is_edit ? $site['url'] : '' ) . '"></td></tr>';
		echo '<tr><th><label for="username">Użytkownik Techniczny WP</label></th><td><input type="text" name="username" id="username" class="regular-text" required value="' . esc_attr( $is_edit ? $site['username'] : '' ) . '"></td></tr>';

		echo '<tr><th><label for="app_password">Application Password</label></th><td>';
		echo '<input type="password" name="app_password" id="app_password" class="regular-text" ' . ( $is_edit ? '' : 'required' ) . ' placeholder="' . ( $is_edit ? 'Pozostaw puste, aby nie zmieniać (' . esc_attr( $site['app_password_masked'] ) . ')' : 'abcd efgh ijkl 1234' ) . '">';
		echo '<p class="description">Wygenerowane w WP: Użytkownicy -> Profil -> Hasła aplikacji.</p>';
		echo '</td></tr>';

		echo '<tr><th><label for="wc_key">WooCommerce Key (opcjonalnie)</label></th><td><input type="text" name="wc_key" id="wc_key" class="regular-text" placeholder="ck_xxxxxxxx"></td></tr>';
		echo '<tr><th><label for="wc_secret">WooCommerce Secret (opcjonalnie)</label></th><td><input type="password" name="wc_secret" id="wc_secret" class="regular-text" placeholder="cs_xxxxxxxx"></td></tr>';

		echo '<tr><th>Opcje & Uprawnienia</th><td>';
		echo '<label><input type="checkbox" name="read_only" value="1" ' . ( $is_edit && ! empty( $site['read_only'] ) ? 'checked' : '' ) . '> Tryb tylko do odczytu (blokuje edycję i usuwanie przez AI)</label><br>';
		echo '<label><input type="checkbox" name="enabled" value="1" ' . ( ! $is_edit || ! empty( $site['enabled'] ) ? 'checked' : '' ) . '> Strona aktywna w MCP</label><br>';
		echo '<label><input type="checkbox" name="bridge_enabled" value="1" ' . ( ! $is_edit || ! empty( $site['bridge_enabled'] ) ? 'checked' : '' ) . '> Wtyczka KM MCP Bridge zainstalowana</label>';
		echo '</td></tr>';

		echo '<tr><th><label for="notes">Notatki / Opis</label></th><td><textarea name="notes" id="notes" class="large-text" rows="3">' . esc_textarea( $is_edit && isset( $site['notes'] ) ? $site['notes'] : '' ) . '</textarea></td></tr>';

		echo '</table>';

		submit_button( $is_edit ? 'Zapisz Zmiany' : 'Dodaj Stronę' );
		echo '</form>';
	}

	private function render_tab_logs() {
		$res = $this->api->list_logs( 100 );
		if ( is_wp_error( $res ) ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html( $res->get_error_message() ) . '</p></div>';
			return;
		}

		$logs = isset( $res['logs'] ) ? $res['logs'] : array();
		echo '<h3>Logi wywołań narzędzi MCP (Ostatnie 100)</h3>';
		if ( empty( $logs ) ) {
			echo '<p>Brak historii wywołań narzędzi.</p>';
			return;
		}
		$this->render_logs_table( $logs );
	}

	private function render_logs_table( $logs ) {
		echo '<table class="wp-list-table widefat fixed striped">';
		echo '<thead><tr><th>Data UTC</th><th>Strona</th><th>Narzędzie MCP</th><th>Status</th><th>Czas ms</th><th>Podsumowanie / Opis</th></tr></thead><tbody>';
		foreach ( $logs as $l ) {
			$status_cls = ( 'ok' === $l['status'] ) ? 'km-badge-ok' : 'km-badge-error';
			echo '<tr>';
			echo '<td><small>' . esc_html( $l['created_at'] ) . '</small></td>';
			echo '<td><code>' . esc_html( ! empty( $l['site_slug'] ) ? $l['site_slug'] : 'global' ) . '</code></td>';
			echo '<td><strong>' . esc_html( $l['tool_name'] ) . '</strong></td>';
			echo '<td><span class="km-badge ' . esc_attr( $status_cls ) . '">' . esc_html( strtoupper( $l['status'] ) ) . '</span></td>';
			echo '<td>' . (int) $l['duration_ms'] . ' ms</td>';
			echo '<td><code>' . esc_html( $l['summary'] ) . '</code></td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	private function render_tab_settings() {
		$backend_url = get_option( 'km_mcp_admin_backend_url', 'http://127.0.0.1:8765' );
		$has_token   = defined( 'KM_MCP_ADMIN_TOKEN' ) || ! empty( get_option( 'km_mcp_admin_token' ) );

		echo '<h3>Ustawienia połączenia lokalnego</h3>';
		echo '<form method="post" class="km-mcp-form">';
		wp_nonce_field( 'km_mcp_admin_nonce' );
		echo '<input type="hidden" name="km_mcp_action" value="save_settings">';

		echo '<table class="form-table">';
		echo '<tr><th><label for="backend_url">Adres serwera MCP (Loopback)</label></th><td><input type="url" name="backend_url" id="backend_url" class="regular-text" required value="' . esc_attr( $backend_url ) . '"><p class="description">Standardowo: <code>http://127.0.0.1:8765</code></p></td></tr>';
		echo '<tr><th><label for="admin_token">X-Admin-Token</label></th><td><input type="password" name="admin_token" id="admin_token" class="regular-text" placeholder="' . ( $has_token ? 'Token skonfigurowany (wpisz nowy, aby zmienić)' : 'Token z pliku .env' ) . '"><p class="description">Wartość klucza <code>WP_MCP_ADMIN_TOKEN</code> z pliku <code>.env</code> serwera Pythona.</p></td></tr>';
		echo '</table>';

		submit_button( 'Zapisz Ustawienia' );
		echo '</form>';
	}
}
