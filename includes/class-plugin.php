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
		$legacy = get_option('delete_guard_db_version', null) !== null
			|| get_option('delete_guard_settings', null) !== null;

		self::migrate_legacy_storage();
		Logger::create_table();
		update_option('tcdp_db_version', TCDP_VERSION, false);

		if ($legacy) {
			Logger::drop_legacy_table();
		}
	}

	private static function migrate_legacy_storage(): void {
		if (get_option('delete_guard_db_version', null) === null && get_option('delete_guard_settings', null) === null) {
			return;
		}

		if (!Logger::migrate_legacy_table()) {
			return;
		}

		self::move_option('delete_guard_settings', 'tcdp_settings');
		self::move_option('delete_guard_db_version', 'tcdp_db_version');
	}

	private static function move_option(string $old, string $new): void {
		$value = get_option($old, null);
		if ($value === null) {
			return;
		}

		if (get_option($new, null) === null) {
			update_option($new, $value, false);
			if (get_option($new, null) !== $value) {
				return;
			}
		}

		delete_option($old);
	}
}
