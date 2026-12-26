/**
 * Jalali date picker in the block editor (ADR-0025).
 *
 * A row in the Summary/Status panel (PluginPostStatusInfo slot) shows the
 * publish date in the Jalali calendar; "Change" opens fields for a Jalali
 * date and time that are written with editPost( { date } ) as the same local
 * Gregorian date string core uses. No core component is patched.
 *
 * @package Optikit
 */

( function ( wp ) {
	'use strict';

	const J = window.optikitJalali;
	const data = window.optikitJalaliPicker || {};
	const i18n = data.i18n || {};
	const months = data.months || [];
	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.data || ! J ) {
		return;
	}
	const Slot = ( wp.editor && wp.editor.PluginPostStatusInfo ) || ( wp.editPost && wp.editPost.PluginPostStatusInfo );
	if ( ! Slot ) {
		return;
	}
	const el = wp.element.createElement;
	const useState = wp.element.useState;
	const components = wp.components;

	function pad( value ) {
		return ( value < 10 ? '0' : '' ) + value;
	}

	function show( value ) {
		return 'latin' === data.digits ? String( value ) : J.persianDigits( value );
	}

	/**
	 * Parses core's local date string (YYYY-MM-DDTHH:MM:SS).
	 *
	 * @param {string} value Date string.
	 * @return {Object|null} { jy, jm, jd, h, i } or null.
	 */
	function parse( value ) {
		const m = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec( String( value || '' ) );
		if ( ! m ) {
			return null;
		}
		const j = J.toJalali( parseInt( m[ 1 ], 10 ), parseInt( m[ 2 ], 10 ), parseInt( m[ 3 ], 10 ) );
		return { jy: j[ 0 ], jm: j[ 1 ], jd: j[ 2 ], h: parseInt( m[ 4 ], 10 ), i: parseInt( m[ 5 ], 10 ) };
	}

	function label( parts ) {
		return show( parts.jd ) + ' ' + months[ parts.jm - 1 ] + ' ' + show( parts.jy ) + '، ' + show( pad( parts.h ) + ':' + pad( parts.i ) );
	}

	function Editor( props ) {
		const start = props.parts;
		const state = useState( {
			jy: String( start.jy ),
			jm: String( start.jm ),
			jd: String( start.jd ),
			h: String( start.h ),
			i: String( start.i ),
		} );
		const values = state[ 0 ];
		const setValues = state[ 1 ];
		const errorState = useState( '' );

		function set( key ) {
			return function ( value ) {
				const next = Object.assign( {}, values );
				next[ key ] = value;
				setValues( next );
			};
		}

		function apply() {
			const jy = J.toNumber( values.jy );
			const jm = parseInt( values.jm, 10 );
			const jd = J.toNumber( values.jd );
			const h = J.toNumber( values.h );
			const i = J.toNumber( values.i );
			let g;
			try {
				g = J.toGregorian( jy, jm, jd );
			} catch ( e ) {
				errorState[ 1 ]( i18n.invalid );
				return;
			}
			if ( isNaN( h ) || isNaN( i ) || h > 23 || i > 59 ) {
				errorState[ 1 ]( i18n.invalid );
				return;
			}
			props.onApply( g[ 0 ] + '-' + pad( g[ 1 ] ) + '-' + pad( g[ 2 ] ) + 'T' + pad( h ) + ':' + pad( i ) + ':00' );
		}

		function field( key, text, extra ) {
			return el( components.TextControl, Object.assign( {
				label: text,
				value: values[ key ],
				onChange: set( key ),
				dir: 'ltr',
				inputMode: 'numeric',
				__nextHasNoMarginBottom: true,
			}, extra || {} ) );
		}

		return el( 'div', { className: 'optikit-jalali-block-picker' },
			el( 'div', { className: 'optikit-jalali-block-picker__row' },
				field( 'jd', i18n.day ),
				el( components.SelectControl, {
					label: i18n.month,
					value: values.jm,
					options: months.map( function ( name, index ) {
						return { label: name, value: String( index + 1 ) };
					} ),
					onChange: set( 'jm' ),
					__nextHasNoMarginBottom: true,
				} ),
				field( 'jy', i18n.year )
			),
			el( 'div', { className: 'optikit-jalali-block-picker__row' },
				field( 'h', i18n.hour ),
				field( 'i', i18n.minute )
			),
			errorState[ 0 ] ? el( 'p', { className: 'optikit-jalali-block-picker__error', role: 'alert' }, errorState[ 0 ] ) : null,
			el( 'div', { className: 'optikit-jalali-block-picker__actions' },
				el( components.Button, { variant: 'primary', onClick: apply }, i18n.apply ),
				el( components.Button, { variant: 'tertiary', onClick: props.onClose }, i18n.cancel )
			)
		);
	}

	function JalaliDate() {
		const date = wp.data.useSelect( function ( select ) {
			const editor = select( 'core/editor' );
			return editor.isEditedPostDateFloating && editor.isEditedPostDateFloating() ? '' : editor.getEditedPostAttribute( 'date' );
		}, [] );
		const open = useState( false );
		const editPost = wp.data.useDispatch( 'core/editor' ).editPost;
		const now = new Date();
		const parts = parse( date ) || parse( now.getFullYear() + '-' + pad( now.getMonth() + 1 ) + '-' + pad( now.getDate() ) + 'T' + pad( now.getHours() ) + ':' + pad( now.getMinutes() ) );
		const current = parse( date );
		return el( Slot, null,
			el( 'div', { className: 'optikit-jalali-block-date' },
				el( 'div', { className: 'optikit-jalali-block-date__head' },
					el( 'span', { className: 'optikit-jalali-block-date__label' }, i18n.legend ),
					el( 'span', { className: 'optikit-jalali-block-date__value', dir: 'auto' }, current ? label( current ) : i18n.immediately ),
					el( components.Button, {
						variant: 'link',
						'aria-expanded': open[ 0 ],
						onClick: function () {
							open[ 1 ]( ! open[ 0 ] );
						},
					}, i18n.change )
				),
				open[ 0 ] ? el( Editor, {
					parts: parts,
					onClose: function () {
						open[ 1 ]( false );
					},
					onApply: function ( value ) {
						editPost( { date: value } );
						open[ 1 ]( false );
					},
				} ) : null
			)
		);
	}

	wp.plugins.registerPlugin( 'optikit-jalali-date', { render: JalaliDate } );
}( window.wp ) );
