<?php
/**
 * Plugin Name:       Kailo PKS – Perjanjian Kerja Sama Klien
 * Plugin URI:        https://github.com/txdvil/kailo-pks
 * Description:       Draft & preview PKS Kailo Warehouse, portal klien untuk mengisi/memperbarui data dan tanda tangan elektronik, PDF final dengan alur e-Meterai, serta pemantauan masa berlaku kontrak.
 * Version:           1.1.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Kailo Warehouse Jayapura
 * License:           GPL-2.0-or-later
 * Text Domain:       kailo-pks
 * Update URI:        https://github.com/txdvil/kailo-pks
 */

defined( 'ABSPATH' ) || exit;

define( 'KAILO_PKS_VERSION', '1.1.1' );
define( 'KAILO_PKS_FILE', __FILE__ );
define( 'KAILO_PKS_DIR', plugin_dir_path( __FILE__ ) );
define( 'KAILO_PKS_URL', plugin_dir_url( __FILE__ ) );
define( 'KAILO_PKS_GITHUB_REPO', 'txdvil/kailo-pks' );

require_once KAILO_PKS_DIR . 'includes/class-helpers.php';
require_once KAILO_PKS_DIR . 'includes/class-settings.php';
require_once KAILO_PKS_DIR . 'includes/class-template.php';
require_once KAILO_PKS_DIR . 'includes/class-contract.php';
require_once KAILO_PKS_DIR . 'includes/class-admin.php';
require_once KAILO_PKS_DIR . 'includes/class-portal.php';
require_once KAILO_PKS_DIR . 'includes/class-pdf.php';
require_once KAILO_PKS_DIR . 'includes/class-reminder.php';
require_once KAILO_PKS_DIR . 'includes/class-updater.php';

add_action( 'plugins_loaded', function () {
	Kailo_PKS_Settings::init();
	Kailo_PKS_Contract::init();
	Kailo_PKS_Admin::init();
	Kailo_PKS_Portal::init();
	Kailo_PKS_PDF::init();
	Kailo_PKS_Reminder::init();
	Kailo_PKS_Updater::init();
} );

register_activation_hook( __FILE__, function () {
	Kailo_PKS_Contract::register_post_type();
	Kailo_PKS_Settings::maybe_set_defaults();
	Kailo_PKS_Portal::maybe_create_page();
	Kailo_PKS_Helpers::protect_storage_dir();
	if ( ! wp_next_scheduled( 'kailo_pks_daily' ) ) {
		wp_schedule_event( strtotime( 'tomorrow 08:00' ), 'daily', 'kailo_pks_daily' );
	}
	flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'kailo_pks_daily' );
	flush_rewrite_rules();
} );
