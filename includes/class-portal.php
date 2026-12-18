<?php
defined( 'ABSPATH' ) || exit;

/**
 * Client portal: [kailo_pks_portal] + ?pks=<token>
 */
class Kailo_PKS_Portal {

	const OTP_TTL = 900; // 15 minutes.

	public static function init() {
		add_shortcode( 'kailo_pks_portal', array( __CLASS__, 'shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle' ), 1 );
		add_action( 'wp_head', array( __CLASS__, 'noindex' ), 1 );
	}

	public static function maybe_create_page() {
		$id = (int) Kailo_PKS_Settings::get( 'portal_page_id' );
		if ( $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ) {
			return;
		}
		$id = wp_insert_post( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_title'     => 'Perjanjian Kerja Sama',
			'post_name'      => 'pks',
			'post_content'   => '[kailo_pks_portal]',
			'comment_status' => 'closed',
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			Kailo_PKS_Settings::update( 'portal_page_id', $id );
		}
	}

	private static function current_id() {
		static $id = null;
		if ( null === $id ) {
			$id = isset( $_GET['pks'] ) ? Kailo_PKS_Helpers::find_by_token( sanitize_text_field( wp_unslash( $_GET['pks'] ) ) ) : 0; // phpcs:ignore
		}
		return $id;
	}

	/** When the client link stops working (null = no expiry). MySQL datetime, site timezone. */
	public static function link_expires_at( $id ) {
		$days   = (int) Kailo_PKS_Settings::get( 'link_expiry_days', 30 );
		$status = Kailo_PKS_Helpers::status( $id );
		if ( $days <= 0 || ! in_array( $status, array( 'final', 'cancelled' ), true ) ) {
			return null;
		}
		$base = (string) Kailo_PKS_Helpers::get( $id, 'status_changed_at', Kailo_PKS_Helpers::get( $id, 'stamped_at' ) );
		$re   = (string) Kailo_PKS_Helpers::get( $id, 'link_reopened_at' );
		if ( $re > $base ) {
			$base = $re;
		}
		if ( ! $base ) {
			return null;
		}
		return gmdate( 'Y-m-d H:i:s', strtotime( $base ) + $days * DAY_IN_SECONDS );
	}

	public static function link_expired( $id ) {
		$exp = self::link_expires_at( $id );
		return $exp && current_time( 'mysql' ) > $exp;
	}

	public static function noindex() {
		if ( isset( $_GET['pks'] ) ) { // phpcs:ignore
			echo '<meta name="robots" content="noindex,nofollow">' . "\n";
		}
	}

	private static function redirect( $id, $msg, $anchor = '' ) {
		wp_safe_redirect( add_query_arg( 'kpks_m', $msg, Kailo_PKS_Helpers::portal_url( $id ) ) . ( $anchor ? '#' . $anchor : '' ) );
		exit;
	}

	/** POST handling and PDF download (before output). */
	public static function handle() {
		if ( ! isset( $_GET['pks'] ) ) { // phpcs:ignore
			return;
		}
		// Never cache personal pages (LiteSpeed / other page caches).
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		header( 'Referrer-Policy: no-referrer', true );

		$id = self::current_id();
		if ( ! $id ) {
			return;
		}
		$status = Kailo_PKS_Helpers::status( $id );
		if ( self::link_expired( $id ) ) {
			return; // The shortcode shows the "expired" message; no downloads or changes.
		}

		if ( isset( $_GET['kpks_pdf'] ) ) { // phpcs:ignore
			if ( 'cancelled' === $status ) {
				wp_die( 'PKS ini telah dibatalkan.' );
			}
			if ( 'final' === $status && Kailo_PKS_Helpers::get( $id, 'stamped_file' ) ) {
				Kailo_PKS_PDF::stream_stamped( $id );
			} else {
				Kailo_PKS_PDF::stream( $id );
			}
			exit;
		}

		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['kpks_action'] ) ) {
			return;
		}
		if ( ! isset( $_POST['_kpks'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_kpks'] ) ), 'kpks_portal_' . $id ) ) {
			self::redirect( $id, 'expired' );
		}
		if ( 'cancelled' === $status ) {
			self::redirect( $id, 'cancelled' );
		}
		$action = sanitize_key( $_POST['kpks_action'] );
		$in     = isset( $_POST['kpks'] ) ? (array) wp_unslash( $_POST['kpks'] ) : array(); // phpcs:ignore
		$signed = in_array( $status, array( 'client_signed', 'signed', 'final' ), true );

		switch ( $action ) {
			case 'save_data':
				$old_email = Kailo_PKS_Helpers::get( $id, 'client_email' );
				$res       = Kailo_PKS_Contract::save_client_fields( $id, $in, $signed, 'client' );
				$changed   = $res['changed'];
				$queued    = $res['queued'];
				if ( $signed ) {
					$labels = Kailo_PKS_Helpers::client_fields();
					$lbl    = function ( $keys ) use ( $labels ) {
						return array_map( function ( $k ) use ( $labels ) {
							return $labels[ $k ][0] ?? $k;
						}, $keys );
					};
					if ( $queued ) {
						self::notify_kailo( $id, 'Permintaan perubahan data klien – perlu persetujuan', 'Menunggu persetujuan: ' . implode( ', ', $lbl( $queued ) ) . ( $changed ? '. Langsung diperbarui: ' . implode( ', ', $lbl( $changed ) ) : '' ) . '. Verifikasi ke klien lewat nomor lama sebelum menyetujui.' );
						self::notify_client_old_email( $id, $old_email, $lbl( $queued ) );
					} elseif ( $changed ) {
						self::notify_kailo( $id, 'Klien memperbarui data kontak', 'Field: ' . implode( ', ', $lbl( $changed ) ) );
					}
					self::redirect( $id, $queued ? 'queued' : ( $changed ? 'updated' : 'nochange' ), 'kpks-data' );
				}
				$missing = self::missing_client_fields( $id );
				if ( ! $missing && in_array( $status, array( 'draft', 'sent' ), true ) ) {
					Kailo_PKS_Helpers::set_status( $id, 'client_filled', 'by client' );
				}
				self::redirect( $id, $missing ? 'saved_incomplete' : 'saved', $missing ? 'kpks-data' : 'kpks-preview' );
				break;

			case 'send_otp':
				if ( $signed ) {
					self::redirect( $id, 'already' );
				}
				$last = (int) Kailo_PKS_Helpers::get( $id, 'otp_sent' );
				if ( $last && time() - $last < 60 ) {
					self::redirect( $id, 'otp_wait', 'kpks-sign' );
				}
				$email = Kailo_PKS_Helpers::get( $id, 'client_email' );
				if ( ! is_email( $email ) ) {
					self::redirect( $id, 'need_email', 'kpks-data' );
				}
				$code = (string) wp_rand( 100000, 999999 );
				Kailo_PKS_Helpers::set( $id, 'otp_hash', wp_hash_password( $code ) );
				Kailo_PKS_Helpers::set( $id, 'otp_sent', time() );
				Kailo_PKS_Helpers::set( $id, 'otp_tries', 0 );
				$ok = Kailo_PKS_Contract::mail( $email, 'Kode verifikasi tanda tangan PKS: ' . $code,
					'<p>Kode verifikasi untuk menandatangani PKS nomor <strong>' . esc_html( Kailo_PKS_Helpers::get( $id, 'contract_number' ) ) . '</strong>:</p>'
					. '<p style="font-size:28px;letter-spacing:6px;font-weight:bold">' . esc_html( $code ) . '</p>'
					. '<p>Berlaku 15 menit. Jika Anda tidak sedang menandatangani PKS, abaikan email ini.</p>' );
				Kailo_PKS_Helpers::log( $id, 'OTP sent to ' . $email . ( $ok ? '' : ' (mail FAILED)' ), 'client' );
				self::redirect( $id, $ok ? 'otp_sent' : 'otp_fail', 'kpks-sign' );
				break;

			case 'sign':
				if ( $signed ) {
					self::redirect( $id, 'already' );
				}
				if ( self::missing_client_fields( $id ) || self::missing_terms( $id ) ) {
					self::redirect( $id, 'incomplete', 'kpks-data' );
				}
				if ( empty( $_POST['kpks_agree'] ) ) {
					self::redirect( $id, 'need_agree', 'kpks-sign' );
				}
				$typed = isset( $_POST['kpks_typed_name'] ) ? sanitize_text_field( wp_unslash( $_POST['kpks_typed_name'] ) ) : '';
				if ( mb_strtolower( trim( preg_replace( '/\s+/', ' ', $typed ) ) ) !== mb_strtolower( trim( preg_replace( '/\s+/', ' ', Kailo_PKS_Helpers::get( $id, 'client_pic_name' ) ) ) ) ) {
					self::redirect( $id, 'name_mismatch', 'kpks-sign' );
				}
				if ( Kailo_PKS_Settings::get( 'require_otp' ) ) {
					$tries = (int) Kailo_PKS_Helpers::get( $id, 'otp_tries' );
					$hash  = Kailo_PKS_Helpers::get( $id, 'otp_hash' );
					$sent  = (int) Kailo_PKS_Helpers::get( $id, 'otp_sent' );
					$code  = isset( $_POST['kpks_otp'] ) ? preg_replace( '/\D/', '', wp_unslash( $_POST['kpks_otp'] ) ) : ''; // phpcs:ignore
					if ( ! $hash || time() - $sent > self::OTP_TTL || $tries >= 5 ) {
						self::redirect( $id, 'otp_expired', 'kpks-sign' );
					}
					if ( ! wp_check_password( $code, $hash ) ) {
						Kailo_PKS_Helpers::set( $id, 'otp_tries', $tries + 1 );
						self::redirect( $id, 'otp_wrong', 'kpks-sign' );
					}
				}
				$raw = Kailo_PKS_Helpers::decode_signature( wp_unslash( $_POST['kpks_signature'] ?? '' ) ); // phpcs:ignore
				if ( ! $raw ) {
					self::redirect( $id, 'need_sig', 'kpks-sign' );
				}
				self::sign( $id, $raw );
				self::redirect( $id, 'signed_ok' );
				break;
		}
	}

	private static function sign( $id, $raw ) {
		$now      = current_time( 'mysql' );
		$sig      = Kailo_PKS_Helpers::png_data_url( $raw );
		$snapshot = Kailo_PKS_Template::render_body( $id, false );
		$ip       = Kailo_PKS_Helpers::ip();
		$ua       = Kailo_PKS_Helpers::user_agent();

		Kailo_PKS_Helpers::set( $id, 'body_snapshot', $snapshot );
		Kailo_PKS_Helpers::set( $id, 'head_snapshot', Kailo_PKS_Template::head_html( $id ) );
		Kailo_PKS_Helpers::set( $id, 'client_signature', $sig );
		Kailo_PKS_Helpers::set( $id, 'client_signed_at', $now );
		Kailo_PKS_Helpers::set( $id, 'client_sign_ip', $ip );
		Kailo_PKS_Helpers::set( $id, 'client_sign_ua', $ua );
		Kailo_PKS_Helpers::set( $id, 'client_signed_name', Kailo_PKS_Helpers::get( $id, 'client_pic_name' ) );
		Kailo_PKS_Helpers::set( $id, 'client_otp_verified', Kailo_PKS_Settings::get( 'require_otp' ) ? Kailo_PKS_Helpers::get( $id, 'client_email' ) : '' );
		$hash = hash( 'sha256', Kailo_PKS_Template::head_html( $id ) . $snapshot . '|' . hash( 'sha256', $raw ) . '|' . $now . '|' . $ip );
		Kailo_PKS_Helpers::set( $id, 'doc_hash', $hash );
		delete_post_meta( $id, '_kpks_otp_hash' );
		Kailo_PKS_Helpers::log( $id, 'Signed by client ' . Kailo_PKS_Helpers::get( $id, 'client_pic_name' ) . ' · UA: ' . $ua . ' · hash ' . substr( $hash, 0, 16 ) . '…', 'client' );
		Kailo_PKS_Helpers::set_status( $id, 'client_signed', 'by client' );
		self::notify_kailo( $id, 'Klien sudah menandatangani PKS', 'Silakan tanda tangani sebagai Kailo, lalu bubuhkan e-Meterai.' );
	}

	private static function notify_kailo( $id, $subject, $text ) {
		$to = array_filter( array_map( 'trim', explode( ',', (string) Kailo_PKS_Settings::get( 'notify_emails' ) ) ), 'is_email' );
		if ( ! $to ) {
			return;
		}
		Kailo_PKS_Contract::mail( $to, '[Kailo PKS] ' . $subject . ' – ' . Kailo_PKS_Helpers::get( $id, 'client_company' ),
			'<p><strong>' . esc_html( $subject ) . '</strong></p><p>' . esc_html( $text ) . '</p>'
			. '<p>PKS: ' . esc_html( Kailo_PKS_Helpers::get( $id, 'contract_number' ) ) . ' – ' . esc_html( Kailo_PKS_Helpers::get( $id, 'client_company' ) ) . '</p>'
			. '<p><a href="' . esc_url( admin_url( 'post.php?post=' . $id . '&action=edit' ) ) . '">Buka di dashboard</a></p>' );
	}

	/** Tell the client (at the email on file) that a change was requested via their link. */
	private static function notify_client_old_email( $id, $email, $names ) {
		if ( ! is_email( $email ) ) {
			return;
		}
		$s = Kailo_PKS_Settings::all();
		Kailo_PKS_Contract::mail( $email, 'Permintaan perubahan data PKS ' . Kailo_PKS_Helpers::get( $id, 'contract_number' ),
			'<p>Yth. ' . esc_html( Kailo_PKS_Helpers::get( $id, 'client_pic_name' ) ?: 'Bapak/Ibu' ) . ',</p>'
			. '<p>Kami menerima permintaan perubahan data berikut melalui tautan PKS Anda: <strong>' . esc_html( implode( ', ', $names ) ) . '</strong>.</p>'
			. '<p>Perubahan belum berlaku sampai dikonfirmasi oleh ' . esc_html( $s['kailo_name'] ) . '. Jika Anda <strong>tidak</strong> meminta perubahan ini, segera hubungi kami' . ( $s['kailo_phone'] ? ' di ' . esc_html( $s['kailo_phone'] ) : '' ) . '.</p>' );
	}

	public static function missing_client_fields( $id ) {
		$missing = array();
		foreach ( Kailo_PKS_Helpers::client_fields() as $k => $f ) {
			if ( $f[2] && '' === trim( (string) Kailo_PKS_Helpers::get( $id, $k ) ) ) {
				$missing[] = $f[0];
			}
		}
		return $missing;
	}

	public static function missing_terms( $id ) {
		$missing = array();
		foreach ( array( 'contract_number', 'contract_date', 'start_date', 'end_date', 'fees' ) as $k ) {
			if ( '' === trim( (string) Kailo_PKS_Helpers::get( $id, $k ) ) ) {
				$missing[] = $k;
			}
		}
		return $missing;
	}

	/* ---------------- Output ---------------- */

	public static function shortcode() {
		$id = self::current_id();
		wp_enqueue_style( 'kailo-pks-portal', KAILO_PKS_URL . 'assets/portal.css', array(), KAILO_PKS_VERSION );
		wp_enqueue_script( 'kailo-pks-sigpad', KAILO_PKS_URL . 'assets/signature-pad.js', array(), KAILO_PKS_VERSION, true );
		wp_enqueue_script( 'kailo-pks-portal', KAILO_PKS_URL . 'assets/portal.js', array(), KAILO_PKS_VERSION, true );

		if ( ! $id ) {
			return '<div class="kpks-portal"><div class="kpks-card"><h2>Tautan tidak valid</h2><p>Tautan PKS tidak ditemukan atau sudah diganti. Silakan hubungi ' . esc_html( Kailo_PKS_Settings::get( 'kailo_name' ) ) . ' untuk meminta tautan baru.</p></div></div>';
		}

		$s = Kailo_PKS_Settings::all();
		if ( self::link_expired( $id ) ) {
			return '<div class="kpks-portal" style="' . esc_attr( self::brand_vars( $s ) ) . '"><div class="kpks-card kpks-top"><div class="kpks-hero"><div class="kpks-brand">' . esc_html( $s['kailo_name'] ) . '</div><h2>Tautan sudah kedaluwarsa</h2></div><div class="kpks-top-body"><p>Demi keamanan, tautan PKS nomor <strong>' . esc_html( Kailo_PKS_Helpers::get( $id, 'contract_number' ) ) . '</strong> sudah tidak aktif. Silakan hubungi ' . esc_html( $s['kailo_name'] ) . ( $s['kailo_phone'] ? ' di ' . esc_html( $s['kailo_phone'] ) : '' ) . ' bila Anda memerlukan salinan PKS atau ingin memperbarui data.</p></div></div></div>';
		}
		$status   = Kailo_PKS_Helpers::status( $id );
		$signed   = in_array( $status, array( 'client_signed', 'signed', 'final' ), true );
		$val      = Kailo_PKS_Helpers::validity( $id );
		$labels   = Kailo_PKS_Helpers::statuses_id();
		$msg      = isset( $_GET['kpks_m'] ) ? sanitize_key( $_GET['kpks_m'] ) : ''; // phpcs:ignore
		$missingC = self::missing_client_fields( $id );
		$missingT = self::missing_terms( $id );
		if ( ! Kailo_PKS_Helpers::get( $id, 'first_opened_at' ) && ! current_user_can( 'edit_post', $id ) ) {
			Kailo_PKS_Helpers::set( $id, 'first_opened_at', current_time( 'mysql' ) );
			Kailo_PKS_Helpers::log( $id, 'Client opened the link for the first time', 'client' );
		}
		$pending  = Kailo_PKS_Contract::pending_changes( $id );
		$pdf_url  = add_query_arg( array( 'pks' => Kailo_PKS_Helpers::get( $id, 'token' ), 'kpks_pdf' => 1 ), get_permalink() );

		ob_start();
		?>
		<div class="kpks-portal" style="<?php echo esc_attr( self::brand_vars( $s ) ); ?>">
			<div class="kpks-card kpks-top">
				<div class="kpks-hero"><div class="kpks-hero-row">
					<?php if ( $s['logo_url'] ) : ?><img class="kpks-logo" src="<?php echo esc_url( $s['logo_url'] ); ?>" alt="<?php echo esc_attr( $s['kailo_name'] ); ?>"><?php endif; ?>
					<div>
						<div class="kpks-brand"><?php echo esc_html( $s['kailo_name'] ); ?></div>
						<h2>Perjanjian Kerja Sama</h2>
					</div>
				</div>
				<p class="kpks-sub">Nomor <strong><?php echo esc_html( Kailo_PKS_Helpers::get( $id, 'contract_number', '-' ) ); ?></strong>
					<?php if ( Kailo_PKS_Helpers::get( $id, 'client_company' ) ) : ?> · <?php echo esc_html( Kailo_PKS_Helpers::get( $id, 'client_company' ) ); ?><?php endif; ?></p>
				</div>
				<div class="kpks-top-body">
				<div class="kpks-chips">
					<span class="kpks-chip kpks-st-<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $labels[ $status ] ?? $status ); ?></span>
					<?php if ( in_array( $status, array( 'signed', 'final' ), true ) || 'expired' === $val[0] ) : ?>
						<span class="kpks-chip kpks-val-<?php echo esc_attr( $val[0] ); ?>"><?php echo esc_html( $val[2] ); ?></span>
					<?php endif; ?>
				</div>
				<p class="kpks-period">Masa berlaku: <strong><?php echo esc_html( Kailo_PKS_Helpers::date_id( Kailo_PKS_Helpers::get( $id, 'start_date' ) ) ?: '-' ); ?></strong> s.d. <strong><?php echo esc_html( Kailo_PKS_Helpers::date_id( Kailo_PKS_Helpers::get( $id, 'end_date' ) ) ?: '-' ); ?></strong>
					<?php if ( null !== $val[3] && in_array( $val[0], array( 'active', 'expiring', 'not_started' ), true ) ) : ?>
						<br><small>Sisa <?php echo esc_html( $val[3] ); ?> hari</small>
					<?php elseif ( 'expired' === $val[0] ) : ?>
						<br><small>Berakhir <?php echo esc_html( abs( $val[3] ) ); ?> hari yang lalu. Hubungi kami untuk perpanjangan.</small>
					<?php endif; ?>
				</p>
				<button type="button" class="kpks-link kpks-guide-open">❓ Panduan pengisian & tanda tangan</button>
				<?php if ( $signed ) : ?>
					<p><a class="kpks-btn" href="<?php echo esc_url( $pdf_url ); ?>"><?php echo 'final' === $status ? 'Unduh PKS final (ber-e-Meterai)' : 'Unduh PKS (PDF)'; ?></a></p>
				<?php endif; ?>
				</div>
			</div>

			<?php echo self::message( $msg ); // phpcs:ignore ?>
			<?php echo self::guide( $id, $signed, $s ); // phpcs:ignore ?>

			<?php if ( 'cancelled' === $status ) : ?>
				<div class="kpks-card"><p>PKS ini telah dibatalkan oleh <?php echo esc_html( $s['kailo_name'] ); ?>.</p></div>
				</div>
				<?php
				return ob_get_clean();
			endif;
			?>

			<?php if ( ! $signed ) : ?>
				<ol class="kpks-steps">
					<li class="<?php echo $missingC ? 'is-current' : 'is-done'; ?>"><a href="#kpks-data">Lengkapi data</a></li>
					<li class="<?php echo $missingC ? '' : 'is-current'; ?>"><a href="#kpks-preview">Periksa draf</a></li>
					<li><a href="#kpks-sign">Tanda tangan</a></li>
				</ol>
			<?php endif; ?>

			<div class="kpks-card" id="kpks-data">
				<h3><?php echo $signed ? 'Perbarui data kontak' : '1. Data perusahaan & penanda tangan'; ?></h3>
				<?php if ( $signed ) : ?>
					<p class="kpks-note">PKS sudah ditandatangani, jadi identitas hukum (nama perusahaan, penanda tangan, NPWP, dll.) terkunci. Alamat bisa langsung diperbarui. Perubahan nomor telepon dan rekening bank baru berlaku setelah dikonfirmasi oleh <?php echo esc_html( $s['kailo_name'] ); ?>, dan pemberitahuan dikirim ke email Anda yang terdaftar. Perubahan ini tidak mengubah isi PKS yang sudah ditandatangani. Perubahan identitas atau ketentuan memerlukan adendum.</p>
					<?php if ( $pending ) : ?>
						<div class="kpks-msg kpks-msg-warn">Menunggu konfirmasi <?php echo esc_html( $s['kailo_name'] ); ?>: <?php echo esc_html( implode( ', ', array_map( function ( $k ) { return Kailo_PKS_Helpers::client_fields()[ $k ][0] ?? $k; }, array_keys( $pending ) ) ) ); ?>.</div>
					<?php endif; ?>
				<?php else : ?>
					<p class="kpks-note">Kolom bertanda * wajib diisi. Data ini akan tercantum di PKS.</p>
				<?php endif; ?>
				<form method="post" class="kpks-form">
					<?php wp_nonce_field( 'kpks_portal_' . $id, '_kpks' ); ?>
					<input type="hidden" name="kpks_action" value="save_data">
					<div class="kpks-grid">
					<?php
					foreach ( Kailo_PKS_Helpers::client_fields() as $key => $f ) {
						list( $label, $type, $required, $editable_after ) = $f;
						if ( $signed && ! $editable_after ) {
							continue;
						}
						$v    = Kailo_PKS_Helpers::get( $id, $key );
						$wide = 'textarea' === $type ? ' kpks-wide' : '';
						if ( 'client_email' === $key && '' !== (string) $v ) {
							echo '<label class="kpks-field"><span>' . esc_html( $label ) . '</span><input type="email" value="' . esc_attr( $v ) . '" readonly disabled><small class="kpks-small">Kode verifikasi dikirim ke email ini. Untuk mengganti, hubungi ' . esc_html( $s['kailo_name'] ) . '.</small></label>';
							continue;
						}
						if ( isset( $pending[ $key ] ) ) {
							$v = $pending[ $key ]['new'];
						}
						echo '<label class="kpks-field' . esc_attr( $wide ) . '"><span>' . esc_html( $label ) . ( $required ? ' *' : '' ) . '</span>';
						if ( 'textarea' === $type ) {
							echo '<textarea name="kpks[' . esc_attr( $key ) . ']" rows="3"' . ( $required ? ' required' : '' ) . '>' . esc_textarea( $v ) . '</textarea>';
						} elseif ( 'select' === $type ) {
							echo '<select name="kpks[' . esc_attr( $key ) . ']"' . ( $required ? ' required' : '' ) . '><option value="">Pilih…</option>';
							foreach ( Kailo_PKS_Helpers::entity_options() as $o ) {
								echo '<option ' . selected( $v, $o, false ) . '>' . esc_html( $o ) . '</option>';
							}
							echo '</select>';
						} else {
							$mode = 'tel' === $type ? ' inputmode="tel"' : ( in_array( $key, array( 'client_npwp', 'client_nib', 'client_id_number', 'client_bank_account' ), true ) ? ' inputmode="numeric"' : '' );
							echo '<input type="' . esc_attr( $type ) . '" name="kpks[' . esc_attr( $key ) . ']" value="' . esc_attr( $v ) . '"' . ( $required ? ' required' : '' ) . $mode . '>';
						}
						echo '</label>';
					}
					?>
					</div>
					<button type="submit" class="kpks-btn"><?php echo $signed ? 'Simpan perubahan' : 'Simpan & lihat draf'; ?></button>
				</form>
			</div>

			<div class="kpks-card" id="kpks-preview">
				<h3><?php echo $signed ? 'Dokumen PKS' : '2. Pratinjau draf PKS'; ?></h3>
				<?php if ( ! $signed && $missingC ) : ?>
					<p class="kpks-note">Bagian berwarna kuning belum terisi.</p>
				<?php endif; ?>
				<div class="kpks-paper"><style><?php echo Kailo_PKS_Template::css(); // phpcs:ignore ?></style><?php echo str_replace( '<div class="kpks-doc">', '<div class="kpks-doc">' . Kailo_PKS_Template::web_letterhead(), Kailo_PKS_Template::document( $id, true ) ); // phpcs:ignore ?></div>
			</div>

			<?php if ( ! $signed ) : ?>
				<div class="kpks-card" id="kpks-sign">
					<h3>3. Tanda tangan elektronik</h3>
					<?php if ( $missingT ) : ?>
						<p class="kpks-note">Draf masih disiapkan oleh <?php echo esc_html( $s['kailo_name'] ); ?>. Tanda tangan bisa dilakukan setelah draf lengkap.</p>
					<?php elseif ( $missingC ) : ?>
						<p class="kpks-note">Lengkapi dulu data bertanda * : <?php echo esc_html( implode( ', ', $missingC ) ); ?>.</p>
					<?php else : ?>
						<?php if ( $s['require_otp'] ) : ?>
							<form method="post" class="kpks-otp-req">
								<?php wp_nonce_field( 'kpks_portal_' . $id, '_kpks' ); ?>
								<input type="hidden" name="kpks_action" value="send_otp">
								<p>Langkah a: kirim kode verifikasi ke <strong><?php echo esc_html( self::mask_email( Kailo_PKS_Helpers::get( $id, 'client_email' ) ) ); ?></strong></p>
								<button type="submit" class="kpks-btn kpks-btn-light">Kirim kode ke email</button>
							</form>
						<?php endif; ?>
						<form method="post" class="kpks-form kpks-signform">
							<?php wp_nonce_field( 'kpks_portal_' . $id, '_kpks' ); ?>
							<input type="hidden" name="kpks_action" value="sign">
							<?php if ( $s['require_otp'] ) : ?>
								<label class="kpks-field"><span>Kode verifikasi (6 angka) *</span><input type="text" name="kpks_otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required></label>
							<?php endif; ?>
							<label class="kpks-field"><span>Ketik nama lengkap Anda: <strong><?php echo esc_html( Kailo_PKS_Helpers::get( $id, 'client_pic_name' ) ); ?></strong> *</span><input type="text" name="kpks_typed_name" required autocomplete="name"></label>
							<div class="kpks-field kpks-wide"><span>Tanda tangan di kotak ini *</span>
								<div class="kpks-sigpad-wrap">
									<canvas class="kpks-sigpad" width="600" height="220"></canvas>
									<button type="button" class="kpks-link kpks-sig-clear">Hapus & ulangi</button>
									<input type="hidden" name="kpks_signature" value="">
								</div>
							</div>
							<label class="kpks-check"><input type="checkbox" name="kpks_agree" value="1" required> Saya, <?php echo esc_html( Kailo_PKS_Helpers::get( $id, 'client_pic_name' ) ); ?>, selaku <?php echo esc_html( Kailo_PKS_Helpers::get( $id, 'client_pic_title' ) ); ?> <?php echo esc_html( Kailo_PKS_Helpers::get( $id, 'client_company' ) ); ?>, telah membaca dan menyetujui seluruh isi PKS di atas, berwenang mewakili perusahaan, dan setuju menandatanganinya secara elektronik.</label>
							<button type="submit" class="kpks-btn kpks-btn-big">Tanda tangani PKS</button>
							<p class="kpks-small">Saat Anda menandatangani, kami mencatat waktu, alamat IP, perangkat, dan sidik digital (hash) dokumen sebagai bukti. Setelah kedua pihak menandatangani, PKS akan dibubuhi e-Meterai resmi dan Anda bisa mengunduhnya di halaman ini.</p>
						</form>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/** CSS variables for the brand colour: accent, darker button shade (readable white text), hover, tint, dark. */
	public static function brand_vars( $s ) {
		$hex = Kailo_PKS_Helpers::hex( $s['brand_color'], '#f7680f' );
		$dk  = Kailo_PKS_Helpers::hex( $s['brand_dark'], '#282828' );
		return sprintf( '--k:%s;--kb:%s;--kbh:%s;--k2:%s;--kd:%s', $hex, Kailo_PKS_Helpers::shade( $hex, -0.12 ), Kailo_PKS_Helpers::shade( $hex, -0.2 ), Kailo_PKS_Helpers::shade( $hex, 0.92 ), $dk );
	}

	/** Step-by-step guide shown automatically on the client's first visit. */
	private static function guide( $id, $signed, $s ) {
		$kailo = esc_html( $s['kailo_name'] );
		$otp   = ! empty( $s['require_otp'] );
		if ( $signed ) {
			$steps = array(
				array( '📄', 'PKS Anda sudah ditandatangani', 'Halaman ini menampilkan status PKS dan masa berlakunya. Simpan tautan ini; Anda bisa kembali kapan saja.' ),
				array( '⬇️', 'Unduh dokumen', 'Tekan tombol <strong>Unduh PKS</strong> di bagian atas. Setelah ' . $kailo . ' membubuhkan e-Meterai, yang terunduh adalah versi final ber-e-Meterai.' ),
				array( '✏️', 'Perbarui data kontak', 'Alamat bisa langsung diperbarui di bagian <strong>Perbarui data kontak</strong>. Perubahan nomor telepon dan rekening bank baru berlaku setelah dikonfirmasi oleh ' . $kailo . '.' ),
			);
		} else {
			$steps = array(
				array( '👋', 'Selamat datang', 'Ini adalah draf <strong>Perjanjian Kerja Sama (PKS)</strong> antara perusahaan Anda dan ' . $kailo . '. Semua dilakukan online, tanpa cetak dan tanpa tanda tangan basah. Prosesnya kira-kira 5–10 menit.<br><br><em>Tautan ini khusus untuk Anda. Jangan diteruskan ke orang lain.</em>' ),
				array( '1️⃣', 'Lengkapi data perusahaan', 'Isi kolom bertanda <strong>*</strong>: nama perusahaan, bentuk usaha, alamat, nama dan jabatan penanda tangan, serta nomor telepon. Siapkan juga NPWP, NIB, dan rekening bank bila ada.<br><br>Lalu tekan <strong>Simpan & lihat draf</strong>. Data bisa diubah lagi selama PKS belum ditandatangani.' ),
				array( '2️⃣', 'Baca draf PKS', 'Data Anda langsung masuk ke draf. Bagian berwarna <span class="kpks-missing">kuning</span> berarti belum terisi.<br><br>Baca semua pasal dengan teliti. Jika ada ketentuan yang ingin dibicarakan, hubungi ' . $kailo . ( $s['kailo_phone'] ? ' di ' . esc_html( $s['kailo_phone'] ) : '' ) . ' <strong>sebelum</strong> menandatangani.' ),
				array( '3️⃣', 'Tanda tangan elektronik', ( $otp ? 'Tekan <strong>Kirim kode ke email</strong>, lalu masukkan 6 angka dari email (cek folder spam bila belum masuk). ' : '' ) . 'Ketik nama lengkap Anda persis seperti di data, buat tanda tangan di kotak dengan jari (HP) atau mouse (komputer), centang pernyataan persetujuan, lalu tekan <strong>Tanda tangani PKS</strong>.<br><br>Salah coret? Tekan <strong>Hapus & ulangi</strong>.' ),
				array( '✅', 'Setelah itu', $kailo . ' akan menandatangani dan membubuhkan <strong>e-Meterai resmi</strong>. Anda akan menerima email, dan PKS final bisa diunduh dari halaman ini juga.<br><br>Tombol <strong>❓ Panduan</strong> di atas bisa dibuka lagi kapan saja.' ),
			);
		}
		$h  = '<div class="kpks-guide" data-key="kpks_guide_' . (int) $id . ( $signed ? '_s' : '' ) . '" hidden role="dialog" aria-modal="true" aria-label="Panduan PKS">';
		$h .= '<div class="kpks-guide-box"><button type="button" class="kpks-guide-x" aria-label="Tutup">&times;</button>';
		foreach ( $steps as $i => $st ) {
			$h .= '<div class="kpks-guide-step"' . ( $i ? ' hidden' : '' ) . '><div class="kpks-guide-ico">' . $st[0] . '</div><h3>' . esc_html( $st[1] ) . '</h3><p>' . wp_kses_post( $st[2] ) . '</p></div>';
		}
		$h .= '<div class="kpks-guide-nav"><div class="kpks-guide-dots">' . str_repeat( '<span></span>', count( $steps ) ) . '</div>';
		$h .= '<div class="kpks-guide-btns"><button type="button" class="kpks-link kpks-guide-prev" hidden>Kembali</button><button type="button" class="kpks-btn kpks-guide-next">Lanjut</button></div></div>';
		$h .= '</div></div>';
		return $h;
	}

	private static function mask_email( $e ) {
		if ( ! $e || false === strpos( $e, '@' ) ) {
			return '-';
		}
		list( $u, $d ) = explode( '@', $e, 2 );
		return substr( $u, 0, 2 ) . str_repeat( '•', max( 1, strlen( $u ) - 2 ) ) . '@' . $d;
	}

	private static function message( $m ) {
		$map = array(
			'saved'            => array( 'ok', 'Data tersimpan. Silakan periksa draf PKS di bawah.' ),
			'saved_incomplete' => array( 'warn', 'Data tersimpan, tetapi masih ada kolom wajib yang kosong.' ),
			'updated'          => array( 'ok', 'Perubahan data kontak tersimpan dan telah diberitahukan kepada kami.' ),
			'queued'           => array( 'warn', 'Permintaan perubahan diterima dan akan berlaku setelah kami konfirmasi. Pemberitahuan juga dikirim ke email Anda yang terdaftar.' ),
			'nochange'         => array( 'info', 'Tidak ada perubahan data.' ),
			'otp_sent'         => array( 'ok', 'Kode verifikasi telah dikirim ke email Anda (cek juga folder spam). Berlaku 15 menit.' ),
			'otp_fail'         => array( 'err', 'Email kode verifikasi gagal dikirim. Silakan hubungi kami.' ),
			'otp_wait'         => array( 'warn', 'Tunggu 1 menit sebelum meminta kode baru.' ),
			'otp_wrong'        => array( 'err', 'Kode verifikasi salah.' ),
			'otp_expired'      => array( 'err', 'Kode verifikasi kedaluwarsa atau terlalu banyak percobaan. Minta kode baru.' ),
			'need_email'       => array( 'err', 'Isi email yang valid terlebih dahulu.' ),
			'need_agree'       => array( 'err', 'Centang pernyataan persetujuan terlebih dahulu.' ),
			'need_sig'         => array( 'err', 'Tanda tangan belum dibuat di kotak tanda tangan.' ),
			'name_mismatch'    => array( 'err', 'Nama yang diketik harus sama dengan nama penanda tangan pada data.' ),
			'incomplete'       => array( 'err', 'Data atau draf belum lengkap.' ),
			'signed_ok'        => array( 'ok', 'Terima kasih! PKS telah Anda tanda tangani. Kami akan menandatangani dan membubuhkan e-Meterai, lalu memberi tahu Anda.' ),
			'already'          => array( 'info', 'PKS ini sudah ditandatangani.' ),
			'expired'          => array( 'err', 'Sesi formulir kedaluwarsa, silakan ulangi.' ),
			'cancelled'        => array( 'err', 'PKS ini telah dibatalkan.' ),
		);
		if ( ! isset( $map[ $m ] ) ) {
			return '';
		}
		return '<div class="kpks-msg kpks-msg-' . esc_attr( $map[ $m ][0] ) . '">' . esc_html( $map[ $m ][1] ) . '</div>';
	}
}
