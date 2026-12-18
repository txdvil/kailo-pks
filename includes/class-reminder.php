<?php
defined( 'ABSPATH' ) || exit;

/**
 * Daily check of contract validity + email reminders.
 */
class Kailo_PKS_Reminder {

	public static function init() {
		add_action( 'kailo_pks_daily', array( __CLASS__, 'run' ) );
		// Self-heal the schedule (e.g. after migrating the site).
		add_action( 'admin_init', function () {
			if ( ! wp_next_scheduled( 'kailo_pks_daily' ) ) {
				wp_schedule_event( strtotime( 'tomorrow 08:00' ), 'daily', 'kailo_pks_daily' );
			}
		} );
	}

	public static function thresholds() {
		$t = array_filter( array_map( 'absint', explode( ',', (string) Kailo_PKS_Settings::get( 'reminder_days' ) ) ) );
		rsort( $t );
		return array_values( array_unique( $t ) );
	}

	public static function run() {
		$ids = get_posts( array(
			'post_type'      => Kailo_PKS_Helpers::CPT,
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array( 'key' => '_kpks_status', 'value' => array( 'signed', 'final' ), 'compare' => 'IN' ),
			),
		) );
		$digest = array();
		foreach ( $ids as $id ) {
			$left = Kailo_PKS_Helpers::days_until( Kailo_PKS_Helpers::get( $id, 'end_date' ) );
			if ( null === $left ) {
				continue;
			}
			$sent = get_post_meta( $id, '_kpks_reminded', true );
			$sent = is_array( $sent ) ? $sent : array();

			if ( $left < 0 ) {
				if ( empty( $sent['expired'] ) ) {
					$sent['expired'] = current_time( 'mysql' );
					update_post_meta( $id, '_kpks_reminded', $sent );
					$digest[] = array( $id, $left );
					Kailo_PKS_Helpers::log( $id, 'Contract expired', 'system' );
					self::email_client( $id, $left );
				}
				continue;
			}
			$due = array();
			foreach ( self::thresholds() as $t ) {
				if ( $left <= $t && empty( $sent[ $t ] ) ) {
					$due[] = $t;
				}
			}
			if ( ! $due ) {
				continue;
			}
			foreach ( $due as $t ) {
				$sent[ $t ] = current_time( 'mysql' );
			}
			update_post_meta( $id, '_kpks_reminded', $sent );
			$digest[] = array( $id, $left );
			Kailo_PKS_Helpers::log( $id, 'Expiry reminder sent (' . $left . ' days left)', 'system' );
			self::email_client( $id, $left );
		}
		if ( $digest ) {
			self::email_kailo( $digest );
		}
	}

	private static function email_kailo( $digest ) {
		$to = array_filter( array_map( 'trim', explode( ',', (string) Kailo_PKS_Settings::get( 'notify_emails' ) ) ), 'is_email' );
		if ( ! $to ) {
			return;
		}
		$rows = '';
		foreach ( $digest as $d ) {
			list( $id, $left ) = $d;
			$rows .= '<tr><td style="padding:4px 8px;border-bottom:1px solid #eee"><a href="' . esc_url( admin_url( 'post.php?post=' . $id . '&action=edit' ) ) . '">' . esc_html( Kailo_PKS_Helpers::get( $id, 'client_company' ) ) . '</a></td>'
				. '<td style="padding:4px 8px;border-bottom:1px solid #eee">' . esc_html( Kailo_PKS_Helpers::get( $id, 'contract_number' ) ) . '</td>'
				. '<td style="padding:4px 8px;border-bottom:1px solid #eee">' . esc_html( Kailo_PKS_Helpers::date_id( Kailo_PKS_Helpers::get( $id, 'end_date' ) ) ) . '</td>'
				. '<td style="padding:4px 8px;border-bottom:1px solid #eee"><strong>' . ( $left < 0 ? 'BERAKHIR' : esc_html( $left . ' hari lagi' ) ) . '</strong></td></tr>';
		}
		Kailo_PKS_Contract::mail( $to, '[Kailo PKS] Kontrak yang perlu diperhatikan (' . count( $digest ) . ')',
			'<p>Kontrak berikut akan/sudah berakhir:</p><table style="border-collapse:collapse;font-size:13px">' . $rows . '</table>'
			. '<p>Gunakan tombol <em>Duplicate as new PKS / renewal</em> di halaman kontrak untuk membuat PKS perpanjangan.</p>' );
	}

	private static function email_client( $id, $left ) {
		if ( ! Kailo_PKS_Settings::get( 'remind_client' ) ) {
			return;
		}
		$to = Kailo_PKS_Helpers::get( $id, 'client_email' );
		if ( ! is_email( $to ) ) {
			return;
		}
		$s   = Kailo_PKS_Settings::all();
		$end = Kailo_PKS_Helpers::date_id( Kailo_PKS_Helpers::get( $id, 'end_date' ) );
		$subject = $left < 0
			? 'PKS dengan ' . $s['kailo_name'] . ' telah berakhir'
			: 'Pengingat: PKS dengan ' . $s['kailo_name'] . ' berakhir ' . $end;
		$text = $left < 0
			? 'PKS nomor <strong>' . esc_html( Kailo_PKS_Helpers::get( $id, 'contract_number' ) ) . '</strong> telah berakhir pada ' . esc_html( $end ) . '.'
			: 'PKS nomor <strong>' . esc_html( Kailo_PKS_Helpers::get( $id, 'contract_number' ) ) . '</strong> akan berakhir pada <strong>' . esc_html( $end ) . '</strong> (' . (int) $left . ' hari lagi).';
		Kailo_PKS_Contract::mail( $to, $subject,
			'<p>Yth. ' . esc_html( Kailo_PKS_Helpers::get( $id, 'client_pic_name' ) ?: 'Bapak/Ibu' ) . ',</p><p>' . $text . '</p>'
			. '<p>Untuk perpanjangan, silakan balas email ini atau hubungi kami' . ( $s['kailo_phone'] ? ' di ' . esc_html( $s['kailo_phone'] ) : '' ) . '.</p>'
			. '<p><a href="' . esc_url( Kailo_PKS_Helpers::portal_url( $id ) ) . '">Lihat PKS</a></p>' );
	}
}
