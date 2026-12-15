<?php

namespace Delete_Guard;

defined('ABSPATH') || exit;

final class Admin {
	private const MENU_SLUG = 'delete-guard';
	private const NONCE_SETTINGS = 'delete_guard_settings';
	private const NONCE_PURGE = 'delete_guard_purge';
	private const SCRIPT_HANDLE = 'thalidzhokov-content-deletion-policies-admin';

	public function init(): void {
		add_action('admin_menu', [$this, 'register_menu']);
		add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
		add_action('admin_init', [$this, 'handle_post_actions']);
		add_action('admin_notices', [$this, 'render_block_notice']);
		add_filter('removable_query_args', [$this, 'removable_query_args']);
		add_filter(
			'plugin_action_links_' . plugin_basename(DELETE_GUARD_FILE),
			[$this, 'plugin_action_links']
		);
	}

	public function enqueue_assets(string $hook): void {
		if ($hook !== 'settings_page_' . self::MENU_SLUG) {
			return;
		}

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			plugins_url('assets/admin.js', DELETE_GUARD_FILE),
			[],
			DELETE_GUARD_VERSION,
			true
		);
	}

	/**
	 * @param list<string> $args
	 * @return list<string>
	 */
	public function removable_query_args(array $args): array {
		$args[] = 'delete_guard_blocked';
		$args[] = 'dg_saved';
		return $args;
	}

	public function render_block_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only notice flag from redirect.
		if (!isset($_GET['delete_guard_blocked'])) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = sanitize_key(wp_unslash((string) $_GET['delete_guard_blocked']));
		if ($action === Logger::ACTION_DELETE) {
			$message = __('Permanent deletion was blocked by Thalidzhokov Content Deletion Policies.', 'thalidzhokov-content-deletion-policies');
		} elseif ($action === Logger::ACTION_TRASH) {
			$message = __('Moving to Trash was blocked by Thalidzhokov Content Deletion Policies.', 'thalidzhokov-content-deletion-policies');
		} else {
			return;
		}

		printf(
			'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
			esc_html($message)
		);
	}

	/**
	 * @param array<string, string> $links
	 * @return array<string, string>
	 */
	public function plugin_action_links(array $links): array {
		if (!current_user_can('manage_options')) {
			return $links;
		}

		$url = admin_url('options-general.php?page=' . self::MENU_SLUG);
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url($url),
			esc_html__('Settings', 'thalidzhokov-content-deletion-policies')
		);

		return array_merge(['settings' => $settings], $links);
	}

	public function register_menu(): void {
		add_options_page(
			__('Thalidzhokov Content Deletion Policies', 'thalidzhokov-content-deletion-policies'),
			__('Thalidzhokov Content Deletion Policies', 'thalidzhokov-content-deletion-policies'),
			'manage_options',
			self::MENU_SLUG,
			[$this, 'render_page']
		);
	}

	public function handle_post_actions(): void {
		if (!current_user_can('manage_options')) {
			return;
		}

		if (!isset($_POST['delete_guard_action'])) {
			return;
		}

		$action = sanitize_key((string) wp_unslash($_POST['delete_guard_action']));

		if ($action === 'save_settings') {
			check_admin_referer(self::NONCE_SETTINGS);
			$raw_settings = [];
			if (isset($_POST['settings']) && is_array($_POST['settings'])) {
				// Sanitized field-by-field below.
				$raw_settings = map_deep(wp_unslash($_POST['settings']), 'sanitize_text_field');
			}
			$parsed = [];
			foreach ($raw_settings as $post_type => $row) {
				if (!is_string($post_type) || !is_array($row)) {
					continue;
				}
				$parsed[sanitize_key($post_type)] = [
					'mode' => isset($row['mode']) ? sanitize_key((string) $row['mode']) : Settings::MODE_OFF,
					'allow_empty_trash_days' => !empty($row['allow_empty_trash_days']),
				];
			}
			Settings::save($parsed);
			wp_safe_redirect(add_query_arg([
				'page' => self::MENU_SLUG,
				'tab' => 'settings',
				'dg_saved' => '1',
			], admin_url('options-general.php')));
			exit;
		}

		if ($action === 'purge_logs') {
			check_admin_referer(self::NONCE_PURGE);
			$deleted = Logger::purge_older_than_days(30);
			wp_safe_redirect(add_query_arg([
				'page' => self::MENU_SLUG,
				'tab' => 'log',
				'purged' => (string) $deleted,
			], admin_url('options-general.php')));
			exit;
		}
	}

	public function render_page(): void {
		if (!current_user_can('manage_options')) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only GET UI; capability checked above.
		$tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'settings';
		if (!in_array($tab, ['settings', 'log'], true)) {
			$tab = 'settings';
		}

		$updated = isset($_GET['dg_saved']);
		$purged = isset($_GET['purged']) ? (int) $_GET['purged'] : null;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__('Thalidzhokov Content Deletion Policies', 'thalidzhokov-content-deletion-policies') . '</h1>';

		if ($updated) {
			echo '<div class="notice notice-success is-dismissible"><p>'
				. esc_html__('Settings saved.', 'thalidzhokov-content-deletion-policies')
				. '</p></div>';
		}
		if ($purged !== null) {
			echo '<div class="notice notice-success is-dismissible"><p>';
			echo esc_html(
				sprintf(
					/* translators: %d: number of deleted log rows */
					_n('%d log entry deleted.', '%d log entries deleted.', $purged, 'thalidzhokov-content-deletion-policies'),
					$purged
				)
			);
			echo '</p></div>';
		}

		$base = admin_url('options-general.php?page=' . self::MENU_SLUG);
		echo '<nav class="nav-tab-wrapper" style="margin-bottom:16px">';
		printf(
			'<a href="%s" class="nav-tab %s">%s</a>',
			esc_url(add_query_arg('tab', 'settings', $base)),
			$tab === 'settings' ? 'nav-tab-active' : '',
			esc_html__('Settings', 'thalidzhokov-content-deletion-policies')
		);
		printf(
			'<a href="%s" class="nav-tab %s">%s</a>',
			esc_url(add_query_arg('tab', 'log', $base)),
			$tab === 'log' ? 'nav-tab-active' : '',
			esc_html__('Log', 'thalidzhokov-content-deletion-policies')
		);
		echo '</nav>';

		if ($tab === 'log') {
			$this->render_log_tab();
		} else {
			$this->render_settings_tab();
		}

		echo '</div>';
	}

	private function render_settings_tab(): void {
		$stored = Settings::all();
		$post_types = get_post_types(['show_ui' => true], 'objects');
		foreach (['attachment', 'nav_menu_item'] as $extra) {
			$object = get_post_type_object($extra);
			if ($object && !isset($post_types[$extra])) {
				$post_types[$extra] = $object;
			}
		}

		uasort($post_types, function ($a, $b): int {
			return strcasecmp(
				$this->post_type_label($a->name, $a),
				$this->post_type_label($b->name, $b)
			);
		});

		echo '<p>' . esc_html__(
			'New post types are off by default. Administrators and super admins can delete even when a mode blocks it; those actions are still logged.',
			'thalidzhokov-content-deletion-policies'
		) . '</p>';
		echo '<p>' . esc_html__(
			'Navigation Menus (wp_navigation) are block-theme menus. Classic Appearance → Menus use Navigation Menu items (nav_menu_item); if that row is Off, it follows the Navigation Menus mode.',
			'thalidzhokov-content-deletion-policies'
		) . '</p>';
		echo '<p>' . wp_kses(
			sprintf(
				/* translators: %s: EMPTY_TRASH_DAYS value */
				__('Current <code>EMPTY_TRASH_DAYS</code>: <strong>%s</strong>.', 'thalidzhokov-content-deletion-policies'),
				esc_html((string) EMPTY_TRASH_DAYS)
			),
			[
				'code' => [],
				'strong' => [],
			]
		) . '</p>';

		echo '<form method="post">';
		wp_nonce_field(self::NONCE_SETTINGS);
		echo '<input type="hidden" name="delete_guard_action" value="save_settings" />';

		echo '<table class="widefat striped">';
		echo '<thead><tr>';
		echo '<th>' . esc_html__('Post type', 'thalidzhokov-content-deletion-policies') . '</th>';
		echo '<th>' . esc_html__('Mode', 'thalidzhokov-content-deletion-policies') . '</th>';
		echo '<th>' . esc_html__('Allow EMPTY_TRASH_DAYS cleanup', 'thalidzhokov-content-deletion-policies') . '</th>';
		echo '</tr></thead><tbody>';

		foreach ($post_types as $post_type => $object) {
			$row = $stored[$post_type] ?? Settings::default_row();
			$mode = $row['mode'];
			$allow_empty = !empty($row['allow_empty_trash_days']);
			$empty_disabled = $mode !== Settings::MODE_BLOCK_DELETE;

			echo '<tr>';
			echo '<td><strong>' . esc_html($this->post_type_label($post_type, $object)) . '</strong>';
			echo '<br><code>' . esc_html($post_type) . '</code></td>';

			echo '<td>';
			printf('<select name="settings[%s][mode]" class="delete-guard-mode">', esc_attr($post_type));
			foreach ($this->mode_labels() as $value => $label) {
				printf(
					'<option value="%s"%s>%s</option>',
					esc_attr($value),
					selected($mode, $value, false),
					esc_html($label)
				);
			}
			echo '</select></td>';

			echo '<td>';
			printf(
				'<label><input type="checkbox" name="settings[%s][allow_empty_trash_days]" value="1"%s%s /> %s</label>',
				esc_attr($post_type),
				checked($allow_empty, true, false),
				$empty_disabled ? ' disabled' : '',
				esc_html__('Via cron', 'thalidzhokov-content-deletion-policies')
			);
			echo '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
		submit_button(__('Save settings', 'thalidzhokov-content-deletion-policies'));
		echo '</form>';
	}

	private function render_log_tab(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only GET filters; capability checked in render_page().
		$status = isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : '';
		$action = isset($_GET['log_action']) ? sanitize_key(wp_unslash($_GET['log_action'])) : '';
		$post_type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : '';
		$paged = isset($_GET['paged']) ? max(1, (int) $_GET['paged']) : 1;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$result = Logger::query([
			'status' => in_array($status, [Logger::STATUS_ALLOWED, Logger::STATUS_DENIED], true) ? $status : '',
			'action' => in_array($action, [Logger::ACTION_TRASH, Logger::ACTION_DELETE, Logger::ACTION_RESTORE], true) ? $action : '',
			'post_type' => $post_type,
			'paged' => $paged,
			'per_page' => 50,
		]);

		$base = add_query_arg(
			array_filter([
				'page' => self::MENU_SLUG,
				'tab' => 'log',
				'status' => $status,
				'log_action' => $action,
				'post_type' => $post_type,
			]),
			admin_url('options-general.php')
		);

		echo '<form method="get" style="margin-bottom:12px;display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">';
		echo '<input type="hidden" name="page" value="' . esc_attr(self::MENU_SLUG) . '" />';
		echo '<input type="hidden" name="tab" value="log" />';

		echo '<p><label>' . esc_html__('Status', 'thalidzhokov-content-deletion-policies') . '<br><select name="status">';
		echo '<option value="">' . esc_html__('All', 'thalidzhokov-content-deletion-policies') . '</option>';
		foreach ($this->status_labels() as $value => $label) {
			printf('<option value="%s"%s>%s</option>', esc_attr($value), selected($status, $value, false), esc_html($label));
		}
		echo '</select></label></p>';

		echo '<p><label>' . esc_html__('Action', 'thalidzhokov-content-deletion-policies') . '<br><select name="log_action">';
		echo '<option value="">' . esc_html__('All', 'thalidzhokov-content-deletion-policies') . '</option>';
		foreach ($this->action_labels() as $value => $label) {
			printf('<option value="%s"%s>%s</option>', esc_attr($value), selected($action, $value, false), esc_html($label));
		}
		echo '</select></label></p>';

		echo '<p><label>' . esc_html__('Type', 'thalidzhokov-content-deletion-policies') . '<br><input type="text" name="post_type" value="'
			. esc_attr($post_type) . '" placeholder="page" /></label></p>';
		echo '<p><button class="button">' . esc_html__('Filter', 'thalidzhokov-content-deletion-policies') . '</button></p>';
		echo '</form>';

		echo '<form method="post" id="thalidzhokov-cdp-purge" style="margin-bottom:16px" data-confirm="'
			. esc_attr__('Delete log entries older than 30 days?', 'thalidzhokov-content-deletion-policies')
			. '">';
		wp_nonce_field(self::NONCE_PURGE);
		echo '<input type="hidden" name="delete_guard_action" value="purge_logs" />';
		submit_button(__('Delete logs older than 30 days', 'thalidzhokov-content-deletion-policies'), 'secondary', 'submit', false);
		echo '</form>';

		echo '<table class="widefat striped">';
		echo '<thead><tr>';
		echo '<th>' . esc_html__('Date', 'thalidzhokov-content-deletion-policies') . '</th>';
		echo '<th>' . esc_html__('Status', 'thalidzhokov-content-deletion-policies') . '</th>';
		echo '<th>' . esc_html__('Action', 'thalidzhokov-content-deletion-policies') . '</th>';
		echo '<th>' . esc_html__('User', 'thalidzhokov-content-deletion-policies') . '</th>';
		echo '<th>' . esc_html__('Source', 'thalidzhokov-content-deletion-policies') . '</th>';
		echo '<th>' . esc_html__('Post', 'thalidzhokov-content-deletion-policies') . '</th>';
		echo '</tr></thead><tbody>';

		if (!$result['items']) {
			echo '<tr><td colspan="6">' . esc_html__('No entries.', 'thalidzhokov-content-deletion-policies') . '</td></tr>';
		}

		$post_kses = [
			'a' => ['href' => true],
			'br' => true,
			'code' => true,
		];

		foreach ($result['items'] as $item) {
			$user_label = $this->format_user((int) $item->user_id);
			$post_label = $this->format_post_link(
				(int) $item->post_id,
				(string) $item->post_type,
				(string) $item->post_title
			);

			echo '<tr>';
			echo '<td>' . esc_html((string) $item->created_at) . '</td>';
			echo '<td>' . esc_html($this->status_labels()[$item->status] ?? $item->status) . '</td>';
			echo '<td>' . esc_html($this->action_labels()[$item->action] ?? $item->action) . '</td>';
			echo '<td>' . esc_html($user_label) . '</td>';
			echo '<td><code>' . esc_html((string) $item->source) . '</code></td>';
			echo '<td>' . wp_kses($post_label, $post_kses) . '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';

		$total_pages = (int) ceil($result['total'] / 50);
		if ($total_pages > 1) {
			echo '<div class="tablenav"><div class="tablenav-pages">';
			$pagination = paginate_links([
				'base' => add_query_arg('paged', '%#%', $base),
				'format' => '',
				'current' => $paged,
				'total' => $total_pages,
			]);
			if (is_string($pagination)) {
				echo wp_kses_post($pagination);
			}
			echo '</div></div>';
		}
	}

	private function post_type_label(string $post_type, \WP_Post_Type $object): string {
		$name = $object->labels->name ?? $post_type;
		if (
			$post_type === 'acf-field-group'
			|| $post_type === 'acf-taxonomy'
			|| $post_type === 'acf-post-type'
			|| $post_type === 'acf-ui-options-page'
		) {
			return 'ACF ' . $name;
		}

		return $name;
	}

	/**
	 * @return array<string, string>
	 */
	private function mode_labels(): array {
		return [
			Settings::MODE_OFF => __('Off', 'thalidzhokov-content-deletion-policies'),
			Settings::MODE_LOG => __('Log only', 'thalidzhokov-content-deletion-policies'),
			Settings::MODE_BLOCK_DELETE => __('Block permanent delete', 'thalidzhokov-content-deletion-policies'),
			Settings::MODE_BLOCK_TRASH => __('Block trash', 'thalidzhokov-content-deletion-policies'),
		];
	}

	/**
	 * @return array<string, string>
	 */
	private function status_labels(): array {
		return [
			Logger::STATUS_ALLOWED => __('Allowed', 'thalidzhokov-content-deletion-policies'),
			Logger::STATUS_DENIED => __('Denied', 'thalidzhokov-content-deletion-policies'),
		];
	}

	/**
	 * @return array<string, string>
	 */
	private function action_labels(): array {
		return [
			Logger::ACTION_TRASH => __('Move to trash', 'thalidzhokov-content-deletion-policies'),
			Logger::ACTION_DELETE => __('Permanent delete', 'thalidzhokov-content-deletion-policies'),
			Logger::ACTION_RESTORE => __('Restore', 'thalidzhokov-content-deletion-policies'),
		];
	}

	private function format_user(int $user_id): string {
		if ($user_id <= 0) {
			return __('System', 'thalidzhokov-content-deletion-policies');
		}
		$user = get_userdata($user_id);
		if (!$user) {
			return '#' . $user_id;
		}

		return $user->user_login . ' (#' . $user_id . ')';
	}

	private function format_post_link(int $post_id, string $post_type, string $title): string {
		$label = $title !== '' ? $title : __('(no title)', 'thalidzhokov-content-deletion-policies');
		$meta = sprintf('#%d [%s]', $post_id, $post_type !== '' ? $post_type : '?');

		$existing = $post_id > 0 ? get_post($post_id) : null;
		if ($existing instanceof \WP_Post) {
			$link = get_edit_post_link($post_id, 'raw');
			if ($link) {
				return sprintf(
					'<a href="%s">%s</a><br><code>%s</code>',
					esc_url($link),
					esc_html($label),
					esc_html($meta)
				);
			}
		}

		return esc_html($label) . '<br><code>' . esc_html($meta) . '</code>';
	}
}
