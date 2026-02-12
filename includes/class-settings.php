<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LGFB_Settings {
	public static function defaults() {
		return array(
			'mode'                    => 'rewrite_block',
			'buffer_fallback'         => 0,
			'csp_enabled'             => 0,
			'logging_enabled'         => 0,
			'font_display'            => 'swap',
			'families'                => array(),
			'network_scope'           => 0,
		);
	}

	public static function activate() {
		$current = get_option( LGFB_OPTION_KEY, array() );
		if ( ! is_array( $current ) ) {
			$current = array();
		}
		update_option( LGFB_OPTION_KEY, wp_parse_args( $current, self::defaults() ) );
	}

	public static function deactivate() {
		// Intentionally keep settings to avoid data loss.
	}

	public function get_all() {
		$settings = get_option( LGFB_OPTION_KEY, array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		return wp_parse_args( $settings, self::defaults() );
	}

	public function get( $key, $default = null ) {
		$settings = $this->get_all();
		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
	}

	public function update( $settings ) {
		$sanitized = $this->sanitize( $settings );
		update_option( LGFB_OPTION_KEY, $sanitized );
		return $sanitized;
	}

	public function sanitize( $settings ) {
		$defaults = self::defaults();
		$settings = is_array( $settings ) ? $settings : array();

		$mode = isset( $settings['mode'] ) ? sanitize_text_field( $settings['mode'] ) : $defaults['mode'];
		if ( ! in_array( $mode, array( 'block_only', 'rewrite_block' ), true ) ) {
			$mode = $defaults['mode'];
		}

		$font_display = isset( $settings['font_display'] ) ? sanitize_text_field( $settings['font_display'] ) : $defaults['font_display'];
		if ( ! in_array( $font_display, array( 'swap', 'optional', 'block' ), true ) ) {
			$font_display = $defaults['font_display'];
		}

		$families = array();
		if ( ! empty( $settings['families'] ) && is_array( $settings['families'] ) ) {
			foreach ( $settings['families'] as $family ) {
				if ( empty( $family['name'] ) ) {
					continue;
				}
				$families[] = array(
					'name'   => sanitize_text_field( $family['name'] ),
					'weight' => isset( $family['weight'] ) ? sanitize_text_field( $family['weight'] ) : '400',
					'style'  => isset( $family['style'] ) ? sanitize_text_field( $family['style'] ) : 'normal',
					'woff2'  => isset( $family['woff2'] ) ? sanitize_file_name( $family['woff2'] ) : '',
					'woff'   => isset( $family['woff'] ) ? sanitize_file_name( $family['woff'] ) : '',
				);
			}
		}

		return array(
			'mode'            => $mode,
			'buffer_fallback' => ! empty( $settings['buffer_fallback'] ) ? 1 : 0,
			'csp_enabled'     => ! empty( $settings['csp_enabled'] ) ? 1 : 0,
			'logging_enabled' => ! empty( $settings['logging_enabled'] ) ? 1 : 0,
			'font_display'    => $font_display,
			'families'        => $families,
			'network_scope'   => ! empty( $settings['network_scope'] ) ? 1 : 0,
		);
	}
}
