( function () {
	'use strict';

	var buttonSelector = '.midr-wwao-button';

	/**
	 * Applies sanitized button colors supplied by the PHP template.
	 *
	 * @param {Document|Element} context DOM context to search.
	 * @return {void}
	 */
	function applyButtonColors( context ) {
		var buttons = context.querySelectorAll( buttonSelector );

		buttons.forEach( function ( button ) {
			var backgroundColor = button.getAttribute( 'data-background-color' );
			var textColor = button.getAttribute( 'data-text-color' );

			if ( backgroundColor ) {
				button.style.setProperty( '--midr-wwao-background-color', backgroundColor );
			}

			if ( textColor ) {
				button.style.setProperty( '--midr-wwao-text-color', textColor );
			}
		} );
	}

	/** Keep the server-rendered action in step with the dynamic Cart Block. */
	function watchCartBlock() {
		var cart = document.querySelector( '.wp-block-woocommerce-cart' );
		var action = document.querySelector( '.midr-wwao-cart-block-action' );
		if ( ! cart || ! action || ! window.MutationObserver ) {
			return;
		}
		var update = function () {
			action.style.display = cart.querySelector( '.wc-block-cart__empty-cart__title' ) ? 'none' : '';
		};
		new MutationObserver( update ).observe( cart, { childList: true, subtree: true } );
		update();
	}

	/**
	 * Requests confirmation before the browser follows a WhatsApp link.
	 *
	 * @param {MouseEvent} event Click event.
	 * @return {void}
	 */
	function confirmWhatsAppNavigation( event ) {
		var button = event.target.closest( buttonSelector );

		if ( ! button ) {
			return;
		}

		var message = button.getAttribute( 'data-confirmation-message' );

		if ( message && ! window.confirm( message ) ) {
			event.preventDefault();
		}
	}

	document.addEventListener( 'click', confirmWhatsAppNavigation );

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			applyButtonColors( document );
			watchCartBlock();
		} );
	} else {
		applyButtonColors( document );
		watchCartBlock();
	}

	window.jQuery( document.body ).on( 'updated_checkout updated_wc_div', function () {
		applyButtonColors( document );
	} );
}() );
