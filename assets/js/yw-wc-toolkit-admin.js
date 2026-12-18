/**
 * Settings page: instant (AJAX) saving of on/off switches, plus show/hide fields that depend on another field (a toggle,
 * a select, or a filled-in text field) and keep the zebra striping correct
 * for whichever rows are currently visible. The server renders the same
 * initial state, so this only handles changes made on the page.
 */
( function () {
	'use strict';

	var DEP_PREFIX = 'yw-wc-toolkit-dep--';
	var VALUE_PREFIX = 'yw-wc-toolkit-depval--';

	function readValue( form, field ) {
		var control = form.querySelector( '[name$="[' + field + ']"]' );

		if ( ! control ) {
			return '';
		}

		if ( 'checkbox' === control.type ) {
			return control.checked ? '1' : '';
		}

		return String( control.value ).trim();
	}

	function isMet( form, row ) {
		var field = null;
		var values = [];

		row.classList.forEach( function ( className ) {
			if ( 0 === className.indexOf( DEP_PREFIX ) ) {
				field = className.slice( DEP_PREFIX.length );
			} else if ( 0 === className.indexOf( VALUE_PREFIX ) ) {
				values.push( className.slice( VALUE_PREFIX.length ) );
			}
		} );

		if ( null === field ) {
			return true;
		}

		var current = readValue( form, field );

		return values.length ? -1 !== values.indexOf( current ) : '' !== current;
	}

	function refresh( form ) {
		form.querySelectorAll( '.form-table' ).forEach( function ( table ) {
			var visible = 0;

			table.querySelectorAll( 'tr.yw-wc-toolkit-row' ).forEach( function ( row ) {
				var show = isMet( form, row );

				row.classList.toggle( 'is-hidden', ! show );
				row.classList.remove( 'yw-wc-toolkit-row--odd' );

				if ( show ) {
					visible++;

					if ( 1 === visible % 2 ) {
						row.classList.add( 'yw-wc-toolkit-row--odd' );
					}
				}
			} );
		} );
	}

	/**
	 * Saves on/off switches the moment they're flipped (AJAX), without the
	 * Save button. Two modes, set by the form's data-yw-autosave attribute:
	 *
	 * - "modules": the Overview tab's module switches. The switches are the
	 *   whole form, so the Save button is hidden, and the sidebar is refreshed
	 *   so the module's tab appears or disappears.
	 * - "switches": a module's own settings tab. Only the flipped switch is
	 *   saved; the Save button stays for the other fields on the tab.
	 *
	 * Requests run one after another so quick successive flips can't
	 * overwrite each other. Without this script the forms still work with a
	 * plain submit.
	 */
	function initAutosave( form ) {
		var config = window.yw_wc_toolkit_ajax;
		var mode = form.getAttribute( 'data-yw-autosave' );
		var status = form.querySelector( '.yw-wc-toolkit-autosave-status' );
		var submit = form.querySelector( '.submit' );
		var queue = Promise.resolve();
		var clearTimer = null;

		if ( ! config || ! config.ajaxurl ) {
			return;
		}

		if ( 'modules' === mode && submit ) {
			submit.hidden = true;
		}

		function setStatus( state ) {
			if ( ! status ) {
				return;
			}

			window.clearTimeout( clearTimer );
			status.className = 'yw-wc-toolkit-autosave-status' + ( state ? ' is-' + state : '' );

			if ( ! state ) {
				status.textContent = '';
			} else if ( 'saved' === state && 'switches' === mode ) {
				status.textContent = config.i18n.savedSetting;
			} else {
				status.textContent = config.i18n[ state ];
			}

			if ( 'saved' === state ) {
				clearTimer = window.setTimeout( function () {
					setStatus( '' );
				}, 2500 );
			}
		}

		function save( params ) {
			var body = new URLSearchParams();

			body.append( 'nonce', config.nonce );
			Object.keys( params ).forEach( function ( key ) {
				body.append( key, params[ key ] );
			} );

			return window.fetch( config.ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( json ) {
					if ( ! json || ! json.success ) {
						throw new Error( 'save failed' );
					}

					return json.data;
				} );
		}

		form.addEventListener( 'change', function ( event ) {
			var input = event.target;
			var match = input.name ? input.name.match( /\[([^\]]+)\]$/ ) : null;

			if ( ! match || ! input.classList.contains( 'yw-wc-toolkit-toggle' ) ) {
				return;
			}

			var enabled = input.checked;
			var params = 'modules' === mode
				? { action: 'yw_wc_toolkit_toggle_module', module: match[ 1 ], enabled: enabled ? '1' : '0' }
				: { action: 'yw_wc_toolkit_save_switch', module: form.getAttribute( 'data-yw-module' ), field: match[ 1 ], enabled: enabled ? '1' : '0' };

			setStatus( 'saving' );

			queue = queue
				.then( function () {
					return save( params );
				} )
				.then( function ( data ) {
					var sidebar = document.querySelector( '.yw-wc-toolkit-sidebar' );

					if ( 'modules' === mode && sidebar && data.sidebar ) {
						sidebar.innerHTML = data.sidebar;
					}

					setStatus( 'saved' );
				} )
				.catch( function () {
					input.checked = ! enabled;
					// Reverting programmatically fires no 'change', so let the
					// show/hide logic for dependent fields catch up.
					input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
					setStatus( 'error' );
				} );
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '.yw-wc-toolkit-settings form' ).forEach( function ( form ) {
			if ( form.hasAttribute( 'data-yw-autosave' ) ) {
				initAutosave( form );
			}

			if ( ! form.querySelector( '.yw-wc-toolkit-dep' ) ) {
				return;
			}

			form.addEventListener( 'change', function () {
				refresh( form );
			} );
			form.addEventListener( 'input', function () {
				refresh( form );
			} );
		} );
	} );
}() );
