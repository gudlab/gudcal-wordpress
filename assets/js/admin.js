( function ( $ ) {
	'use strict';

	$( function () {
		var $button = $( '#gudcal-test-connection' );
		var $result = $( '#gudcal-test-result' );

		if ( ! $button.length || typeof gudcalSettings === 'undefined' ) {
			return;
		}

		$button.on( 'click', function ( event ) {
			event.preventDefault();
			$button.prop( 'disabled', true );
			$result.text( gudcalSettings.testing );

			$.post( gudcalSettings.ajaxUrl, {
				action: 'gudcal_test_connection',
				nonce: gudcalSettings.nonce,
			} )
				.done( function ( response ) {
					if ( response && response.success && response.data ) {
						$result.text(
							gudcalSettings.connected.replace(
								'%s',
								response.data.username || ''
							)
						);
					} else {
						var message =
							response &&
							response.data &&
							response.data.message
								? response.data.message
								: gudcalSettings.failed;
						$result.text( message );
					}
				} )
				.fail( function () {
					$result.text( gudcalSettings.failed );
				} )
				.always( function () {
					$button.prop( 'disabled', false );
				} );
		} );
	} );
} )( jQuery );
