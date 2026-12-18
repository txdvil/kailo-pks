<?php
defined( 'ABSPATH' ) || exit;

class Kailo_PKS_Helpers {

	const CPT = 'kailo_pks';

	/** Workflow statuses (stored in _kpks_status). */
	public static function statuses() {
		return array(
			'draft'         => 'Draft',
			'sent'          => 'Sent to client',
			'client_filled' => 'Client data filled',
			'client_signed' => 'Signed by client',
			'signed'        => 'Signed by both parties',
			'final'         => 'Final (e-Meterai attached)',
			'cancelled'     => 'Cancelled',
		);
	}

	/** Client-facing status labels (Indonesian). */
	public static function statuses_id() {
		return array(
			'draft'         => 'Menunggu data & tanda tangan Anda',
			'sent'          => 'Menunggu data & tanda tangan Anda',
			'client_filled' => 'Data sudah diisi, menunggu tanda tangan Anda',
			'client_signed' => 'Sudah Anda tanda tangani, menunggu tanda tangan Kailo',
			'signed'        => 'Ditandatangani kedua pihak, menunggu e-Meterai',
			'final'         => 'Final – sudah dibubuhi e-Meterai',
			'cancelled'     => 'Dibatalkan',
		);
	}

	/**
	 * Client data fields. Key => [label (ID), type, required, editable_after_sign]
	 * editable_after_sign = contact data that may change without an addendum.
	 */
	public static function client_fields() {
		return array(
			'client_company'      => array( 'Nama usaha / brand', 'text', true, false ),
			'client_entity'       => array( 'Bentuk usaha (pilih Perorangan bila pemilik brand perorangan)', 'select', true, false ),
			'client_address'      => array( 'Alamat lengkap', 'textarea', true, true ),
			'client_npwp'         => array( 'NPWP', 'text', false, false ),
			'client_nib'          => array( 'NIB', 'text', false, false ),
			'client_pic_name'     => array( 'Nama penanda tangan', 'text', true, false ),
			'client_pic_title'    => array( 'Jabatan penanda tangan (mis. Pemilik, Direktur)', 'text', true, false ),
			'client_id_number'    => array( 'No. KTP penanda tangan', 'text', true, false ),
			'client_phone'        => array( 'No. WhatsApp resmi', 'tel', true, true ),
			'client_email'        => array( 'Email', 'email', true, true ),
			'client_bank_name'    => array( 'Nama bank (untuk pencairan/refund)', 'text', false, true ),
			'client_bank_account' => array( 'No. rekening', 'text', false, true ),
			'client_bank_holder'  => array( 'Atas nama rekening', 'text', false, true ),
		);
	}

	/** Fields whose change by the client after signing needs Kailo's approval. */
	public static function approval_fields() {
		return array( 'client_email', 'client_phone', 'client_bank_name', 'client_bank_account', 'client_bank_holder' );
	}

	public static function entity_options() {
		return array( 'Perorangan', 'PT', 'CV', 'UD', 'Koperasi', 'Yayasan', 'Lainnya' );
	}

	/** Contract fields set by Kailo (admin). */
	public static function contract_fields() {
		return array(
			'client_code'     => array( 'Client code (permanent, e.g. C002)', 'text' ),
			'contract_number' => array( 'PKS number', 'text' ),
			'contract_date'   => array( 'Agreement date', 'date' ),
			'start_date'      => array( 'Start date', 'date' ),
			'end_date'        => array( 'End date', 'date' ),
			'auto_renew'      => array( 'Auto-renew', 'checkbox' ),
			'notice_days'     => array( 'Non-renewal notice (days; 90 = 3 bulan)', 'number' ),
			'payment_days'    => array( 'Invoice payment term (working days)', 'number' ),
			'fees'            => array( 'Commercial terms – Lampiran I', 'textarea' ),
			'special_terms'   => array( 'Special terms (optional, shown in Lampiran I)', 'textarea' ),
			'service_scope'   => array( 'Extra scope notes (optional, only if your template uses {{ruang_lingkup}})', 'textarea' ),
			'payment_terms'   => array( 'Extra payment notes (optional, only if your template uses {{ketentuan_pembayaran}})', 'textarea' ),
		);
	}

	public static function get( $post_id, $key, $default = '' ) {
		$v = get_post_meta( $post_id, '_kpks_' . $key, true );
		return ( '' === $v || null === $v ) ? $default : $v;
	}

	public static function set( $post_id, $key, $value ) {
		update_post_meta( $post_id, '_kpks_' . $key, $value );
	}

	public static function status( $post_id ) {
		return self::get( $post_id, 'status', 'draft' );
	}

	public static function set_status( $post_id, $status, $note = '' ) {
		$old = self::status( $post_id );
		self::set( $post_id, 'status', $status );
		if ( $old !== $status ) {
			self::set( $post_id, 'status_changed_at', current_time( 'mysql' ) );
			self::log( $post_id, sprintf( 'Status: %s → %s%s', $old, $status, $note ? ' (' . $note . ')' : '' ) );
		}
	}

	/** Append to audit log. */
	public static function log( $post_id, $message, $actor = '' ) {
		$log = get_post_meta( $post_id, '_kpks_log', true );
		if ( ! is_array( $log ) ) {
			$log = array();
		}
		if ( ! $actor ) {
			$actor = is_user_logged_in() ? wp_get_current_user()->user_login : 'system';
		}
		$log[] = array(
			'time'  => current_time( 'mysql' ),
			'actor' => $actor,
			'ip'    => self::ip(),
			'msg'   => $message,
		);
		update_post_meta( $post_id, '_kpks_log', $log );
	}

	public static function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		// Cloudflare (proxied) sends the visitor IP here.
		if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$cf = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
			if ( filter_var( $cf, FILTER_VALIDATE_IP ) ) {
				$ip = $cf;
			}
		}
		return $ip;
	}

	public static function user_agent() {
		return isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '';
	}

	public static function new_token() {
		return wp_generate_password( 40, false, false );
	}

	public static function find_by_token( $token ) {
		$token = preg_replace( '/[^A-Za-z0-9]/', '', (string) $token );
		if ( strlen( $token ) < 30 ) {
			return 0;
		}
		$q = get_posts( array(
			'post_type'      => self::CPT,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_kpks_token',
			'meta_value'     => $token,
		) );
		return $q ? (int) $q[0] : 0;
	}

	public static function portal_url( $post_id ) {
		$page = (int) Kailo_PKS_Settings::get( 'portal_page_id' );
		$base = $page ? get_permalink( $page ) : home_url( '/' );
		return add_query_arg( 'pks', self::get( $post_id, 'token' ), $base );
	}

	/* ---------- Dates ---------- */

	public static function months_id() {
		return array( 1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember' );
	}

	public static function days_id() {
		return array( 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu' );
	}

	/** 2026-12-18 → 18 Desember 2026 */
	public static function date_id( $ymd ) {
		if ( ! $ymd || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m ) ) {
			return '';
		}
		$months = self::months_id();
		return (int) $m[3] . ' ' . $months[ (int) $m[2] ] . ' ' . $m[1];
	}

	/** Contract-style long date: "Jumat, tanggal delapan belas bulan Desember tahun dua ribu dua puluh enam (18-12-2026)" */
	public static function date_long_id( $ymd ) {
		if ( ! $ymd || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m ) ) {
			return '';
		}
		$ts     = strtotime( $ymd . ' 12:00:00' );
		$days   = self::days_id();
		$months = self::months_id();
		return sprintf(
			'%s, tanggal %s bulan %s tahun %s (%s-%s-%s)',
			$days[ (int) gmdate( 'w', $ts ) ],
			self::terbilang( (int) $m[3] ),
			$months[ (int) $m[2] ],
			self::terbilang( (int) $m[1] ),
			$m[3], $m[2], $m[1]
		);
	}

	/** Validate a #rrggbb colour. */
	public static function hex( $c, $default ) {
		$c = trim( (string) $c );
		return preg_match( '/^#[0-9a-fA-F]{6}$/', $c ) ? strtolower( $c ) : $default;
	}

	/** Darken (negative) or lighten towards white (positive) a #rrggbb colour. */
	public static function shade( $hex, $amount ) {
		$rgb = array_map( 'hexdec', str_split( substr( $hex, 1 ), 2 ) );
		foreach ( $rgb as &$v ) {
			$v = $amount < 0 ? $v * ( 1 + $amount ) : $v + ( 255 - $v ) * $amount;
			$v = max( 0, min( 255, (int) round( $v ) ) );
		}
		return vsprintf( '#%02x%02x%02x', $rgb );
	}

	/** WIT / WITA / WIB or UTC offset. */
	public static function tz_label() {
		$map = array( 'Asia/Jayapura' => 'WIT', 'Asia/Makassar' => 'WITA', 'Asia/Jakarta' => 'WIB', 'Asia/Pontianak' => 'WIB' );
		$tz  = wp_timezone_string();
		return $map[ $tz ] ?? ( 'UTC' . ( '+00:00' === $tz ? '' : $tz ) );
	}

	public static function today() {
		return current_time( 'Y-m-d' );
	}

	/** Days from today until $ymd (negative = past). */
	public static function days_until( $ymd ) {
		if ( ! $ymd ) {
			return null;
		}
		$tz    = wp_timezone();
		$today = new DateTimeImmutable( self::today(), $tz );
		$d     = DateTimeImmutable::createFromFormat( 'Y-m-d', $ymd, $tz );
		if ( ! $d ) {
			return null;
		}
		$diff = $today->diff( $d->setTime( 0, 0 ) );
		return (int) $diff->format( '%r%a' );
	}

	/** Duration in whole months between two dates (inclusive end). */
	public static function duration_months( $start, $end ) {
		if ( ! $start || ! $end ) {
			return 0;
		}
		try {
			$s = new DateTimeImmutable( $start );
			$e = ( new DateTimeImmutable( $end ) )->modify( '+1 day' );
		} catch ( Exception $ex ) {
			return 0;
		}
		$diff = $s->diff( $e );
		return $diff->y * 12 + $diff->m + ( $diff->d >= 15 ? 1 : 0 );
	}

	/**
	 * Contract validity, computed from dates + workflow status.
	 * Returns [key, label_en, label_id, days_left|null]
	 */
	public static function validity( $post_id ) {
		$status = self::status( $post_id );
		$start  = self::get( $post_id, 'start_date' );
		$end    = self::get( $post_id, 'end_date' );
		$left   = self::days_until( $end );
		$warn   = (int) Kailo_PKS_Settings::get( 'warn_days', 30 );

		if ( 'cancelled' === $status ) {
			return array( 'cancelled', 'Cancelled', 'Dibatalkan', $left );
		}
		if ( null !== $left && $left < 0 ) {
			return array( 'expired', 'Expired', 'Sudah berakhir', $left );
		}
		if ( ! in_array( $status, array( 'signed', 'final' ), true ) ) {
			return array( 'pending', 'Not yet in force', 'Belum berlaku (belum ditandatangani lengkap)', $left );
		}
		if ( $start && self::days_until( $start ) > 0 ) {
			return array( 'not_started', 'Not started yet', 'Belum mulai', $left );
		}
		if ( null !== $left && $left <= $warn ) {
			return array( 'expiring', 'Expiring soon', 'Segera berakhir', $left );
		}
		return array( 'active', 'Active', 'Aktif', $left );
	}

	/* ---------- Numbers ---------- */

	public static function terbilang( $n ) {
		$n    = abs( (int) $n );
		$word = array( '', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas' );
		if ( $n < 12 ) {
			return 0 === $n ? 'nol' : $word[ $n ];
		}
		if ( $n < 20 ) {
			return self::terbilang( $n - 10 ) . ' belas';
		}
		if ( $n < 100 ) {
			return trim( self::terbilang( intdiv( $n, 10 ) ) . ' puluh ' . ( $n % 10 ? self::terbilang( $n % 10 ) : '' ) );
		}
		if ( $n < 200 ) {
			return trim( 'seratus ' . ( $n - 100 ? self::terbilang( $n - 100 ) : '' ) );
		}
		if ( $n < 1000 ) {
			return trim( self::terbilang( intdiv( $n, 100 ) ) . ' ratus ' . ( $n % 100 ? self::terbilang( $n % 100 ) : '' ) );
		}
		if ( $n < 2000 ) {
			return trim( 'seribu ' . ( $n - 1000 ? self::terbilang( $n - 1000 ) : '' ) );
		}
		if ( $n < 1000000 ) {
			return trim( self::terbilang( intdiv( $n, 1000 ) ) . ' ribu ' . ( $n % 1000 ? self::terbilang( $n % 1000 ) : '' ) );
		}
		if ( $n < 1000000000 ) {
			return trim( self::terbilang( intdiv( $n, 1000000 ) ) . ' juta ' . ( $n % 1000000 ? self::terbilang( $n % 1000000 ) : '' ) );
		}
		return trim( self::terbilang( intdiv( $n, 1000000000 ) ) . ' miliar ' . ( $n % 1000000000 ? self::terbilang( $n % 1000000000 ) : '' ) );
	}

	public static function roman_month( $m ) {
		$r = array( 1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII' );
		return $r[ (int) $m ] ?? '';
	}

	/* ---------- Private storage (signed PDFs, e-Meterai PDFs) ---------- */

	public static function storage_dir() {
		$up  = wp_upload_dir();
		$dir = trailingslashit( $up['basedir'] ) . 'kailo-pks-private';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			self::protect_storage_dir();
		}
		return $dir;
	}

	public static function protect_storage_dir() {
		$up  = wp_upload_dir();
		$dir = trailingslashit( $up['basedir'] ) . 'kailo-pks-private';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		if ( ! file_exists( $dir . '/.htaccess' ) ) {
			file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php // Silence.\n" ); // phpcs:ignore
		}
	}

	/** Validate a base64 PNG data URL from the signature pad. Returns raw PNG bytes or false. */
	public static function decode_signature( $data_url ) {
		if ( ! is_string( $data_url ) || 0 !== strpos( $data_url, 'data:image/png;base64,' ) ) {
			return false;
		}
		$raw = base64_decode( substr( $data_url, 22 ), true );
		if ( false === $raw || strlen( $raw ) < 200 || strlen( $raw ) > 600000 ) {
			return false;
		}
		if ( "\x89PNG" !== substr( $raw, 0, 4 ) ) {
			return false;
		}
		return $raw;
	}

	public static function png_data_url( $raw ) {
		return $raw ? 'data:image/png;base64,' . base64_encode( $raw ) : '';
	}
}
