<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LGFB_Logger {
	private $settings;

	public function __construct( LGFB_Settings $settings ) {
		$this->settings = $settings;
	}

	public function log( $message ) {
		if ( ! $this->settings->get( 'logging_enabled', 0 ) ) {
			return;
		}

		$line = '[LGFB] ' . gmdate( 'c' ) . ' - ' . wp_strip_all_tags( (string) $message );
		error_log( $line ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}
}
