<?php
/**
 * Dashboard widget: upcoming bookings (read-only).
 *
 * @package GudCal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows upcoming bookings when an API key is stored.
 */
class GudCal_Dashboard_Widget {

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_dashboard_setup', array( $this, 'register' ) );
	}

	/**
	 * Register the widget for users who can manage options.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! GudCal_Options::has_api_key() ) {
			return;
		}

		wp_add_dashboard_widget(
			'gudcal_upcoming',
			__( 'GudCal upcoming bookings', 'gudcal' ),
			array( $this, 'render' )
		);
	}

	/**
	 * Widget body.
	 *
	 * @return void
	 */
	public function render() {
		$client = new GudCal_API_Client();
		$result = $client->get_bookings( 'upcoming', 5 );

		if ( is_wp_error( $result ) ) {
			echo '<p>' . esc_html( $result->get_error_message() ) . '</p>';
			return;
		}

		$bookings = isset( $result['bookings'] ) ? $result['bookings'] : array();
		if ( empty( $bookings ) ) {
			echo '<p>' . esc_html__( 'No upcoming bookings.', 'gudcal' ) . '</p>';
			return;
		}

		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'When', 'gudcal' ) . '</th>';
		echo '<th>' . esc_html__( 'Guest', 'gudcal' ) . '</th>';
		echo '<th>' . esc_html__( 'Event', 'gudcal' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $bookings as $booking ) {
			$when = self::format_time( isset( $booking['startTime'] ) ? $booking['startTime'] : '' );
			echo '<tr>';
			echo '<td>' . esc_html( $when ) . '</td>';
			echo '<td>' . esc_html( isset( $booking['guestName'] ) ? $booking['guestName'] : '' ) . '</td>';
			echo '<td>' . esc_html( isset( $booking['eventType'] ) ? $booking['eventType'] : '' ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
		echo '<p><a href="' . esc_url( 'https://www.gudcal.com/dashboard' ) . '">' . esc_html__( 'Open GudCal dashboard', 'gudcal' ) . '</a></p>';
	}

	/**
	 * Format an ISO timestamp in the site timezone.
	 *
	 * @param string $iso ISO-8601 time.
	 * @return string
	 */
	private static function format_time( $iso ) {
		if ( '' === $iso ) {
			return '';
		}
		$timestamp = strtotime( $iso );
		if ( false === $timestamp ) {
			return $iso;
		}
		$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		if ( function_exists( 'wp_date' ) ) {
			return wp_date( $format, $timestamp );
		}

		return date_i18n( $format, $timestamp );
	}
}
