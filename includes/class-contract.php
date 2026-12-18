<?php
defined( 'ABSPATH' ) || exit;

/**
 * Contract post type, edit screen and Kailo-side actions.
 */
class Kailo_PKS_Contract {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . Kailo_PKS_Helpers::CPT, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'post_edit_form_tag', array( __CLASS__, 'form_enctype' ) );
		add_action( 'admin_post_kailo_pks_action', array( __CLASS__, 'handle_action' ) );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'force_private' ), 10, 2 );
	}

	public static function register_post_type() {
		register_post_type( Kailo_PKS_Helpers::CPT, array(
			'labels'          => array(
				'name'          => 'PKS Contracts',
				'singular_name' => 'PKS Contract',
				'add_new'       => 'New PKS',
				'add_new_item'  => 'New PKS Contract',
				'edit_item'     => 'Edit PKS Contract',
				'search_items'  => 'Search contracts',
				'menu_name'     => 'Kailo PKS',
				'all_items'     => 'All contracts',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-media-document',
			'menu_position'   => 26,
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'map_meta_cap'    => true,
			'show_in_rest'    => false,
		) );
	}

	/** Contracts are never publicly viewable as posts. */
	public static function force_private( $data, $postarr ) {
		if ( Kailo_PKS_Helpers::CPT === $data['post_type'] && 'publish' === $data['post_status'] ) {
			$data['post_status'] = 'private';
		}
		return $data;
	}

	public static function form_enctype( $post ) {
		if ( Kailo_PKS_Helpers::CPT === $post->post_type ) {
			echo ' enctype="multipart/form-data"';
		}
	}

	public static function meta_boxes() {
		$cpt = Kailo_PKS_Helpers::CPT;
		add_meta_box( 'kpks_status', 'Status & signing', array( __CLASS__, 'box_status' ), $cpt, 'side', 'high' );
		add_meta_box( 'kpks_contract', 'Contract terms (filled by Kailo)', array( __CLASS__, 'box_contract' ), $cpt, 'normal', 'high' );
		add_meta_box( 'kpks_client', 'Client data (client can fill/update via portal)', array( __CLASS__, 'box_client' ), $cpt, 'normal', 'high' );
		add_meta_box( 'kpks_preview', 'Preview', array( __CLASS__, 'box_preview' ), $cpt, 'normal', 'default' );
		add_meta_box( 'kpks_log', 'Audit trail', array( __CLASS__, 'box_log' ), $cpt, 'normal', 'low' );
	}

	private static function locked( $post_id ) {
		return in_array( Kailo_PKS_Helpers::status( $post_id ), array( 'client_signed', 'signed', 'final' ), true );
	}

	/** One labelled field (label above input) for the grid layout. */
	private static function field( $key, $label, $type, $val, $dis = '', $hint = '', $extra = '' ) {
		$id = 'kpks_' . $key;
		$h  = '<div class="kpks-f kpks-f-' . esc_attr( $type ) . '">';
		if ( 'checkbox' !== $type ) {
			$h .= '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		}
		switch ( $type ) {
			case 'checkbox':
				$h .= '<span class="kpks-f-label">' . esc_html( $label ) . '</span><label class="kpks-check"><input type="checkbox" id="' . esc_attr( $id ) . '" name="kpks[' . esc_attr( $key ) . ']" value="1" ' . checked( $val, 1, false ) . $dis . '> ' . esc_html( $hint ) . '</label>';
				$hint = '';
				break;
			case 'textarea':
				$h .= '<textarea id="' . esc_attr( $id ) . '" name="kpks[' . esc_attr( $key ) . ']" rows="2"' . $dis . '>' . esc_textarea( $val ) . '</textarea>';
				break;
			case 'select':
				$h .= '<select id="' . esc_attr( $id ) . '" name="kpks[' . esc_attr( $key ) . ']"' . $dis . '><option value="">— choose —</option>';
				foreach ( Kailo_PKS_Helpers::entity_options() as $o ) {
					$h .= '<option ' . selected( $val, $o, false ) . '>' . esc_html( $o ) . '</option>';
				}
				$h .= '</select>';
				break;
			case 'number':
				$h .= '<input type="number" min="0" id="' . esc_attr( $id ) . '" name="kpks[' . esc_attr( $key ) . ']" value="' . esc_attr( $val ) . '"' . $dis . $extra . '>';
				break;
			case 'date':
			case 'email':
				$h .= '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="kpks[' . esc_attr( $key ) . ']" value="' . esc_attr( $val ) . '"' . $dis . $extra . '>';
				break;
			default:
				$h .= '<input type="text" id="' . esc_attr( $id ) . '" name="kpks[' . esc_attr( $key ) . ']" value="' . esc_attr( $val ) . '"' . $dis . $extra . '>';
		}
		if ( $hint ) {
			$h .= '<p class="kpks-hint">' . $hint . '</p>';
		}
		return $h . '</div>';
	}

	private static function editor( $key, $val, $locked, $rows ) {
		if ( $locked ) {
			echo '<div class="kpks-readonly">' . ( '' !== trim( (string) $val ) ? wp_kses_post( wpautop( $val ) ) : '<em>—</em>' ) . '</div>';
			return;
		}
		wp_editor( $val, 'kpks_' . $key, array(
			'textarea_name' => 'kpks[' . $key . ']',
			'textarea_rows' => $rows,
			'media_buttons' => false,
			'teeny'         => false,
			'quicktags'     => true,
		) );
	}

	public static function box_contract( $post ) {
		wp_nonce_field( 'kpks_save', 'kpks_nonce' );
		$id     = $post->ID;
		$locked = self::locked( $id );
		$dis    = $locked ? ' disabled' : '';
		$g      = function ( $k, $d = '' ) use ( $id ) {
			$v = Kailo_PKS_Helpers::get( $id, $k );
			return '' === (string) $v ? $d : $v;
		};
		if ( $locked ) {
			echo '<div class="notice notice-warning inline"><p>The client has signed. Terms are frozen in the signed document. To change terms, create an addendum or a new PKS (use “Duplicate as new PKS”).</p></div>';
		}
		$next_code = Kailo_PKS_Settings::get( 'client_code_prefix' ) . str_pad( (string) Kailo_PKS_Settings::get( 'next_client_seq' ), 3, '0', STR_PAD_LEFT );
		$notice    = (int) $g( 'notice_days', 90 );
		$fees      = $g( 'fees' );
		if ( '' === $fees && ! Kailo_PKS_Helpers::get( $id, 'token' ) ) {
			$fees = Kailo_PKS_Settings::get( 'default_fees' );
		}

		echo '<div class="kpks-box">';

		echo '<div class="kpks-sec"><h3 class="kpks-sec-title"><span>1</span> Number & dates</h3><div class="kpks-fields">';
		echo self::field( 'client_code', 'Client code', 'text', $g( 'client_code' ), $dis, 'Existing client: type its code (Signora <code>C001</code>, Ladyxara <code>C002</code>). New client: leave empty → <code>' . esc_html( $next_code ) . '</code>.', ' placeholder="auto: ' . esc_attr( $next_code ) . '"' ); // phpcs:ignore
		echo self::field( 'contract_number', 'PKS number', 'text', $g( 'contract_number' ), $dis, $g( 'contract_number' ) ? '' : 'Leave empty: generated on save.', ' placeholder="auto"' ); // phpcs:ignore
		echo self::field( 'contract_date', 'Agreement date', 'date', $g( 'contract_date', Kailo_PKS_Helpers::today() ), $dis ); // phpcs:ignore
		echo self::field( 'start_date', 'Start date', 'date', $g( 'start_date' ), $dis ); // phpcs:ignore
		$quick = '<span class="kpks-quick-end">Quick: ';
		foreach ( array( 6, 12, 24 ) as $m ) {
			$quick .= '<button type="button" class="button button-small" data-months="' . esc_attr( $m ) . '"' . $dis . '>' . esc_html( $m ) . ' months</button> ';
		}
		$quick .= '</span>';
		echo self::field( 'end_date', 'End date', 'date', $g( 'end_date' ), $dis, $quick ); // phpcs:ignore
		echo self::field( 'auto_renew', 'Renewal', 'checkbox', $g( 'auto_renew' ), $dis, 'Renew automatically' ); // phpcs:ignore
		echo self::field( 'notice_days', 'Non-renewal notice (days)', 'number', $notice, $dis, '<span class="kpks-notice-text"></span>' ); // phpcs:ignore
		echo self::field( 'payment_days', 'Invoice payment term (working days)', 'number', $g( 'payment_days', 7 ), $dis, 'Used in Pasal 6 and Lampiran I.' ); // phpcs:ignore
		echo '</div></div>';

		echo '<div class="kpks-sec"><h3 class="kpks-sec-title"><span>2</span> Commercial terms – Lampiran I</h3>';
		echo '<p class="kpks-hint">Pre-filled from Settings → PKS Template. Change the rates for this client here. <code>{{tanggal_mulai}}</code>, <code>{{tanggal_berakhir}}</code> and <code>{{top_hari}}</code> are filled in automatically.</p>';
		self::editor( 'fees', $fees, $locked, 16 );
		echo '</div>';

		echo '<div class="kpks-sec"><h3 class="kpks-sec-title"><span>3</span> Special terms <small>(optional)</small></h3>';
		echo '<p class="kpks-hint">Shown under Lampiran I with the heading “Ketentuan Khusus”. Leave empty if there are none.</p>';
		self::editor( 'special_terms', $g( 'special_terms' ), $locked, 5 );
		echo '</div>';

		$adv_open = ( '' !== trim( (string) $g( 'service_scope' ) ) || '' !== trim( (string) $g( 'payment_terms' ) ) ) ? ' open' : '';
		echo '<details class="kpks-sec kpks-adv"' . $adv_open . '><summary>Advanced: extra notes for custom templates</summary>';
		echo '<p class="kpks-hint">Only needed if your template uses <code>{{ruang_lingkup}}</code> or <code>{{ketentuan_pembayaran}}</code>. The default template does not.</p>';
		echo '<h4>Extra scope notes</h4>';
		self::editor( 'service_scope', $g( 'service_scope' ), $locked, 4 );
		echo '<h4>Extra payment notes</h4>';
		self::editor( 'payment_terms', $g( 'payment_terms' ), $locked, 4 );
		echo '</details>';

		echo '</div>';
	}

	public static function box_client( $post ) {
		$id       = $post->ID;
		$locked   = self::locked( $id );
		$fields   = Kailo_PKS_Helpers::client_fields();
		$changes  = get_post_meta( $id, '_kpks_post_sign_changes', true );
		$pending = self::pending_changes( $id );
		if ( $pending ) {
			echo '<div class="kpks-pending"><h4>⚠ Change request from client – waiting for your approval</h4>';
			echo '<p class="description">Verify with the client by phone/WhatsApp using the <strong>old</strong> number before approving – especially bank account changes.</p>';
			echo '<table class="widefat striped"><thead><tr><th>Field</th><th>Current</th><th>Requested</th><th>Requested at</th><th>IP</th><th></th></tr></thead><tbody>';
			foreach ( $pending as $key => $req ) {
				echo '<tr><td>' . esc_html( $fields[ $key ][0] ?? $key ) . '</td><td>' . esc_html( $req['old'] ) . '</td><td><strong>' . esc_html( $req['new'] ) . '</strong></td><td>' . esc_html( $req['time'] ) . '</td><td>' . esc_html( $req['ip'] ) . '</td><td>'
					. '<a class="button button-small" href="' . esc_url( self::action_url( $id, 'approve_change' ) . '&field=' . rawurlencode( $key ) ) . '">Approve</a> '
					. '<a class="button button-small kpks-danger" href="' . esc_url( self::action_url( $id, 'reject_change' ) . '&field=' . rawurlencode( $key ) ) . '">Reject</a></td></tr>';
			}
			echo '</tbody></table><p><a class="button button-primary" href="' . esc_url( self::action_url( $id, 'approve_change' ) ) . '">Approve all</a> <a class="button kpks-danger" href="' . esc_url( self::action_url( $id, 'reject_change' ) ) . '">Reject all</a></p></div>';
		}
		if ( Kailo_PKS_Helpers::get( $id, 'email_set_by_client' ) ) {
			echo '<div class="notice notice-warning inline"><p><strong>The client email was entered via the portal link, not by Kailo.</strong> The signing code (OTP) goes to this address. Confirm it really belongs to the client before you countersign.</p></div>';
		}
		if ( $locked ) {
			echo '<p class="kpks-hint">Legal identity fields are frozen after signing. The address can still be updated by the client (logged). Changes to email, phone and bank account requested by the client need your approval. Changes you make here apply directly and are logged; they do not alter the signed document.</p>';
		} else {
			echo '<p class="kpks-hint">You can fill in what you already know; the client completes the rest via the portal link. <strong>Fill in the client email yourself</strong> before sharing the link: once set, the client cannot change it (the signing code is sent there). * = required before the client can sign.</p>';
		}
		$groups = array(
			'Business'                 => array( 'client_entity', 'client_company', 'client_npwp', 'client_nib', 'client_address' ),
			'Signatory'                => array( 'client_pic_name', 'client_pic_title', 'client_id_number' ),
			'Contact (for notices & signing code)' => array( 'client_phone', 'client_email' ),
			'Bank account (optional)'  => array( 'client_bank_name', 'client_bank_account', 'client_bank_holder' ),
		);
		$n = 0;
		echo '<div class="kpks-box">';
		foreach ( $groups as $title => $keys ) {
			echo '<div class="kpks-sec"><h3 class="kpks-sec-title"><span>' . esc_html( chr( 65 + $n++ ) ) . '</span> ' . esc_html( $title ) . '</h3><div class="kpks-fields">';
			foreach ( $keys as $key ) {
				list( $label, $type, $required, $editable_after ) = $fields[ $key ];
				$dis   = ( $locked && ! $editable_after ) ? ' disabled' : '';
				$label = preg_replace( '/\s*\(.*\)$/', '', $label ) . ( $required ? ' *' : '' );
				$hint  = '';
				if ( 'client_entity' === $key ) {
					$hint = 'Perorangan = individual brand owner (like Ladyxara).';
				} elseif ( 'client_pic_title' === $key ) {
					$hint = 'e.g. Pemilik, Direktur';
				} elseif ( 'client_address' === $key ) {
					$hint = '';
				}
				$html = self::field( $key, $label, 'tel' === $type ? 'text' : $type, Kailo_PKS_Helpers::get( $id, $key ), $dis, $hint );
				if ( 'client_address' === $key ) {
					$html = str_replace( 'class="kpks-f ', 'class="kpks-f kpks-wide ', $html );
				}
				echo $html; // phpcs:ignore
			}
			echo '</div></div>';
		}
		echo '</div>';
		if ( is_array( $changes ) && $changes ) {
			echo '<h4>Data changes after signing</h4><table class="widefat striped"><thead><tr><th>Time</th><th>Field</th><th>Old</th><th>New</th><th>By</th></tr></thead><tbody>';
			foreach ( array_reverse( $changes ) as $c ) {
				echo '<tr><td>' . esc_html( $c['time'] ) . '</td><td>' . esc_html( $fields[ $c['field'] ][0] ?? $c['field'] ) . '</td><td>' . esc_html( $c['old'] ) . '</td><td>' . esc_html( $c['new'] ) . '</td><td>' . esc_html( $c['by'] ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
	}

	public static function box_preview( $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>Save the contract first to see the preview.</p>';
			return;
		}
		$id = $post->ID;
		echo '<p>';
		echo '<a class="button" target="_blank" href="' . esc_url( self::action_url( $id, 'pdf' ) ) . '">Download PDF (current)</a> ';
		echo '<a class="button" target="_blank" href="' . esc_url( Kailo_PKS_Helpers::portal_url( $id ) ) . '">Open client portal</a>';
		echo '</p>';
		echo '<div class="kpks-preview-frame"><style>' . Kailo_PKS_Template::css() . '</style>' . str_replace( '<div class="kpks-doc">', '<div class="kpks-doc">' . Kailo_PKS_Template::web_letterhead(), Kailo_PKS_Template::document( $id, true ) ) . '</div>'; // phpcs:ignore
	}

	public static function box_log( $post ) {
		$log = get_post_meta( $post->ID, '_kpks_log', true );
		$hash = Kailo_PKS_Helpers::get( $post->ID, 'doc_hash' );
		if ( $hash ) {
			echo '<p><strong>Signed document hash (SHA-256):</strong> <code>' . esc_html( $hash ) . '</code></p>';
		}
		if ( ! is_array( $log ) || ! $log ) {
			echo '<p>No activity yet.</p>';
			return;
		}
		echo '<table class="widefat striped kpks-log"><thead><tr><th>Time</th><th>Actor</th><th>IP</th><th>Event</th></tr></thead><tbody>';
		foreach ( array_reverse( $log ) as $row ) {
			echo '<tr><td>' . esc_html( $row['time'] ) . '</td><td>' . esc_html( $row['actor'] ) . '</td><td>' . esc_html( $row['ip'] ) . '</td><td>' . esc_html( $row['msg'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	public static function box_status( $post ) {
		$id = $post->ID;
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>Fill in the terms and save. Then you can send the signing link to the client.</p>';
			return;
		}
		$status   = Kailo_PKS_Helpers::status( $id );
		$statuses = Kailo_PKS_Helpers::statuses();
		$val      = Kailo_PKS_Helpers::validity( $id );
		$link     = Kailo_PKS_Helpers::portal_url( $id );
		$settings = Kailo_PKS_Settings::all();
		?>
		<p><strong>Status:</strong> <span class="kpks-badge kpks-st-<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $statuses[ $status ] ?? $status ); ?></span></p>
		<p><strong>Validity:</strong> <span class="kpks-badge kpks-val-<?php echo esc_attr( $val[0] ); ?>"><?php echo esc_html( $val[1] ); ?></span>
			<?php if ( null !== $val[3] && 'cancelled' !== $val[0] ) : ?>
				<br><small><?php echo $val[3] >= 0 ? esc_html( $val[3] . ' days left' ) : esc_html( abs( $val[3] ) . ' days ago' ); ?></small>
			<?php endif; ?>
		</p>
		<hr>
		<?php
		$exp = Kailo_PKS_Portal::link_expires_at( $id );
		if ( ! Kailo_PKS_Helpers::get( $id, 'client_email' ) && ! in_array( $status, array( 'final', 'cancelled' ), true ) ) {
			echo '<p class="kpks-warn">⚠ Fill in the client email before sharing the link.</p>';
		}
		if ( self::pending_changes( $id ) ) {
			echo '<p class="kpks-warn">⚠ Client change request waiting for approval (see Client data).</p>';
		}
		?>
		<p><strong>Client link</strong>
			<?php if ( $exp && Kailo_PKS_Portal::link_expired( $id ) ) : ?>
				<br><span class="kpks-badge kpks-val-expired">Link expired <?php echo esc_html( mysql2date( 'd-m-Y', $exp ) ); ?></span>
				<a class="button button-small" href="<?php echo esc_url( self::action_url( $id, 'reopen_link' ) ); ?>">Reactivate</a>
			<?php elseif ( $exp ) : ?>
				<br><small>Link expires <?php echo esc_html( mysql2date( 'd-m-Y', $exp ) ); ?></small>
			<?php endif; ?>
			<br>
			<input type="text" class="widefat kpks-copy" readonly value="<?php echo esc_attr( $link ); ?>" onclick="this.select()">
			<button type="button" class="button button-small kpks-copy-btn" data-copy="<?php echo esc_attr( $link ); ?>">Copy</button>
			<a class="button button-small" target="_blank" href="<?php echo esc_url( 'https://wa.me/' . preg_replace( '/\D/', '', preg_replace( '/^0/', '62', (string) Kailo_PKS_Helpers::get( $id, 'client_phone' ) ) ) . '?text=' . rawurlencode( "Halo, berikut tautan Perjanjian Kerja Sama dengan {$settings['kailo_name']}. Silakan periksa, lengkapi data, dan tanda tangani:\n{$link}" ) ); ?>">WhatsApp</a>
		</p>
		<?php
		$actions = array();
		if ( in_array( $status, array( 'draft', 'sent', 'client_filled' ), true ) ) {
			$actions['send'] = Kailo_PKS_Helpers::get( $id, 'client_email' ) ? 'Email link to client' : '';
		}
		if ( 'client_signed' === $status ) {
			echo '<hr><p><strong>Sign as Kailo</strong></p>';
			if ( $settings['kailo_signature'] ) {
				echo '<p><img class="kpks-sig-preview" src="' . esc_attr( $settings['kailo_signature'] ) . '" alt=""></p>';
				echo '<p><a class="button button-primary" href="' . esc_url( self::action_url( $id, 'kailo_sign_saved' ) ) . '">Sign with saved signature</a></p><p><small>or draw below:</small></p>';
			}
			?>
			<div class="kpks-sigpad-wrap">
				<canvas class="kpks-sigpad" width="260" height="120"></canvas>
				<button type="button" class="button button-small kpks-sig-clear">Clear</button>
				<input type="hidden" name="kpks_kailo_signature" value="">
				<p><button type="submit" class="button" name="kpks_do" value="kailo_sign_drawn">Sign with drawn signature</button></p>
			</div>
			<?php
		}
		if ( in_array( $status, array( 'signed', 'final' ), true ) ) {
			echo '<hr><p><strong>e-Meterai</strong></p>';
			$stamped = Kailo_PKS_Helpers::get( $id, 'stamped_file' );
			if ( 'signed' === $status ) {
				echo '<ol class="kpks-steps">';
				echo '<li><a href="' . esc_url( self::action_url( $id, 'pdf' ) ) . '" target="_blank">Download signed PDF</a></li>';
				echo '<li>Affix e-Meterai on the box at <a href="' . esc_url( $settings['meterai_url'] ) . '" target="_blank" rel="noopener">official distributor</a></li>';
				echo '<li>Upload the stamped PDF here:</li></ol>';
			}
			if ( $stamped ) {
				echo '<p>✅ Stamped PDF uploaded ' . esc_html( Kailo_PKS_Helpers::get( $id, 'stamped_at' ) ) . '<br><a href="' . esc_url( self::action_url( $id, 'stamped' ) ) . '" target="_blank">Download final PDF</a></p>';
				echo '<p><small>Replace file:</small></p>';
			}
			echo '<input type="file" name="kpks_stamped_pdf" accept="application/pdf">';
			echo '<p><button type="submit" class="button button-primary" name="kpks_do" value="upload_stamped">Upload stamped PDF</button></p>';
		}
		echo '<hr><p class="kpks-actions">';
		if ( ! empty( $actions['send'] ) ) {
			echo '<a class="button button-primary" href="' . esc_url( self::action_url( $id, 'send' ) ) . '">' . esc_html( $actions['send'] ) . '</a> ';
		}
		if ( 'final' === $status || 'signed' === $status ) {
			echo '<a class="button" href="' . esc_url( self::action_url( $id, 'notify_final' ) ) . '">Email final PKS to client</a> ';
		}
		echo '<a class="button" href="' . esc_url( self::action_url( $id, 'duplicate' ) ) . '">Duplicate as new PKS / renewal</a> ';
		echo '<a class="button" href="' . esc_url( self::action_url( $id, 'new_token' ) ) . '" onclick="return confirm(\'The old link will stop working. Continue?\')">New link</a> ';
		if ( 'cancelled' !== $status ) {
			echo '<a class="button kpks-danger" href="' . esc_url( self::action_url( $id, 'cancel' ) ) . '" onclick="return confirm(\'Cancel this PKS?\')">Cancel PKS</a>';
		}
		if ( in_array( $status, array( 'client_signed', 'cancelled' ), true ) ) {
			echo ' <a class="button kpks-danger" href="' . esc_url( self::action_url( $id, 'reset' ) ) . '" onclick="return confirm(\'Remove signatures and return to draft? The client must sign again.\')">Reset to draft</a>';
		}
		echo '</p>';
	}

	public static function action_url( $id, $do ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=kailo_pks_action&id=' . (int) $id . '&do=' . $do ), 'kpks_action_' . $id );
	}

	/* ---------------- Saving ---------------- */

	public static function save( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['kpks_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kpks_nonce'] ) ), 'kpks_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in     = isset( $_POST['kpks'] ) ? (array) wp_unslash( $_POST['kpks'] ) : array(); // phpcs:ignore
		$locked = self::locked( $post_id );

		if ( ! Kailo_PKS_Helpers::get( $post_id, 'token' ) ) {
			Kailo_PKS_Helpers::set( $post_id, 'token', Kailo_PKS_Helpers::new_token() );
			Kailo_PKS_Helpers::set( $post_id, 'status', 'draft' );
			Kailo_PKS_Helpers::log( $post_id, 'Contract created' );
		}

		if ( ! $locked ) {
			foreach ( Kailo_PKS_Helpers::contract_fields() as $key => $f ) {
				$type = $f[1];
				if ( 'checkbox' === $type ) {
					Kailo_PKS_Helpers::set( $post_id, $key, empty( $in[ $key ] ) ? 0 : 1 );
					continue;
				}
				if ( ! array_key_exists( $key, $in ) ) {
					continue;
				}
				$v = $in[ $key ];
				if ( 'textarea' === $type ) {
					$v = wp_kses_post( $v );
				} elseif ( 'date' === $type ) {
					$v = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
				} elseif ( 'number' === $type ) {
					$v = absint( $v );
				} else {
					$v = sanitize_text_field( $v );
				}
				Kailo_PKS_Helpers::set( $post_id, $key, $v );
			}
		}

		self::save_client_fields( $post_id, $in, $locked, 'admin:' . wp_get_current_user()->user_login );

		if ( ! $locked ) {
			$pattern = (string) Kailo_PKS_Settings::get( 'number_pattern' );
			if ( false !== strpos( $pattern, '{client_code}' ) && ! Kailo_PKS_Helpers::get( $post_id, 'client_code' ) ) {
				Kailo_PKS_Helpers::set( $post_id, 'client_code', self::code_for_company( Kailo_PKS_Helpers::get( $post_id, 'client_company' ), $post_id ) );
			}
			if ( ! Kailo_PKS_Helpers::get( $post_id, 'contract_number' ) ) {
				Kailo_PKS_Helpers::set( $post_id, 'contract_number', self::unique_number( Kailo_PKS_Settings::next_number( Kailo_PKS_Helpers::get( $post_id, 'contract_date' ), Kailo_PKS_Helpers::get( $post_id, 'client_code' ) ), $post_id ) );
			}
		}

		// Keep the post title meaningful.
		$company = Kailo_PKS_Helpers::get( $post_id, 'client_company' );
		if ( $company && ( '' === $post->post_title || 'Auto Draft' === $post->post_title ) ) {
			remove_action( 'save_post_' . Kailo_PKS_Helpers::CPT, array( __CLASS__, 'save' ), 10 );
			wp_update_post( array( 'ID' => $post_id, 'post_title' => 'PKS ' . $company ) );
			add_action( 'save_post_' . Kailo_PKS_Helpers::CPT, array( __CLASS__, 'save' ), 10, 2 );
		}

		// Kailo sign / upload buttons submitted with the edit form.
		$do = isset( $_POST['kpks_do'] ) ? sanitize_key( $_POST['kpks_do'] ) : '';
		if ( 'kailo_sign_drawn' === $do ) {
			$raw = Kailo_PKS_Helpers::decode_signature( wp_unslash( $_POST['kpks_kailo_signature'] ?? '' ) ); // phpcs:ignore
			if ( $raw ) {
				self::kailo_sign( $post_id, Kailo_PKS_Helpers::png_data_url( $raw ) );
			}
		} elseif ( 'upload_stamped' === $do && ! empty( $_FILES['kpks_stamped_pdf']['tmp_name'] ) ) {
			self::store_stamped( $post_id, $_FILES['kpks_stamped_pdf'] ); // phpcs:ignore
		}
	}

	/**
	 * Save client fields from admin or portal. Before signing: everything.
	 * After signing: only contact fields; changes are recorded.
	 * @return array changed field keys
	 */
	public static function save_client_fields( $post_id, $in, $locked, $by ) {
		$changed   = array();
		$is_client = ( 'client' === $by );
		$history   = get_post_meta( $post_id, '_kpks_post_sign_changes', true );
		$history   = is_array( $history ) ? $history : array();
		$pending   = self::pending_changes( $post_id );
		$queued    = array();
		foreach ( Kailo_PKS_Helpers::client_fields() as $key => $f ) {
			list( , $type, , $editable_after ) = $f;
			if ( ! array_key_exists( $key, $in ) || ( $locked && ! $editable_after ) ) {
				continue;
			}
			// The client can never change an email that is already set: the OTP goes there.
			if ( $is_client && 'client_email' === $key && '' !== (string) Kailo_PKS_Helpers::get( $post_id, 'client_email' ) ) {
				continue;
			}
			$v = $in[ $key ];
			if ( 'textarea' === $type ) {
				$v = sanitize_textarea_field( $v );
			} elseif ( 'email' === $type ) {
				$v = sanitize_email( $v );
			} elseif ( 'select' === $type ) {
				$v = in_array( $v, Kailo_PKS_Helpers::entity_options(), true ) ? $v : '';
			} else {
				$v = sanitize_text_field( $v );
			}
			$old = (string) Kailo_PKS_Helpers::get( $post_id, $key );
			if ( $old === $v ) {
				if ( $is_client && isset( $pending[ $key ] ) ) {
					unset( $pending[ $key ] ); // Client reverted a pending request.
				}
				continue;
			}
			// After signing, sensitive changes from the client wait for Kailo's approval.
			if ( $is_client && $locked && in_array( $key, Kailo_PKS_Helpers::approval_fields(), true ) ) {
				if ( isset( $pending[ $key ] ) && $pending[ $key ]['new'] === $v ) {
					continue;
				}
				$pending[ $key ] = array( 'old' => $old, 'new' => $v, 'time' => current_time( 'mysql' ), 'ip' => Kailo_PKS_Helpers::ip() );
				$queued[]        = $key;
				continue;
			}
			if ( 'client_email' === $key && $is_client ) {
				Kailo_PKS_Helpers::set( $post_id, 'email_set_by_client', 1 );
			} elseif ( 'client_email' === $key ) {
				delete_post_meta( $post_id, '_kpks_email_set_by_client' );
			}
			Kailo_PKS_Helpers::set( $post_id, $key, $v );
			$changed[] = $key;
			if ( $locked ) {
				$history[] = array( 'time' => current_time( 'mysql' ), 'field' => $key, 'old' => $old, 'new' => $v, 'by' => $by );
			}
		}
		if ( $changed ) {
			if ( $locked ) {
				update_post_meta( $post_id, '_kpks_post_sign_changes', $history );
			}
			Kailo_PKS_Helpers::log( $post_id, ( $locked ? 'Contact data updated after signing: ' : 'Client data updated: ' ) . implode( ', ', $changed ), $by );
		}
		if ( $is_client ) {
			self::save_pending( $post_id, $pending );
			if ( $queued ) {
				Kailo_PKS_Helpers::log( $post_id, 'Change request waiting for approval: ' . implode( ', ', $queued ), $by );
			}
		}
		return array( 'changed' => $changed, 'queued' => $queued );
	}

	/** Make sure no other contract uses this number: KLO/PKS/C002/2027 → KLO/PKS/C002/2027-2. */
	public static function unique_number( $num, $exclude_id = 0 ) {
		$base = $num;
		for ( $i = 2; $i < 50; $i++ ) {
			$taken = get_posts( array(
				'post_type'      => Kailo_PKS_Helpers::CPT,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'post__not_in'   => array( (int) $exclude_id ),
				'meta_key'       => '_kpks_contract_number',
				'meta_value'     => $num,
			) );
			if ( ! $taken ) {
				return $num;
			}
			$num = $base . '-' . $i;
		}
		return $num;
	}

	/** Reuse the code of an earlier contract with the same client name, else take the next one. */
	public static function code_for_company( $company, $exclude_id = 0 ) {
		$company = trim( (string) $company );
		if ( '' !== $company ) {
			$found = get_posts( array(
				'post_type'      => Kailo_PKS_Helpers::CPT,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'post__not_in'   => array( (int) $exclude_id ),
				'meta_query'     => array(
					array( 'key' => '_kpks_client_company', 'value' => $company ),
					array( 'key' => '_kpks_client_code', 'value' => '', 'compare' => '!=' ),
				),
			) );
			if ( $found ) {
				return Kailo_PKS_Helpers::get( $found[0], 'client_code' );
			}
		}
		return Kailo_PKS_Settings::next_client_code();
	}

	/* ---------------- Pending change requests ---------------- */

	public static function pending_changes( $post_id ) {
		$p = get_post_meta( $post_id, '_kpks_pending_changes', true );
		return is_array( $p ) ? $p : array();
	}

	private static function save_pending( $post_id, $pending ) {
		if ( $pending ) {
			update_post_meta( $post_id, '_kpks_pending_changes', $pending );
		} else {
			delete_post_meta( $post_id, '_kpks_pending_changes' );
		}
	}

	/** Approve or reject pending client changes (all, or one field). */
	public static function resolve_pending( $post_id, $approve, $field = '' ) {
		$pending = self::pending_changes( $post_id );
		$fields  = Kailo_PKS_Helpers::client_fields();
		$history = get_post_meta( $post_id, '_kpks_post_sign_changes', true );
		$history = is_array( $history ) ? $history : array();
		$done    = array();
		foreach ( $pending as $key => $req ) {
			if ( $field && $field !== $key ) {
				continue;
			}
			if ( $approve ) {
				$old = (string) Kailo_PKS_Helpers::get( $post_id, $key );
				Kailo_PKS_Helpers::set( $post_id, $key, $req['new'] );
				if ( 'client_email' === $key ) {
					delete_post_meta( $post_id, '_kpks_email_set_by_client' );
				}
				$history[] = array( 'time' => current_time( 'mysql' ), 'field' => $key, 'old' => $old, 'new' => $req['new'], 'by' => 'client (approved by ' . wp_get_current_user()->user_login . ')' );
			}
			$done[] = $fields[ $key ][0] ?? $key;
			unset( $pending[ $key ] );
		}
		if ( $approve && $done ) {
			update_post_meta( $post_id, '_kpks_post_sign_changes', $history );
		}
		self::save_pending( $post_id, $pending );
		if ( $done ) {
			Kailo_PKS_Helpers::log( $post_id, ( $approve ? 'Approved' : 'Rejected' ) . ' client change request: ' . implode( ', ', $done ) );
		}
		return $done;
	}

	/* ---------------- Actions ---------------- */

	public static function handle_action() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$do = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
		check_admin_referer( 'kpks_action_' . $id );
		if ( ! $id || Kailo_PKS_Helpers::CPT !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( 'Not allowed' );
		}
		$msg = '';
		switch ( $do ) {
			case 'pdf':
				Kailo_PKS_PDF::stream( $id );
				exit;
			case 'stamped':
				Kailo_PKS_PDF::stream_stamped( $id );
				exit;
			case 'send':
				$msg = self::email_link( $id ) ? 'sent' : 'send_failed';
				break;
			case 'notify_final':
				$msg = self::email_final( $id ) ? 'sent' : 'send_failed';
				break;
			case 'kailo_sign_saved':
				$sig = Kailo_PKS_Settings::get( 'kailo_signature' );
				$msg = ( $sig && self::kailo_sign( $id, $sig ) ) ? 'signed' : 'sign_failed';
				break;
			case 'new_token':
				Kailo_PKS_Helpers::set( $id, 'token', Kailo_PKS_Helpers::new_token() );
				Kailo_PKS_Helpers::set( $id, 'link_reopened_at', current_time( 'mysql' ) );
				Kailo_PKS_Helpers::log( $id, 'Client link regenerated (old link disabled)' );
				$msg = 'token';
				break;
			case 'reopen_link':
				Kailo_PKS_Helpers::set( $id, 'link_reopened_at', current_time( 'mysql' ) );
				Kailo_PKS_Helpers::log( $id, 'Expired client link reactivated' );
				$msg = 'reopened';
				break;
			case 'approve_change':
			case 'reject_change':
				$field = isset( $_GET['field'] ) ? sanitize_key( $_GET['field'] ) : '';
				self::resolve_pending( $id, 'approve_change' === $do, $field );
				$msg = 'approve_change' === $do ? 'approved' : 'rejected';
				break;
			case 'cancel':
				Kailo_PKS_Helpers::set_status( $id, 'cancelled' );
				break;
			case 'reset':
				foreach ( array( 'client_signature', 'client_signed_at', 'client_sign_ip', 'client_sign_ua', 'kailo_signature', 'kailo_signed_at', 'body_snapshot', 'head_snapshot', 'doc_hash' ) as $k ) {
					delete_post_meta( $id, '_kpks_' . $k );
				}
				delete_post_meta( $id, '_kpks_post_sign_changes' );
				Kailo_PKS_Helpers::set_status( $id, 'draft', 'signatures removed' );
				break;
			case 'duplicate':
				$new = self::duplicate( $id );
				wp_safe_redirect( admin_url( 'post.php?post=' . $new . '&action=edit&kpks_msg=duplicated' ) );
				exit;
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=edit' . ( $msg ? '&kpks_msg=' . $msg : '' ) ) );
		exit;
	}

	public static function kailo_sign( $id, $sig_data_url ) {
		if ( 'client_signed' !== Kailo_PKS_Helpers::status( $id ) ) {
			return false;
		}
		Kailo_PKS_Helpers::set( $id, 'kailo_signature', $sig_data_url );
		Kailo_PKS_Helpers::set( $id, 'kailo_signed_at', current_time( 'mysql' ) );
		Kailo_PKS_Helpers::set( $id, 'kailo_signed_by', wp_get_current_user()->user_login );
		Kailo_PKS_Helpers::log( $id, 'Signed by Kailo (' . wp_get_current_user()->display_name . ')' );
		Kailo_PKS_Helpers::set_status( $id, 'signed' );
		return true;
	}

	public static function store_stamped( $id, $file ) {
		if ( ! in_array( Kailo_PKS_Helpers::status( $id ), array( 'signed', 'final' ), true ) ) {
			return false;
		}
		if ( ! empty( $file['error'] ) || $file['size'] > 20 * MB_IN_BYTES ) {
			return false;
		}
		$head = file_get_contents( $file['tmp_name'], false, null, 0, 5 ); // phpcs:ignore
		if ( '%PDF-' !== $head ) {
			return false;
		}
		$dir  = Kailo_PKS_Helpers::storage_dir();
		$name = 'pks-' . $id . '-emeterai-' . wp_generate_password( 16, false ) . '.pdf';
		if ( ! move_uploaded_file( $file['tmp_name'], $dir . '/' . $name ) ) {
			return false;
		}
		$old = Kailo_PKS_Helpers::get( $id, 'stamped_file' );
		if ( $old && file_exists( $dir . '/' . $old ) ) {
			wp_delete_file( $dir . '/' . $old );
		}
		Kailo_PKS_Helpers::set( $id, 'stamped_file', $name );
		Kailo_PKS_Helpers::set( $id, 'stamped_at', current_time( 'mysql' ) );
		Kailo_PKS_Helpers::set( $id, 'stamped_sha256', hash_file( 'sha256', $dir . '/' . $name ) );
		Kailo_PKS_Helpers::log( $id, 'Stamped (e-Meterai) PDF uploaded, sha256 ' . substr( hash_file( 'sha256', $dir . '/' . $name ), 0, 16 ) . '…' );
		Kailo_PKS_Helpers::set_status( $id, 'final' );
		return true;
	}

	public static function duplicate( $id ) {
		$src = get_post( $id );
		$new = wp_insert_post( array(
			'post_type'   => Kailo_PKS_Helpers::CPT,
			'post_status' => 'private',
			'post_title'  => $src->post_title . ' (renewal)',
		) );
		$copy = array_merge( array_keys( Kailo_PKS_Helpers::client_fields() ), array( 'client_code', 'service_scope', 'fees', 'payment_terms', 'special_terms', 'auto_renew', 'notice_days', 'payment_days' ) );
		foreach ( $copy as $k ) {
			Kailo_PKS_Helpers::set( $new, $k, Kailo_PKS_Helpers::get( $id, $k ) );
		}
		$end = Kailo_PKS_Helpers::get( $id, 'end_date' );
		if ( $end ) {
			$start = gmdate( 'Y-m-d', strtotime( $end . ' +1 day' ) );
			$len   = max( 1, Kailo_PKS_Helpers::duration_months( Kailo_PKS_Helpers::get( $id, 'start_date' ), $end ) );
			Kailo_PKS_Helpers::set( $new, 'start_date', $start );
			Kailo_PKS_Helpers::set( $new, 'end_date', gmdate( 'Y-m-d', strtotime( $start . ' +' . $len . ' months -1 day' ) ) );
		}
		Kailo_PKS_Helpers::set( $new, 'contract_date', Kailo_PKS_Helpers::today() );
		$code = Kailo_PKS_Helpers::get( $new, 'client_code' );
		if ( ! $code && false !== strpos( (string) Kailo_PKS_Settings::get( 'number_pattern' ), '{client_code}' ) ) {
			$code = self::code_for_company( Kailo_PKS_Helpers::get( $new, 'client_company' ), $new );
			Kailo_PKS_Helpers::set( $new, 'client_code', $code );
		}
		$year_src = Kailo_PKS_Helpers::get( $new, 'start_date' ) ?: '';
		Kailo_PKS_Helpers::set( $new, 'contract_number', self::unique_number( Kailo_PKS_Settings::next_number( $year_src, $code ), $new ) );
		Kailo_PKS_Helpers::set( $new, 'token', Kailo_PKS_Helpers::new_token() );
		Kailo_PKS_Helpers::set( $new, 'status', 'draft' );
		Kailo_PKS_Helpers::set( $new, 'previous_id', $id );
		Kailo_PKS_Helpers::log( $new, 'Created as renewal/copy of #' . $id . ' (' . Kailo_PKS_Helpers::get( $id, 'contract_number' ) . ')' );
		Kailo_PKS_Helpers::log( $id, 'Renewal/copy created: #' . $new );
		return $new;
	}

	/* ---------------- Emails ---------------- */

	public static function mail( $to, $subject, $html ) {
		$s       = Kailo_PKS_Settings::all();
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( $s['kailo_email'] ) {
			$headers[] = 'Reply-To: ' . $s['kailo_name'] . ' <' . $s['kailo_email'] . '>';
		}
		$dark  = Kailo_PKS_Helpers::hex( $s['brand_dark'], '#282828' );
		$brand = Kailo_PKS_Helpers::hex( $s['brand_color'], '#f7680f' );
		$top   = '<div style="background:' . $dark . ';border-bottom:4px solid ' . $brand . ';padding:14px 18px;border-radius:8px 8px 0 0">'
			. ( $s['logo_url'] ? '<img src="' . esc_url( $s['logo_url'] ) . '" alt="' . esc_attr( $s['kailo_name'] ) . '" style="max-height:40px;display:block">' : '<strong style="color:' . $brand . ';font-size:16px;letter-spacing:1px">' . esc_html( strtoupper( $s['kailo_name'] ) ) . '</strong>' )
			. '</div>';
		$body = '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.6;color:#222;max-width:560px">' . $top . '<div style="padding:4px 4px 0">' . $html . '<p style="color:#888;font-size:12px;margin-top:24px">' . esc_html( $s['kailo_legal_name'] ) . ' · ' . esc_html( $s['kailo_address'] ) . '</p></div></div>';
		return wp_mail( $to, $subject, $body, $headers );
	}

	public static function email_link( $id ) {
		$to = Kailo_PKS_Helpers::get( $id, 'client_email' );
		if ( ! is_email( $to ) ) {
			return false;
		}
		$s    = Kailo_PKS_Settings::all();
		$link = Kailo_PKS_Helpers::portal_url( $id );
		$name = Kailo_PKS_Helpers::get( $id, 'client_pic_name' );
		$ok   = self::mail( $to, 'Perjanjian Kerja Sama ' . $s['kailo_name'] . ' – mohon ditinjau & ditandatangani',
			'<p>Yth. ' . esc_html( $name ?: 'Bapak/Ibu' ) . ',</p>'
			. '<p>Berikut draf Perjanjian Kerja Sama (PKS) nomor <strong>' . esc_html( Kailo_PKS_Helpers::get( $id, 'contract_number' ) ) . '</strong> dengan ' . esc_html( $s['kailo_legal_name'] ) . '.</p>'
			. '<p>Melalui tautan di bawah, Anda dapat membaca draf, melengkapi atau memperbarui data perusahaan, lalu menandatangani secara elektronik.</p>'
			. '<p><a href="' . esc_url( $link ) . '" style="display:inline-block;background:' . esc_attr( Kailo_PKS_Helpers::shade( Kailo_PKS_Helpers::hex( Kailo_PKS_Settings::get( 'brand_color' ), '#f7680f' ), -0.12 ) ) . ';color:#fff;font-weight:bold;padding:10px 18px;border-radius:6px;text-decoration:none">Buka PKS</a></p>'
			. '<p style="font-size:12px;color:#666">Tautan ini bersifat pribadi. Jangan diteruskan ke pihak lain.</p>' );
		if ( $ok ) {
			Kailo_PKS_Helpers::log( $id, 'Signing link emailed to ' . $to );
			if ( 'draft' === Kailo_PKS_Helpers::status( $id ) ) {
				Kailo_PKS_Helpers::set_status( $id, 'sent' );
			}
		}
		return $ok;
	}

	public static function email_final( $id ) {
		$to = Kailo_PKS_Helpers::get( $id, 'client_email' );
		if ( ! is_email( $to ) ) {
			return false;
		}
		$s     = Kailo_PKS_Settings::all();
		$final = 'final' === Kailo_PKS_Helpers::status( $id );
		$ok    = self::mail( $to, 'PKS ' . Kailo_PKS_Helpers::get( $id, 'contract_number' ) . ' – ' . ( $final ? 'dokumen final' : 'telah ditandatangani' ),
			'<p>Yth. ' . esc_html( Kailo_PKS_Helpers::get( $id, 'client_pic_name' ) ?: 'Bapak/Ibu' ) . ',</p>'
			. '<p>PKS nomor <strong>' . esc_html( Kailo_PKS_Helpers::get( $id, 'contract_number' ) ) . '</strong> telah ditandatangani kedua pihak' . ( $final ? ' dan dibubuhi e-Meterai' : '' ) . '. Masa berlaku: '
			. esc_html( Kailo_PKS_Helpers::date_id( Kailo_PKS_Helpers::get( $id, 'start_date' ) ) ) . ' s.d. ' . esc_html( Kailo_PKS_Helpers::date_id( Kailo_PKS_Helpers::get( $id, 'end_date' ) ) ) . '.</p>'
			. '<p>Dokumen dapat diunduh kapan saja melalui tautan berikut:</p>'
			. '<p><a href="' . esc_url( Kailo_PKS_Helpers::portal_url( $id ) ) . '" style="display:inline-block;background:' . esc_attr( Kailo_PKS_Helpers::shade( Kailo_PKS_Helpers::hex( Kailo_PKS_Settings::get( 'brand_color' ), '#f7680f' ), -0.12 ) ) . ';color:#fff;font-weight:bold;padding:10px 18px;border-radius:6px;text-decoration:none">Lihat & unduh PKS</a></p>'
			. '<p>Terima kasih atas kepercayaan Anda kepada ' . esc_html( $s['kailo_name'] ) . '.</p>' );
		if ( $ok ) {
			Kailo_PKS_Helpers::log( $id, 'Final PKS notification emailed to ' . $to );
		}
		return $ok;
	}
}
