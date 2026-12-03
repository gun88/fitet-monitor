<?php

require_once FITET_MONITOR_DIR . 'public/utils/class-fitet-monitor-utils.php';

class Fitet_Monitor_Router {

	private $plugin_name;
	private $version;
	private $page;
	/**
	 * @var Fitet_Monitor_Manager
	 */
	private $manager;


	public function __construct($plugin_name, $version, $manager) {
		$this->plugin_name = $plugin_name;
		$this->version = $version;
		$this->manager = $manager;

		add_filter('query_vars', function ($vars) {
			$vars[] = "team";
			$vars[] = "player";
			$vars[] = "championship";
			$vars[] = "clubName";
			return $vars;
		});

	}

	public function on_load() {

		$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : null;

		if ($action === 'exportOfflineList' && $_SERVER['REQUEST_METHOD'] === 'POST') {
			check_admin_referer('fitet_monitor_offline');
			if (!current_user_can('manage_options')) {
				wp_die('Permessi insufficienti.');
			}
			global $wpdb;
			$clubs = $wpdb->get_col("SELECT code FROM {$wpdb->prefix}fitet_monitor_clubs");
			$players = $wpdb->get_col("SELECT DISTINCT id FROM {$wpdb->prefix}fitet_monitor_players WHERE id > 0");
			header('Content-Type: text/plain; charset=UTF-8');
			header('Content-Disposition: attachment; filename="fitet-offline-list.txt"');
			foreach ($clubs as $code) {
				echo 'CLUB ' . (int) $code . "\n";
			}
			foreach ($players as $id) {
				echo 'PLAYER ' . (int) $id . "\n";
			}
			exit();
		}

		if ($action === 'importOffline' && $_SERVER['REQUEST_METHOD'] === 'POST') {
			check_admin_referer('fitet_monitor_offline');
			if (!current_user_can('manage_options')) {
				wp_die('Permessi insufficienti.');
			}
			$code = absint($_POST['offlineClub'] ?? 0);
			$mode = sanitize_key(wp_unslash($_POST['offlineMode'] ?? 'all'));
			global $wpdb;
			$stored = $wpdb->get_var($wpdb->prepare("SELECT code FROM {$wpdb->prefix}fitet_monitor_clubs WHERE code = %d", $code));
			if (!$stored || !in_array($mode, ['club', 'players', 'championships', 'all'], true)) {
				wp_die('Società o modalità non valida.');
			}
			$file = $_FILES['offlineArchive'] ?? null;
			if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size'] > 30000000) {
				wp_die('Caricamento ZIP non riuscito o pacchetto troppo grande (massimo 30 MB).');
			}
			require_once ABSPATH . 'wp-admin/includes/file.php';
			if (!WP_Filesystem()) {
				wp_die('Filesystem WordPress non disponibile.');
			}
			$directory = trailingslashit(get_temp_dir()) . 'fitet-offline-' . wp_generate_password(16, false);
			wp_mkdir_p($directory);
			$unpacked = unzip_file($file['tmp_name'], $directory);
			if (is_wp_error($unpacked) || !is_file($directory . '/fitet-offline-v1')) {
				wp_die('Pacchetto FITeT non valido.');
			}
			Fitet_Portal_Rest_Http_Service::use_offline_archive($directory);
			$this->manager->update($code, $mode);
			Fitet_Portal_Rest_Http_Service::use_offline_archive(null);
			foreach (glob($directory . '/*') as $entry) {
				if (is_file($entry)) unlink($entry);
			}
			rmdir($directory);
			$status = $this->manager->get_status($code);
			set_transient('fitet_monitor_offline_result_' . get_current_user_id(), $status, 60);
			wp_safe_redirect(add_query_arg(['message' => 'offline_result'], menu_page_url('fitet-monitor', false)));
			exit();
		}

		if ($action === 'saveMatchDisplay' && $_SERVER['REQUEST_METHOD'] === 'POST') {
			check_admin_referer('fitet_monitor_match_display');
			if (!current_user_can('edit_pages')) {
				wp_die(__('You are not allowed to edit these settings.', 'fitet-monitor'));
			}
			update_option('fitet_monitor_match_display', isset($_POST['matchIframe']) ? 'iframe' : 'native');
			wp_safe_redirect(add_query_arg(['message' => 'match_display_saved'], menu_page_url('fitet-monitor', false)));
			exit();
		}

		if ($action === 'saveProxy' && $_SERVER['REQUEST_METHOD'] === 'POST') {
			check_admin_referer('fitet_monitor_save_proxy');
			if (!current_user_can('edit_pages')) {
				wp_die(__('You are not allowed to edit these settings.', 'fitet-monitor'));
			}
			$url = trim(sanitize_text_field(wp_unslash($_POST['proxyUrl'] ?? '')));
			$parts = wp_parse_url($url);
			$valid = $url === '' || (is_array($parts)
				&& in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
				&& !empty($parts['host'])
				&& empty($parts['user']) && empty($parts['pass'])
				&& empty($parts['query']) && empty($parts['fragment'])
				&& (!isset($parts['path']) || $parts['path'] === '/'));
			if ($valid) {
				update_option('fitet_monitor_proxy_url', rtrim($url, '/'));
			}
			wp_safe_redirect(add_query_arg(['message' => $valid ? 'proxy_saved' : 'invalid_proxy'], menu_page_url('fitet-monitor', false)));
			exit();
		}

		if ($action === 'testProxy' && $_SERVER['REQUEST_METHOD'] === 'POST') {
			check_admin_referer('fitet_monitor_save_proxy');
			if (!current_user_can('edit_pages')) {
				wp_die(__('You are not allowed to edit these settings.', 'fitet-monitor'));
			}
			$proxy = rtrim((string) get_option('fitet_monitor_proxy_url', ''), '/');
			$results = [];
			if ($proxy === '') {
				$results[] = 'Prima salva un URL proxy.';
			} else {
				foreach (['Portale' => '/', 'Archivio' => '/archivio/'] as $label => $path) {
					$response = wp_remote_get($proxy . $path, ['timeout' => 5, 'redirection' => 0]);
					$code = is_wp_error($response) ? 0 : wp_remote_retrieve_response_code($response);
					$results[] = $label . ': ' . ($code === 200 ? 'OK - HTTP 200' : 'KO - ' . (is_wp_error($response)
						? $response->get_error_message()
						: 'HTTP ' . $code));
				}
			}
			set_transient('fitet_monitor_proxy_test_' . get_current_user_id(), $results, 60);
			wp_safe_redirect(add_query_arg(['message' => 'proxy_test'], menu_page_url('fitet-monitor', false)));
			exit();
		}


		if ($action == 'add') {

			if (!$this->manager->club_exist($_POST['clubCode'])) {
				wp_safe_redirect(add_query_arg(['mode' => 'club', 'message' => 'invalid_club'], menu_page_url('fitet-monitor', false)));
				exit();
			}

			if ($this->manager->club_already_stored($_POST['clubCode'])) {
				wp_safe_redirect(add_query_arg(['mode' => 'club', 'message' => 'already_exist'], menu_page_url('fitet-monitor', false)));
				exit();
			}

			$this->manager->add_club([
				'clubCode' => $_POST['clubCode'],
				'clubName' => $_POST['clubName'],
				'clubProvince' => $_POST['clubProvince'],
				'clubLogo' => $_POST['clubLogo'],
				'clubCron' => $_POST['clubCron']
			]);

			wp_safe_redirect(add_query_arg(['message' => 'added'], menu_page_url('fitet-monitor', false)));
			exit();
		}

		if ($action == 'edit') {

			$this->manager->edit_club([
				'clubCode' => $_POST['clubCode'],
				'clubName' => $_POST['clubName'],
				'clubProvince' => $_POST['clubProvince'],
				'clubLogo' => $_POST['clubLogo'],
				'clubCron' => $_POST['clubCron']
			]);
			wp_safe_redirect(add_query_arg(['message' => 'edited'], menu_page_url('fitet-monitor', false)));
			exit();
		}

		if ($action == 'delete') {
			$this->manager->delete_clubs($_REQUEST['clubCode']);
			wp_safe_redirect(add_query_arg(['message' => 'deleted'], menu_page_url('fitet-monitor', false)));
			exit();
		}

		if ($action == 'resetStatus') {
			$this->manager->resetStatus($_REQUEST['clubCode']);
			wp_safe_redirect(add_query_arg(['message' => 'reset'], menu_page_url('fitet-monitor', false)));
			exit();
		}


		$mode = isset($_GET['mode']) ? $_GET['mode'] : null;
		$club_code = isset($_GET['clubCode']) ? $_GET['clubCode'] : null;

		switch ($mode) {
			case 'club':
				if ($club_code) {
					$template = [
						'clubCode' => '',
						'clubProvince' => '',
						'clubName' => '',
						'clubLogo' => '',
						'lastUpdate' => '',
						'clubCron' => '',
					];
					$club = $this->manager->get_club($club_code, $template);
					$club['status'] = $this->manager->get_status($club_code)['status'];
				} else {
					$club = null;
				}
				require_once FITET_MONITOR_DIR . 'admin/pages/club/class-fitet-monitor-club-page.php';
				$this->page = new Fitet_Monitor_Club_Page($this->version, $this->plugin_name, $club);
				break;
			case 'detail':
				if ($club_code) {
					$club = $this->manager->get_club($club_code);
					$club['status'] = $this->manager->get_status($club_code)['status'];
				} else {
					$club = null;
				}
				require_once FITET_MONITOR_DIR . 'admin/pages/detail/class-fitet-monitor-detail-page.php';
				$this->page = new Fitet_Monitor_Detail_Page($this->version, $this->plugin_name, $club);
				break;
			case 'summary':
			default:
				$template = [
					'clubCode' => '',
					'clubProvince' => '',
					'clubName' => '',
					'clubLogo' => '',
					'lastUpdate' => '',
				];
				$clubs = $this->manager->get_clubs($template);
				foreach ($clubs as &$club) {
					$club['status'] = $this->manager->get_status($club['clubCode'])['status'];
				}

				require_once FITET_MONITOR_DIR . 'admin/pages/summary/class-fitet-monitor-summary-page.php';
				$this->page = new Fitet_Monitor_Summary_Page($this->plugin_name, $this->version, $clubs);
				break;
		}

		add_action('admin_enqueue_scripts', [$this->page, 'initialize']);

	}

	public function render_page() {
		$this->page->render_page();
		memory_dump();
	}
}

