/**
 * Free-Shipping Progress Bar on the block-based cart and checkout.
 *
 * The bar is printed in front of the block by PHP (see prepend_to_block() in the
 * module). The blocks don't use cart fragments; they keep the cart in the
 * 'wc/store/cart' data store, refreshed from the Store API after every change.
 * The module adds the bar's values to that response (extensions →
 * 'seedkit-free-shipping-bar'), so this script only copies them into the bar:
 * the amount is formatted on the server, exactly as in the classic cart.
 */
( function () {
	'use strict';

	var wrappers = document.querySelectorAll( '[data-yw-fsb-block]' );

	if ( ! wrappers.length || ! window.wp || ! window.wp.data ) {
		return;
	}

	var STORE = 'wc/store/cart';
	var NAMESPACE = 'seedkit-free-shipping-bar';
	var last = '';

	function apply( data ) {
		Array.prototype.forEach.call( wrappers, function ( wrapper ) {
			wrapper.hidden = ! data.visible;

			// Looked up each time: the cart-fragment refresh may have replaced the bar element.
			var message = wrapper.querySelector( '.yw-wc-toolkit-free-shipping-bar__message' );
			var fill = wrapper.querySelector( '.yw-wc-toolkit-free-shipping-bar__fill' );

			if ( message ) {
				// Built and sanitized (wp_kses_post) on the server.
				message.innerHTML = data.message;
			}
			if ( fill ) {
				fill.style.width = Math.max( 0, Math.min( 100, Number( data.percent ) || 0 ) ) + '%';
			}
		} );
	}

	function update() {
		var store = window.wp.data.select( STORE );

		if ( ! store || typeof store.getCartData !== 'function' ) {
			return;
		}

		var cart = store.getCartData();
		var data = cart && cart.extensions ? cart.extensions[ NAMESPACE ] : null;

		if ( ! data ) {
			return;
		}

		var key = JSON.stringify( data );

		if ( key === last ) {
			return;
		}

		last = key;
		apply( data );
	}

	window.wp.data.subscribe( update );
	update();
} )();
