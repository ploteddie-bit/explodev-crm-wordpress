<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ExploDev_CRM_Integrations {

	public function __construct() {
		$opts = ExploDev_CRM_Client::get_options();

		if ( ! empty( $opts['enable_cf7'] ) ) {
			add_action( 'wpcf7_mail_sent', array( $this, 'handle_cf7' ), 20, 1 );
		}
		if ( ! empty( $opts['enable_wpforms'] ) ) {
			add_action( 'wpforms_process_complete', array( $this, 'handle_wpforms' ), 20, 4 );
		}
		if ( ! empty( $opts['enable_elementor'] ) ) {
			add_action( 'elementor_pro/forms/new_record', array( $this, 'handle_elementor' ), 20, 2 );
		}
		if ( ! empty( $opts['enable_woo'] ) ) {
			add_action( 'woocommerce_checkout_order_processed', array( $this, 'handle_woocommerce_order' ), 20, 3 );
		}

		add_shortcode( 'explodev_crm_form', array( $this, 'render_shortcode' ) );
	}

	public function handle_cf7( $contact_form ) {
		if ( ! class_exists( 'WPCF7_Submission' ) ) {
			return;
		}
		$submission = WPCF7_Submission::get_instance();
		if ( ! $submission ) {
			return;
		}
		$posted = $submission->get_posted_data();
		if ( ! is_array( $posted ) ) {
			return;
		}

		$email   = $this->first_non_empty( $posted, array( 'your-email', 'email', 'mail' ) );
		$company = $this->first_non_empty( $posted, array( 'your-company', 'company', 'entreprise', 'your-name', 'name' ) );
		$phone   = $this->first_non_empty( $posted, array( 'your-phone', 'phone', 'tel', 'telephone' ) );
		$note    = $this->first_non_empty( $posted, array( 'your-message', 'message' ) );

		ExploDev_CRM_Client::create_prospect(
			array(
				'nom_entreprise'   => $company ? $company : $email,
				'email'            => $email,
				'telephone_mobile' => $phone,
				'note_contact_1'   => $note,
				'origine_contact'  => 'WordPress CF7',
				'tags'             => array( 'wordpress', 'cf7' ),
			)
		);
	}

	public function handle_wpforms( $fields, $entry, $form_data, $entry_id ) {
		if ( ! is_array( $fields ) ) {
			return;
		}
		$email   = '';
		$company = '';
		$phone   = '';
		$note    = '';

		foreach ( $fields as $field ) {
			$type  = isset( $field['type'] ) ? strtolower( (string) $field['type'] ) : '';
			$value = isset( $field['value'] ) ? trim( (string) $field['value'] ) : '';
			if ( '' === $value ) {
				continue;
			}
			if ( 'email' === $type && '' === $email ) {
				$email = $value;
			} elseif ( 'phone' === $type && '' === $phone ) {
				$phone = $value;
			} elseif ( 'textarea' === $type && '' === $note ) {
				$note = $value;
			} elseif ( in_array( $type, array( 'name', 'text' ), true ) && '' === $company ) {
				$company = $value;
			}
		}

		if ( '' !== $company || '' !== $email ) {
			ExploDev_CRM_Client::create_prospect(
				array(
					'nom_entreprise'   => '' !== $company ? $company : $email,
					'email'            => $email,
					'telephone_mobile' => $phone,
					'note_contact_1'   => $note,
					'origine_contact'  => 'WordPress WPForms',
					'tags'             => array( 'wordpress', 'wpforms' ),
				)
			);
		}
	}

	public function handle_elementor( $record, $handler ) {
		if ( ! is_object( $record ) || ! method_exists( $record, 'get' ) ) {
			return;
		}
		$raw_fields = $record->get( 'fields' );
		if ( ! is_array( $raw_fields ) ) {
			return;
		}

		$email   = '';
		$company = '';
		$phone   = '';
		$note    = '';

		foreach ( $raw_fields as $id => $field ) {
			$type  = isset( $field['type'] ) ? strtolower( (string) $field['type'] ) : '';
			$value = isset( $field['value'] ) ? trim( (string) $field['value'] ) : '';
			if ( '' === $value ) {
				continue;
			}
			if ( 'email' === $type && '' === $email ) {
				$email = $value;
			} elseif ( 'tel' === $type && '' === $phone ) {
				$phone = $value;
			} elseif ( 'textarea' === $type && '' === $note ) {
				$note = $value;
			} elseif ( '' === $company ) {
				$company = $value;
			}
		}

		if ( '' !== $company || '' !== $email ) {
			ExploDev_CRM_Client::create_prospect(
				array(
					'nom_entreprise'   => '' !== $company ? $company : $email,
					'email'            => $email,
					'telephone_mobile' => $phone,
					'note_contact_1'   => $note,
					'origine_contact'  => 'WordPress Elementor',
					'tags'             => array( 'wordpress', 'elementor' ),
				)
			);
		}
	}

	public function handle_woocommerce_order( $order_id, $posted_data, $order ) {
		if ( ! is_object( $order ) && function_exists( 'wc_get_order' ) ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! is_object( $order ) ) {
			return;
		}

		$company = trim( (string) $order->get_billing_company() );
		$full    = trim( (string) $order->get_billing_first_name() . ' ' . (string) $order->get_billing_last_name() );
		$res     = ExploDev_CRM_Client::create_prospect(
			array(
				'nom_entreprise'   => '' !== $company ? $company : $full,
				'dirigeant_prenom' => $order->get_billing_first_name(),
				'dirigeant_nom'    => $order->get_billing_last_name(),
				'email'            => $order->get_billing_email(),
				'telephone_mobile' => $order->get_billing_phone(),
				'ville'            => $order->get_billing_city(),
				'adresse'          => trim( $order->get_billing_address_1() . ' ' . $order->get_billing_postcode() ),
				'pays'             => $order->get_billing_country(),
				'origine_contact'  => 'WooCommerce',
				'tags'             => array( 'woocommerce' ),
			)
		);

		$prospect_id = ( ! is_wp_error( $res ) && ! empty( $res['prospect']['id'] ) ) ? (int) $res['prospect']['id'] : 0;
		ExploDev_CRM_Client::create_deal(
			array(
				'titre'       => sprintf( 'WooCommerce Order #%s', $order->get_order_number() ),
				'etape'       => 'gagne',
				'montant_eur' => (float) $order->get_total(),
				'prospect_id' => $prospect_id,
				'notes'       => sprintf( 'Order #%s synced from WooCommerce.', $order->get_order_number() ),
			)
		);
	}

	public function render_shortcode() {
		$feedback = '';
		if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['explodev_crm_submit'] ) ) {
			if ( isset( $_POST['explodev_crm_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['explodev_crm_nonce'] ) ), 'explodev_crm_lead_form' ) ) {
				$honeypot = isset( $_POST['explodev_website_hp'] ) ? trim( (string) wp_unslash( $_POST['explodev_website_hp'] ) ) : '';
				$consent  = ! empty( $_POST['explodev_consent'] );
				if ( '' === $honeypot && $consent ) {
					$res = ExploDev_CRM_Client::create_prospect(
						array(
							'nom_entreprise'   => isset( $_POST['explodev_company'] ) ? wp_unslash( $_POST['explodev_company'] ) : '',
							'email'            => isset( $_POST['explodev_email'] ) ? wp_unslash( $_POST['explodev_email'] ) : '',
							'telephone_mobile' => isset( $_POST['explodev_phone'] ) ? wp_unslash( $_POST['explodev_phone'] ) : '',
							'note_contact_1'   => isset( $_POST['explodev_note'] ) ? wp_unslash( $_POST['explodev_note'] ) : '',
							'origine_contact'  => 'WordPress Shortcode',
							'tags'             => array( 'wordpress', 'shortcode' ),
						)
					);
					if ( is_wp_error( $res ) ) {
						$feedback = '<p style="color:#a84629;">' . esc_html__( 'Unable to send your request right now. Please try again later.', 'explodev-crm' ) . '</p>';
					} else {
						$feedback = '<p style="color:#2d6a4f;">' . esc_html__( 'Thank you, your request has been received.', 'explodev-crm' ) . '</p>';
					}
				}
			}
		}

		ob_start();
		echo $feedback; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
		<form method="post" class="explodev-crm-form">
			<?php wp_nonce_field( 'explodev_crm_lead_form', 'explodev_crm_nonce' ); ?>
			<div style="display:none;"><label>Website<input type="text" name="explodev_website_hp" value="" tabindex="-1" autocomplete="off" /></label></div>
			<p><label><?php esc_html_e( 'Company / Name *', 'explodev-crm' ); ?><br/><input type="text" name="explodev_company" required /></label></p>
			<p><label><?php esc_html_e( 'Email *', 'explodev-crm' ); ?><br/><input type="email" name="explodev_email" required /></label></p>
			<p><label><?php esc_html_e( 'Phone', 'explodev-crm' ); ?><br/><input type="tel" name="explodev_phone" /></label></p>
			<p><label><?php esc_html_e( 'Message', 'explodev-crm' ); ?><br/><textarea name="explodev_note" rows="4"></textarea></label></p>
			<p><label><input type="checkbox" name="explodev_consent" value="1" required /> <?php esc_html_e( 'I agree to be contacted regarding this inquiry (GDPR).', 'explodev-crm' ); ?></label></p>
			<p><button type="submit" name="explodev_crm_submit" value="1"><?php esc_html_e( 'Send', 'explodev-crm' ); ?></button></p>
		</form>
		<?php
		return ob_get_clean();
	}

	private function first_non_empty( array $data, array $keys ) {
		foreach ( $keys as $key ) {
			if ( ! empty( $data[ $key ] ) ) {
				$val = is_array( $data[ $key ] ) ? implode( ', ', $data[ $key ] ) : (string) $data[ $key ];
				$val = trim( $val );
				if ( '' !== $val ) {
					return $val;
				}
			}
		}
		return '';
	}
}
