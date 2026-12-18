( function ( $ ) {
	'use strict';

	$( function () {
		/**
		 * On cart/checkout, WooCommerce's own cart-fragments.js applies
		 * whatever it has cached in sessionStorage for the current cart
		 * (keyed only by cart contents) before anything else runs. If a
		 * module's fragment content depends on plugin settings rather than
		 * just cart contents (e.g. the free-shipping bar's colors/message
		 * after they're changed in wp-admin), that cache can be stale even
		 * though the cart itself hasn't changed. Forcing one fragment
		 * refresh on load replaces it with a guaranteed-fresh version.
		 */
		if ( $( '.yw-wc-toolkit-free-shipping-bar' ).length ) {
			$( document.body ).trigger( 'wc_fragment_refresh' );
		}
	} );
} )( jQuery );
