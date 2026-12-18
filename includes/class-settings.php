<?php
defined( 'ABSPATH' ) || exit;

class Kailo_PKS_Settings {

	const OPT = 'kailo_pks_settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_post_kailo_pks_save_settings', array( __CLASS__, 'save' ) );
	}

	public static function defaults() {
		return array(
			'kailo_name'          => 'Kailo Warehouse',
			'kailo_legal_name'    => 'Kailo Warehouse Jayapura',
			'kailo_address'       => 'Jayapura, Papua',
			'kailo_rep_name'      => '',
			'kailo_rep_title'     => 'Pemilik',
			'kailo_phone'         => '',
			'kailo_email'         => get_option( 'admin_email' ),
			'kailo_npwp'          => '',
			'city'                => 'Jayapura',
			'number_pattern'      => '{seq}/PKS-KAILO/{month_roman}/{year}',
			'next_seq'            => 1,
			'seq_pad'             => 3,
			'warn_days'           => 30,
			'reminder_days'       => '60,30,14,7,1',
			'notify_emails'       => get_option( 'admin_email' ),
			'remind_client'       => 1,
			'require_otp'         => 1,
			'link_expiry_days'    => 30,
			'meterai_party'       => 'client',
			'meterai_url'         => 'https://e-meterai.co.id/',
			'kailo_signature'     => '',
			'portal_page_id'      => 0,
			'github_token'        => '',
			'template'            => Kailo_PKS_Template::default_template(),
		);
	}

	public static function all() {
		$opt = get_option( self::OPT, array() );
		return wp_parse_args( is_array( $opt ) ? $opt : array(), self::defaults() );
	}

	public static function get( $key, $default = null ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	public static function update( $key, $value ) {
		$opt         = get_option( self::OPT, array() );
		$opt         = is_array( $opt ) ? $opt : array();
		$opt[ $key ] = $value;
		update_option( self::OPT, $opt, false );
	}

	public static function maybe_set_defaults() {
		if ( false === get_option( self::OPT, false ) ) {
			add_option( self::OPT, self::defaults(), '', false );
		}
	}

	/** Generate next PKS number and bump the counter. */
	public static function next_number( $date = '' ) {
		$s    = self::all();
		$seq  = max( 1, (int) $s['next_seq'] );
		$ts   = $date ? strtotime( $date ) : current_time( 'timestamp' );
		$num  = strtr( $s['number_pattern'], array(
			'{seq}'         => str_pad( (string) $seq, max( 1, (int) $s['seq_pad'] ), '0', STR_PAD_LEFT ),
			'{month_roman}' => Kailo_PKS_Helpers::roman_month( (int) gmdate( 'n', $ts ) ),
			'{month}'       => gmdate( 'm', $ts ),
			'{year}'        => gmdate( 'Y', $ts ),
		) );
		self::update( 'next_seq', $seq + 1 );
		return $num;
	}

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . Kailo_PKS_Helpers::CPT,
			'PKS Settings',
			'Settings',
			'manage_options',
			'kailo-pks-settings',
			array( __CLASS__, 'render' )
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s   = self::all();
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'company'; // phpcs:ignore
		$base = admin_url( 'edit.php?post_type=' . Kailo_PKS_Helpers::CPT . '&page=kailo-pks-settings' );
		$tabs = array(
			'company'  => 'Company & Signature',
			'template' => 'PKS Template',
			'workflow' => 'Signing, e-Meterai & Reminders',
			'updates'  => 'Updates',
		);
		?>
		<div class="wrap kpks-settings">
			<h1>Kailo PKS – Settings</h1>
			<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore ?>
				<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>
			<?php endif; ?>
			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $k => $label ) : ?>
					<a class="nav-tab <?php echo $tab === $k ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', $k, $base ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="kailo_pks_save_settings">
				<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
				<?php wp_nonce_field( 'kailo_pks_settings' ); ?>

				<?php if ( 'company' === $tab ) : ?>
					<h2>Kailo (Pihak Pertama)</h2>
					<table class="form-table">
						<?php
						self::row_text( 'kailo_name', 'Short name', $s );
						self::row_text( 'kailo_legal_name', 'Legal name (as written in PKS)', $s );
						self::row_textarea( 'kailo_address', 'Address', $s );
						self::row_text( 'kailo_rep_name', 'Signatory name', $s );
						self::row_text( 'kailo_rep_title', 'Signatory title', $s );
						self::row_text( 'kailo_phone', 'Phone / WhatsApp', $s );
						self::row_text( 'kailo_email', 'Email', $s );
						self::row_text( 'kailo_npwp', 'NPWP', $s );
						self::row_text( 'city', 'City of signing', $s );
						?>
					</table>
					<h2>Kailo signature</h2>
					<p class="description">Saved signature used when you click “Sign as Kailo” on a contract. You can also draw a new one per contract.</p>
					<div class="kpks-sigpad-wrap" data-target="kailo_signature">
						<?php if ( $s['kailo_signature'] ) : ?>
							<p><img class="kpks-sig-preview" src="<?php echo esc_attr( $s['kailo_signature'] ); ?>" alt="Saved signature"></p>
						<?php endif; ?>
						<canvas class="kpks-sigpad" width="500" height="180"></canvas>
						<p>
							<button type="button" class="button kpks-sig-clear">Clear pad</button>
							<label><input type="checkbox" name="remove_kailo_signature" value="1"> Remove saved signature</label>
						</p>
						<input type="hidden" name="kailo_signature" value="">
					</div>

				<?php elseif ( 'template' === $tab ) : ?>
					<p>Write or paste the PKS text (e.g. from the Signora PKS). Use the placeholders below; they are replaced with each contract’s data. The signature block (with the e-Meterai box) is inserted at <code>{{blok_tanda_tangan}}</code>, or at the end if that placeholder is missing.</p>
					<details class="kpks-placeholders"><summary><strong>Available placeholders</strong></summary>
						<table class="widefat striped"><tbody>
						<?php foreach ( Kailo_PKS_Template::placeholder_help() as $ph => $desc ) : ?>
							<tr><td><code>{{<?php echo esc_html( $ph ); ?>}}</code></td><td><?php echo esc_html( $desc ); ?></td></tr>
						<?php endforeach; ?>
						</tbody></table>
					</details>
					<?php
					wp_editor( $s['template'], 'kpks_template', array(
						'textarea_name' => 'template',
						'textarea_rows' => 30,
						'media_buttons' => false,
					) );
					?>
					<p><label><input type="checkbox" name="reset_template" value="1"> Reset to the built-in default template</label></p>

				<?php elseif ( 'workflow' === $tab ) : ?>
					<h2>Numbering</h2>
					<table class="form-table">
						<?php
						self::row_text( 'number_pattern', 'PKS number pattern', $s, 'Tokens: {seq} {month_roman} {month} {year}' );
						self::row_number( 'next_seq', 'Next sequence', $s );
						self::row_number( 'seq_pad', 'Sequence digits', $s );
						?>
					</table>
					<h2>Client signing</h2>
					<table class="form-table">
						<tr><th><label for="link_expiry_days">Client link expires</label></th><td><input type="number" min="0" class="small-text" id="link_expiry_days" name="link_expiry_days" value="<?php echo esc_attr( $s['link_expiry_days'] ); ?>"> days after the PKS becomes final (or cancelled). 0 = never. You can reactivate a link from the contract screen.</td></tr>
						<tr><th>Email OTP</th><td><label><input type="checkbox" name="require_otp" value="1" <?php checked( $s['require_otp'] ); ?>> Client must enter a 6-digit code sent to their email before signing (recommended – stronger evidence of identity).</label></td></tr>
					</table>
					<h2>e-Meterai</h2>
					<table class="form-table">
						<tr><th>e-Meterai box position</th><td>
							<select name="meterai_party">
								<?php foreach ( array( 'client' => 'Above client signature (Pihak Kedua)', 'kailo' => 'Above Kailo signature (Pihak Pertama)', 'both' => 'Both signatures', 'none' => 'No box' ) as $k => $l ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['meterai_party'], $k ); ?>><?php echo esc_html( $l ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description">A dashed box is printed in the PDF so you know where to place the e-Meterai on the distributor’s portal.</p>
						</td></tr>
						<?php self::row_text( 'meterai_url', 'Official e-Meterai distributor URL', $s, 'Opened from the contract screen. e.g. https://e-meterai.co.id/ (Peruri) or your distributor (Mekari Sign, Pos Indonesia, Pajakku…)' ); ?>
					</table>
					<h2>Validity & reminders</h2>
					<table class="form-table">
						<?php
						self::row_number( 'warn_days', '“Expiring soon” when ≤ days left', $s );
						self::row_text( 'reminder_days', 'Send reminders at days left', $s, 'Comma separated, e.g. 60,30,14,7,1. Sent once per threshold, daily cron at ~08:00.' );
						self::row_text( 'notify_emails', 'Notify emails (Kailo)', $s, 'Comma separated' );
						?>
						<tr><th>Remind client too</th><td><label><input type="checkbox" name="remind_client" value="1" <?php checked( $s['remind_client'] ); ?>> Also email the client at each reminder</label></td></tr>
					</table>
					<h2>Client portal page</h2>
					<table class="form-table"><tr><th>Portal page</th><td>
						<?php
						wp_dropdown_pages( array(
							'name'              => 'portal_page_id',
							'selected'          => (int) $s['portal_page_id'],
							'show_option_none'  => '— select —',
							'option_none_value' => 0,
						) );
						?>
						<p class="description">Page containing the <code>[kailo_pks_portal]</code> shortcode (created automatically on activation).</p>
					</td></tr></table>

				<?php elseif ( 'updates' === $tab ) : ?>
					<table class="form-table">
						<tr><th>Installed version</th><td><?php echo esc_html( KAILO_PKS_VERSION ); ?></td></tr>
						<tr><th>Source</th><td>GitHub releases of <code><?php echo esc_html( KAILO_PKS_GITHUB_REPO ); ?></code></td></tr>
						<?php self::row_text( 'github_token', 'GitHub token (only for a private repo)', $s, 'Fine-grained token with read access to the repo contents.' ); ?>
						<tr><th></th><td><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=kailo_pks_check_update' ), 'kailo_pks_check_update' ) ); ?>">Check for updates now</a></td></tr>
					</table>
				<?php endif; ?>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	private static function row_text( $key, $label, $s, $desc = '' ) {
		printf(
			'<tr><th><label for="%1$s">%2$s</label></th><td><input type="text" class="regular-text" id="%1$s" name="%1$s" value="%3$s">%4$s</td></tr>',
			esc_attr( $key ), esc_html( $label ), esc_attr( $s[ $key ] ), $desc ? '<p class="description">' . esc_html( $desc ) . '</p>' : ''
		);
	}

	private static function row_number( $key, $label, $s ) {
		printf(
			'<tr><th><label for="%1$s">%2$s</label></th><td><input type="number" min="0" class="small-text" id="%1$s" name="%1$s" value="%3$s"></td></tr>',
			esc_attr( $key ), esc_html( $label ), esc_attr( $s[ $key ] )
		);
	}

	private static function row_textarea( $key, $label, $s ) {
		printf(
			'<tr><th><label for="%1$s">%2$s</label></th><td><textarea class="large-text" rows="3" id="%1$s" name="%1$s">%3$s</textarea></td></tr>',
			esc_attr( $key ), esc_html( $label ), esc_textarea( $s[ $key ] )
		);
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed' );
		}
		check_admin_referer( 'kailo_pks_settings' );
		$tab = isset( $_POST['tab'] ) ? sanitize_key( $_POST['tab'] ) : 'company';
		$opt = self::all();
		$p   = wp_unslash( $_POST );

		$text = array( 'kailo_name', 'kailo_legal_name', 'kailo_rep_name', 'kailo_rep_title', 'kailo_phone', 'kailo_npwp', 'city', 'number_pattern', 'reminder_days', 'notify_emails', 'github_token' );
		foreach ( $text as $k ) {
			if ( isset( $p[ $k ] ) ) {
				$opt[ $k ] = sanitize_text_field( $p[ $k ] );
			}
		}
		if ( isset( $p['kailo_email'] ) ) {
			$opt['kailo_email'] = sanitize_email( $p['kailo_email'] );
		}
		if ( isset( $p['kailo_address'] ) ) {
			$opt['kailo_address'] = sanitize_textarea_field( $p['kailo_address'] );
		}
		if ( isset( $p['meterai_url'] ) ) {
			$opt['meterai_url'] = esc_url_raw( $p['meterai_url'] );
		}
		if ( isset( $p['meterai_party'] ) && in_array( $p['meterai_party'], array( 'client', 'kailo', 'both', 'none' ), true ) ) {
			$opt['meterai_party'] = $p['meterai_party'];
		}
		foreach ( array( 'next_seq', 'seq_pad', 'warn_days', 'portal_page_id', 'link_expiry_days' ) as $k ) {
			if ( isset( $p[ $k ] ) ) {
				$opt[ $k ] = absint( $p[ $k ] );
			}
		}
		if ( 'workflow' === $tab ) {
			$opt['require_otp']   = empty( $p['require_otp'] ) ? 0 : 1;
			$opt['remind_client'] = empty( $p['remind_client'] ) ? 0 : 1;
		}
		if ( 'template' === $tab ) {
			$opt['template'] = ! empty( $p['reset_template'] ) ? Kailo_PKS_Template::default_template() : wp_kses_post( $p['template'] ?? '' );
		}
		if ( 'company' === $tab ) {
			if ( ! empty( $p['remove_kailo_signature'] ) ) {
				$opt['kailo_signature'] = '';
			} elseif ( ! empty( $p['kailo_signature'] ) ) {
				$raw = Kailo_PKS_Helpers::decode_signature( $p['kailo_signature'] );
				if ( $raw ) {
					$opt['kailo_signature'] = Kailo_PKS_Helpers::png_data_url( $raw );
				}
			}
		}
		update_option( self::OPT, $opt, false );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . Kailo_PKS_Helpers::CPT . '&page=kailo-pks-settings&tab=' . $tab . '&saved=1' ) );
		exit;
	}
}
