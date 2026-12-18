<?php
defined( 'ABSPATH' ) || exit;

/**
 * Updates from GitHub releases (txdvil/kailo-pks).
 * Attach a release asset named kailo-pks.zip (folder "kailo-pks" inside); otherwise the source zipball is used.
 */
class Kailo_PKS_Updater {

	const CACHE = 'kailo_pks_gh_release';

	public static function init() {
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'info' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_folder' ), 10, 4 );
		add_filter( 'http_request_args', array( __CLASS__, 'auth' ), 10, 2 );
		add_action( 'admin_post_kailo_pks_check_update', array( __CLASS__, 'check_now' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( KAILO_PKS_FILE ), function ( $links ) {
			$links[] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=kailo_pks_check_update' ), 'kailo_pks_check_update' ) ) . '">Check for updates</a>';
			$links[] = '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . Kailo_PKS_Helpers::CPT . '&page=kailo-pks-settings' ) ) . '">Settings</a>';
			return $links;
		} );
	}

	private static function token() {
		return trim( (string) Kailo_PKS_Settings::get( 'github_token' ) );
	}

	public static function release( $force = false ) {
		$r = $force ? false : get_site_transient( self::CACHE );
		if ( false !== $r ) {
			return $r;
		}
		$args = array( 'timeout' => 10, 'headers' => array( 'Accept' => 'application/vnd.github+json' ) );
		$res  = wp_remote_get( 'https://api.github.com/repos/' . KAILO_PKS_GITHUB_REPO . '/releases/latest', $args );
		$r    = array();
		if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) {
			$j = json_decode( wp_remote_retrieve_body( $res ), true );
			if ( ! empty( $j['tag_name'] ) ) {
				$pkg = $j['zipball_url'];
				foreach ( (array) ( $j['assets'] ?? array() ) as $a ) {
					if ( 'kailo-pks.zip' === $a['name'] ) {
						$pkg = self::token() ? $a['url'] : $a['browser_download_url'];
					}
				}
				$r = array(
					'version' => ltrim( $j['tag_name'], 'vV' ),
					'package' => $pkg,
					'notes'   => (string) ( $j['body'] ?? '' ),
					'url'     => $j['html_url'],
					'date'    => $j['published_at'] ?? '',
				);
			}
		}
		set_site_transient( self::CACHE, $r, 6 * HOUR_IN_SECONDS );
		return $r;
	}

	public static function check( $t ) {
		if ( ! is_object( $t ) ) {
			return $t;
		}
		$r    = self::release();
		$base = plugin_basename( KAILO_PKS_FILE );
		if ( $r && version_compare( $r['version'], KAILO_PKS_VERSION, '>' ) ) {
			$t->response[ $base ] = (object) array(
				'slug'        => 'kailo-pks',
				'plugin'      => $base,
				'new_version' => $r['version'],
				'package'     => $r['package'],
				'url'         => $r['url'],
			);
		} else {
			$t->no_update[ $base ] = (object) array(
				'slug'        => 'kailo-pks',
				'plugin'      => $base,
				'new_version' => KAILO_PKS_VERSION,
				'url'         => 'https://github.com/' . KAILO_PKS_GITHUB_REPO,
			);
		}
		return $t;
	}

	public static function info( $res, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'kailo-pks' !== $args->slug ) {
			return $res;
		}
		$r = self::release();
		return (object) array(
			'name'          => 'Kailo PKS',
			'slug'          => 'kailo-pks',
			'version'       => $r['version'] ?? KAILO_PKS_VERSION,
			'author'        => 'Kailo Warehouse Jayapura',
			'homepage'      => 'https://github.com/' . KAILO_PKS_GITHUB_REPO,
			'download_link' => $r['package'] ?? '',
			'last_updated'  => $r['date'] ?? '',
			'sections'      => array( 'changelog' => wpautop( esc_html( $r['notes'] ?? '' ) ) ),
		);
	}

	/** GitHub zipballs unpack to owner-repo-hash/; rename to kailo-pks/. */
	public static function fix_folder( $source, $remote_source, $upgrader, $extra = array() ) {
		if ( empty( $extra['plugin'] ) || plugin_basename( KAILO_PKS_FILE ) !== $extra['plugin'] ) {
			return $source;
		}
		$target = trailingslashit( $remote_source ) . 'kailo-pks/';
		if ( trailingslashit( $source ) === $target ) {
			return $source;
		}
		global $wp_filesystem;
		if ( $wp_filesystem && $wp_filesystem->move( $source, $target, true ) ) {
			return $target;
		}
		return $source;
	}

	public static function auth( $args, $url ) {
		$tok = self::token();
		if ( $tok && ( 0 === strpos( $url, 'https://api.github.com/repos/' . KAILO_PKS_GITHUB_REPO ) ) ) {
			$args['headers']['Authorization'] = 'Bearer ' . $tok;
			if ( false !== strpos( $url, '/releases/assets/' ) ) {
				$args['headers']['Accept'] = 'application/octet-stream';
			}
		}
		return $args;
	}

	public static function check_now() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( 'Not allowed' );
		}
		check_admin_referer( 'kailo_pks_check_update' );
		delete_site_transient( self::CACHE );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		wp_safe_redirect( admin_url( 'plugins.php' ) );
		exit;
	}
}
