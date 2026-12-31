<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ExploDev_CRM_Client {

	const DEFAULT_BASE_URL = 'https://crm.explodev.dev';

	public static function get_options() {
		$defaults = array(
			'base_url'        => self::DEFAULT_BASE_URL,
			'api_token'       => '',
			'default_country' => 'FR',
			'enable_cf7'      => 1,
			'enable_wpforms'  => 1,
			'enable_elementor'=> 1,
			'enable_woo'      => 0,
		);
		$saved = get_option( 'explodev_crm_options', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, $defaults );
	}

	public static function request( $method, $path, $payload = null ) {
		$opts      = self::get_options();
		$base_url  = untrailingslashit( trim( (string) $opts['base_url'] ) );
		$api_token = trim( (string) $opts['api_token'] );

		if ( '' === $base_url || 0 !== strpos( $base_url, 'https://' ) ) {
			return new WP_Error( 'explodev_invalid_url', __( 'ExploDev CRM URL must start with https://', 'explodev-crm' ) );
		}
		if ( '' === $api_token ) {
			return new WP_Error( 'explodev_missing_token', __( 'ExploDev CRM API token is not configured.', 'explodev-crm' ) );
		}

		$url  = $base_url . '/api/v1' . $path;
		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => 12,
			'headers' => array(
				'Authorization' => 'Bearer ' . $api_token,
				'Accept'        => 'application/json',
				'User-Agent'    => 'WordPress-ExploDev-CRM/' . EXPLODEV_CRM_VERSION,
			),
		);

		if ( null !== $payload ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $payload );
		}

		$response = wp_remote_request( $url, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( $code < 200 || $code >= 300 ) {
			$msg = is_array( $data ) && ! empty( $data['error'] ) ? (string) $data['error'] : ( 'HTTP ' . $code );
			return new WP_Error( 'explodev_api_error', $msg, array( 'status' => $code ) );
		}

		return is_array( $data ) ? $data : array( 'ok' => true );
	}

	public static function create_prospect( array $fields ) {
		$opts = self::get_options();
		$pays = ! empty( $fields['pays'] ) ? strtoupper( sanitize_text_field( $fields['pays'] ) ) : $opts['default_country'];
		if ( ! in_array( $pays, array( 'FR', 'ES' ), true ) ) {
			$pays = $opts['default_country'];
		}

		$company = ! empty( $fields['nom_entreprise'] ) ? sanitize_text_field( $fields['nom_entreprise'] ) : '';
		if ( '' === $company && ! empty( $fields['email'] ) ) {
			$company = sanitize_email( $fields['email'] );
		}
		if ( '' === $company ) {
			return new WP_Error( 'explodev_missing_company', 'Company name or email is required.' );
		}

		$payload = array(
			'nom_entreprise'  => $company,
			'pays'            => $pays,
			'origine_contact' => ! empty( $fields['origine_contact'] ) ? sanitize_text_field( $fields['origine_contact'] ) : 'WordPress',
			'tags'            => ! empty( $fields['tags'] ) && is_array( $fields['tags'] ) ? array_map( 'sanitize_text_field', $fields['tags'] ) : array( 'wordpress' ),
		);

		$optional_text = array(
			'telephone_mobile',
			'telephone_fixe',
			'ville',
			'adresse',
			'secteur_activite',
			'dirigeant_prenom',
			'dirigeant_nom',
		);
		foreach ( $optional_text as $key ) {
			if ( ! empty( $fields[ $key ] ) ) {
				$payload[ $key ] = sanitize_text_field( $fields[ $key ] );
			}
		}
		if ( ! empty( $fields['email'] ) ) {
			$clean_email = sanitize_email( $fields['email'] );
			if ( is_email( $clean_email ) ) {
				$payload['email'] = $clean_email;
			}
		}
		if ( ! empty( $fields['site_web'] ) ) {
			$payload['site_web'] = esc_url_raw( $fields['site_web'] );
		}
		if ( ! empty( $fields['note_contact_1'] ) ) {
			$payload['note_contact_1'] = mb_substr( sanitize_textarea_field( $fields['note_contact_1'] ), 0, 1000 );
		}

		return self::request( 'POST', '/prospects', $payload );
	}

	public static function create_deal( array $fields ) {
		$payload = array(
			'titre'       => sanitize_text_field( (string) ( $fields['titre'] ?? 'Order' ) ),
			'etape'       => ! empty( $fields['etape'] ) ? sanitize_text_field( $fields['etape'] ) : 'nouveau',
			'montant_eur' => isset( $fields['montant_eur'] ) ? (float) $fields['montant_eur'] : 0.0,
			'notes'       => ! empty( $fields['notes'] ) ? mb_substr( sanitize_textarea_field( $fields['notes'] ), 0, 1000 ) : '',
		);
		if ( ! empty( $fields['prospect_id'] ) ) {
			$payload['prospect_id'] = (int) $fields['prospect_id'];
		}
		return self::request( 'POST', '/deals', $payload );
	}
}
