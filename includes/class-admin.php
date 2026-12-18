<?php
defined( 'ABSPATH' ) || exit;

/**
 * Contract list, dashboard widget, notices and admin assets.
 */
class Kailo_PKS_Admin {

	public static function init() {
		$cpt = Kailo_PKS_Helpers::CPT;
		add_filter( "manage_{$cpt}_posts_columns", array( __CLASS__, 'columns' ) );
		add_action( "manage_{$cpt}_posts_custom_column", array( __CLASS__, 'column' ), 10, 2 );
		add_filter( "manage_edit-{$cpt}_sortable_columns", array( __CLASS__, 'sortable' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'query' ) );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'filters' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'dashboard' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'enter_title_here', function ( $t, $post ) {
			return Kailo_PKS_Helpers::CPT === $post->post_type ? 'Internal title, e.g. PKS Signora 2027' : $t;
		}, 10, 2 );
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || ( Kailo_PKS_Helpers::CPT !== $screen->post_type && 'dashboard' !== $screen->id ) ) {
			return;
		}
		wp_enqueue_style( 'kailo-pks-admin', KAILO_PKS_URL . 'assets/admin.css', array(), KAILO_PKS_VERSION );
		wp_enqueue_script( 'kailo-pks-sigpad', KAILO_PKS_URL . 'assets/signature-pad.js', array(), KAILO_PKS_VERSION, true );
		wp_enqueue_script( 'kailo-pks-admin', KAILO_PKS_URL . 'assets/admin.js', array( 'kailo-pks-sigpad' ), KAILO_PKS_VERSION, true );
	}

	public static function columns( $cols ) {
		return array(
			'cb'           => $cols['cb'],
			'title'        => 'Contract',
			'kpks_number'  => 'PKS number',
			'kpks_client'  => 'Client',
			'kpks_period'  => 'Period',
			'kpks_left'    => 'Validity',
			'kpks_status'  => 'Status',
		);
	}

	public static function column( $col, $id ) {
		switch ( $col ) {
			case 'kpks_number':
				echo esc_html( Kailo_PKS_Helpers::get( $id, 'contract_number', '—' ) );
				break;
			case 'kpks_client':
				echo esc_html( trim( Kailo_PKS_Helpers::get( $id, 'client_entity' ) . ' ' . Kailo_PKS_Helpers::get( $id, 'client_company', '—' ) ) );
				$pic = Kailo_PKS_Helpers::get( $id, 'client_pic_name' );
				if ( $pic ) {
					echo '<br><small>' . esc_html( $pic ) . ' · ' . esc_html( Kailo_PKS_Helpers::get( $id, 'client_phone' ) ) . '</small>';
				}
				break;
			case 'kpks_period':
				$s = Kailo_PKS_Helpers::get( $id, 'start_date' );
				$e = Kailo_PKS_Helpers::get( $id, 'end_date' );
				echo esc_html( $s ? Kailo_PKS_Helpers::date_id( $s ) : '—' ) . '<br>→ ' . esc_html( $e ? Kailo_PKS_Helpers::date_id( $e ) : '—' );
				break;
			case 'kpks_left':
				$v = Kailo_PKS_Helpers::validity( $id );
				echo '<span class="kpks-badge kpks-val-' . esc_attr( $v[0] ) . '">' . esc_html( $v[1] ) . '</span>';
				if ( null !== $v[3] && ! in_array( $v[0], array( 'cancelled' ), true ) ) {
					echo '<br><small>' . ( $v[3] >= 0 ? esc_html( $v[3] . ' days left' ) : esc_html( abs( $v[3] ) . ' days ago' ) ) . '</small>';
				}
				break;
			case 'kpks_status':
				$st = Kailo_PKS_Helpers::status( $id );
				$l  = Kailo_PKS_Helpers::statuses();
				echo '<span class="kpks-badge kpks-st-' . esc_attr( $st ) . '">' . esc_html( $l[ $st ] ?? $st ) . '</span>';
				break;
		}
	}

	public static function sortable( $cols ) {
		$cols['kpks_period'] = 'kpks_end';
		$cols['kpks_left']   = 'kpks_end';
		$cols['kpks_number'] = 'kpks_number';
		return $cols;
	}

	public static function query( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || Kailo_PKS_Helpers::CPT !== $q->get( 'post_type' ) ) {
			return;
		}
		$orderby = $q->get( 'orderby' );
		if ( 'kpks_end' === $orderby ) {
			$q->set( 'meta_key', '_kpks_end_date' );
			$q->set( 'orderby', 'meta_value' );
		} elseif ( 'kpks_number' === $orderby ) {
			$q->set( 'meta_key', '_kpks_contract_number' );
			$q->set( 'orderby', 'meta_value' );
		}
		$meta = array();
		if ( ! empty( $_GET['kpks_status'] ) ) { // phpcs:ignore
			$meta[] = array( 'key' => '_kpks_status', 'value' => sanitize_key( $_GET['kpks_status'] ) ); // phpcs:ignore
		}
		$validity = isset( $_GET['kpks_validity'] ) ? sanitize_key( $_GET['kpks_validity'] ) : ''; // phpcs:ignore
		$today    = Kailo_PKS_Helpers::today();
		$warn     = gmdate( 'Y-m-d', strtotime( $today . ' +' . (int) Kailo_PKS_Settings::get( 'warn_days', 30 ) . ' days' ) );
		if ( 'expiring' === $validity ) {
			$meta[] = array( 'key' => '_kpks_end_date', 'value' => array( $today, $warn ), 'compare' => 'BETWEEN', 'type' => 'DATE' );
			$meta[] = array( 'key' => '_kpks_status', 'value' => array( 'signed', 'final' ), 'compare' => 'IN' );
		} elseif ( 'expired' === $validity ) {
			$meta[] = array( 'key' => '_kpks_end_date', 'value' => $today, 'compare' => '<', 'type' => 'DATE' );
		} elseif ( 'active' === $validity ) {
			$meta[] = array( 'key' => '_kpks_end_date', 'value' => $today, 'compare' => '>=', 'type' => 'DATE' );
			$meta[] = array( 'key' => '_kpks_status', 'value' => array( 'signed', 'final' ), 'compare' => 'IN' );
		}
		if ( $meta ) {
			$q->set( 'meta_query', $meta );
		}
		if ( ! $q->get( 'post_status' ) ) {
			$q->set( 'post_status', array( 'private', 'publish', 'draft', 'pending' ) );
		}
	}

	public static function filters( $post_type ) {
		if ( Kailo_PKS_Helpers::CPT !== $post_type ) {
			return;
		}
		$cur = isset( $_GET['kpks_status'] ) ? sanitize_key( $_GET['kpks_status'] ) : ''; // phpcs:ignore
		echo '<select name="kpks_status"><option value="">All statuses</option>';
		foreach ( Kailo_PKS_Helpers::statuses() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
		$v = isset( $_GET['kpks_validity'] ) ? sanitize_key( $_GET['kpks_validity'] ) : ''; // phpcs:ignore
		echo '<select name="kpks_validity"><option value="">Any validity</option>';
		foreach ( array( 'active' => 'Active', 'expiring' => 'Expiring soon', 'expired' => 'Expired' ) as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $v, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
	}

	public static function row_actions( $actions, $post ) {
		if ( Kailo_PKS_Helpers::CPT === $post->post_type ) {
			unset( $actions['view'], $actions['inline hide-if-no-js'] );
			$actions['kpks_pdf'] = '<a target="_blank" href="' . esc_url( Kailo_PKS_Contract::action_url( $post->ID, 'pdf' ) ) . '">PDF</a>';
		}
		return $actions;
	}

	public static function notices() {
		if ( empty( $_GET['kpks_msg'] ) ) { // phpcs:ignore
			return;
		}
		$m   = sanitize_key( $_GET['kpks_msg'] ); // phpcs:ignore
		$map = array(
			'sent'        => array( 'success', 'Email sent to the client.' ),
			'send_failed' => array( 'error', 'Email could not be sent. Check the client email and that your site can send mail (SMTP plugin).' ),
			'signed'      => array( 'success', 'Signed as Kailo. Next: download the PDF, affix the e-Meterai, then upload the stamped PDF.' ),
			'sign_failed' => array( 'error', 'Could not sign. The client must sign first, and a Kailo signature must be saved in Settings.' ),
			'token'       => array( 'success', 'New client link generated.' ),
			'reopened'    => array( 'success', 'Client link reactivated.' ),
			'approved'    => array( 'success', 'Client change approved and applied.' ),
			'rejected'    => array( 'success', 'Client change request rejected.' ),
			'duplicated'  => array( 'success', 'New PKS created from the previous one (dates shifted to the next period). Review the terms, then send it.' ),
		);
		if ( isset( $map[ $m ] ) ) {
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $map[ $m ][0] ), esc_html( $map[ $m ][1] ) );
		}
	}

	public static function dashboard() {
		if ( current_user_can( 'edit_posts' ) ) {
			wp_add_dashboard_widget( 'kailo_pks_widget', 'Kailo PKS – contracts to watch', array( __CLASS__, 'widget' ) );
		}
	}

	public static function widget() {
		$ids = get_posts( array(
			'post_type'      => Kailo_PKS_Helpers::CPT,
			'post_status'    => 'any',
			'posts_per_page' => 200,
			'fields'         => 'ids',
		) );
		$rows = array( 'expiring' => array(), 'expired' => array(), 'waiting' => array() );
		foreach ( $ids as $id ) {
			$v  = Kailo_PKS_Helpers::validity( $id );
			$st = Kailo_PKS_Helpers::status( $id );
			if ( 'expiring' === $v[0] ) {
				$rows['expiring'][] = $id;
			} elseif ( 'expired' === $v[0] && $v[3] > -60 && in_array( $st, array( 'signed', 'final' ), true ) ) {
				$rows['expired'][] = $id;
			} elseif ( in_array( $st, array( 'sent', 'client_filled', 'client_signed', 'signed' ), true ) ) {
				$rows['waiting'][] = $id;
			}
		}
		$titles = array(
			'expiring' => 'Expiring soon',
			'expired'  => 'Expired in the last 60 days',
			'waiting'  => 'Waiting for action',
		);
		$any = false;
		foreach ( $rows as $k => $list ) {
			if ( ! $list ) {
				continue;
			}
			$any = true;
			echo '<h4>' . esc_html( $titles[ $k ] ) . ' (' . count( $list ) . ')</h4><ul>';
			foreach ( array_slice( $list, 0, 10 ) as $id ) {
				$v  = Kailo_PKS_Helpers::validity( $id );
				$st = Kailo_PKS_Helpers::statuses()[ Kailo_PKS_Helpers::status( $id ) ] ?? '';
				$extra = 'waiting' === $k ? $st : ( $v[3] >= 0 ? $v[3] . ' days left' : abs( $v[3] ) . ' days ago' );
				echo '<li><a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( Kailo_PKS_Helpers::get( $id, 'client_company', get_the_title( $id ) ) ) . '</a> — ' . esc_html( $extra ) . '</li>';
			}
			echo '</ul>';
		}
		if ( ! $any ) {
			echo '<p>All contracts are fine. 👍</p>';
		}
	}
}
