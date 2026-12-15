<?php

namespace Delete_Guard;

defined('ABSPATH') || exit;

final class Plugin {
	private static ?self $instance = null;

	private Guard $guard;
	private Admin $admin;

	public static function instance(): self {
		if (self::$instance === null) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	public function guard(): Guard {
		return $this->guard;
	}

	private function __construct() {
		$this->guard = new Guard();
		$this->admin = new Admin();
	}

	public static function activate(bool $network_wide = false): void {
		if (is_multisite() && $network_wide) {
			$site_ids = get_sites(['fields' => 'ids', 'number' => 0]);
			foreach ($site_ids as $site_id) {
				switch_to_blog((int) $site_id);
				self::prepare_storage();
				restore_current_blog();
			}
			return;
		}

		self::prepare_storage();
	}

	public function init(): void {
		// Before dbDelta: a normal load must rename the legacy table, or the first
		// request creates an empty tcdp_log and leaves delete_guard_log behind.
		self::migrate_legacy_storage();

		if ((string) get_option('tcdp_db_version', '') !== TCDP_VERSION) {
			Logger::create_table();
			update_option('tcdp_db_version', TCDP_VERSION, false);
		}

		$this->guard->init();

		if (is_admin()) {
			$this->admin->init();
		}

		if (is_multisite()) {
			add_action('wp_initialize_site', [$this, 'on_initialize_site'], 20, 1);
		}
	}

	/**
	 * @param \WP_Site $site
	 */
	public function on_initialize_site($site): void {
		if (!($site instanceof \WP_Site)) {
			return;
		}

		switch_to_blog((int) $site->blog_id);
		self::prepare_storage();
		restore_current_blog();
	}

	private static function prepare_storage(): void {
		self::migrate_legacy_storage();
		Logger::create_table();
		update_option('tcdp_db_version', TCDP_VERSION, false);
	}

	private static function migrate_legacy_storage(): void {
		$old_version = get_option('delete_guard_db_version', null);
		$old_settings = get_option('delete_guard_settings', null);
		if ($old_version === null && $old_settings === null && get_option('tcdp_db_version', null) !== null) {
			return;
		}

		if (!Logger::migrate_legacy_table()) {
			return;
		}

		self::move_option('delete_guard_settings', 'tcdp_settings');
		self::move_option('delete_guard_db_version', 'tcdp_db_version');
	}

	private static function move_option(string $old, string $new): void {
		if (get_option($new, null) !== null) {
			return;
		}

		$value = get_option($old, null);
		if ($value === null) {
			return;
		}

		update_option($new, $value, false);
		if (get_option($new, null) === $value) {
			delete_option($old);
		}
	}
}
