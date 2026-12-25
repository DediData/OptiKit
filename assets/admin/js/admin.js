/**
 * OptiKit admin screen: module switches and settings (vanilla JS + wp.apiFetch).
 *
 * Builds no HTML from strings: status text is set with textContent only.
 *
 * @package Optikit
 */

( function () {
	'use strict';

	var l10n = window.optikitAdmin || {};
	var apiFetch = window.wp && window.wp.apiFetch;

	if ( ! apiFetch ) {
		return;
	}

	function setStatus( card, text ) {
		var status = card ? card.querySelector( '.optikit-card__status' ) : null;
		if ( status ) {
			status.textContent = text || '';
		}
	}

	function saveModule( id, data ) {
		if ( ! /^[a-z0-9-]+$/.test( id ) ) {
			return Promise.reject( new Error( 'Invalid module id' ) );
		}
		return apiFetch(
			{
				path: ( l10n.restUrl || 'optikit/v1/modules/' ) + id,
				method: 'POST',
				data: data
			}
		);
	}

	function onToggle( input ) {
		var id = input.getAttribute( 'data-optikit-toggle' );
		var card = input.closest( '.optikit-card' );
		var wanted = input.checked;

		input.disabled = true;
		setStatus( card, l10n.saving );

		saveModule( id, { enabled: wanted } )
			.then(
				function ( response ) {
					input.checked = !! response.enabled;
					if ( card ) {
						card.classList.toggle( 'is-enabled', !! response.enabled );
					}
					setStatus( card, response.enabled ? l10n.on : l10n.off );
				}
			)
			.catch(
				function ( error ) {
					input.checked = ! wanted;
					setStatus( card, ( error && error.message ) || l10n.failed );
				}
			)
			.finally(
				function () {
					input.disabled = false;
				}
			);
	}

	function readForm( form ) {
		var settings = {};
		Array.prototype.forEach.call(
			form.querySelectorAll( '[data-type]' ),
			function ( field ) {
				var type = field.getAttribute( 'data-type' );
				if ( 'bool' === type ) {
					settings[ field.name ] = field.checked;
				} else if ( 'int' === type ) {
					settings[ field.name ] = parseInt( field.value, 10 ) || 0;
				} else {
					settings[ field.name ] = field.value;
				}
			}
		);
		return settings;
	}

	function onSubmit( form ) {
		var id = form.getAttribute( 'data-optikit-settings' );
		var card = form.closest( '.optikit-card' );
		var button = form.querySelector( '[type="submit"]' );

		if ( button ) {
			button.disabled = true;
		}
		setStatus( card, l10n.saving );

		saveModule( id, { settings: readForm( form ) } )
			.then(
				function () {
					setStatus( card, l10n.saved );
				}
			)
			.catch(
				function ( error ) {
					setStatus( card, ( error && error.message ) || l10n.failed );
				}
			)
			.finally(
				function () {
					if ( button ) {
						button.disabled = false;
					}
				}
			);
	}

	document.addEventListener(
		'change',
		function ( event ) {
			var target = event.target;
			if ( target instanceof HTMLInputElement && target.hasAttribute( 'data-optikit-toggle' ) ) {
				onToggle( target );
			}
		}
	);

	document.addEventListener(
		'submit',
		function ( event ) {
			var form = event.target;
			if ( form instanceof HTMLFormElement && form.hasAttribute( 'data-optikit-settings' ) ) {
				event.preventDefault();
				onSubmit( form );
			}
		}
	);
}() );
