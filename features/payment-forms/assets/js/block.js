/**
 * Payment Form block: editor side (ADR-0047). The form is rendered on the
 * server (ServerSideRender); this file only lets the author pick a form.
 * No HTML strings: elements are created with wp.element.createElement.
 *
 * @package Optikit
 */

( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}
	const el = wp.element.createElement;
	const __ = wp.i18n.__;
	const blockEditor = wp.blockEditor;
	const components = wp.components;
	const ServerSideRender = wp.serverSideRender;
	const config = window.optikitPaymentForms || { forms: [], manage: '' };

	function picker( props ) {
		const options = [ { value: '0', label: __( 'Choose a form…', 'optikit' ) } ].concat( ( config.forms || [] ).map( function ( form ) {
			return { value: String( form.id ), label: form.title + ' (#' + form.id + ')' };
		} ) );
		return el( components.SelectControl, {
			label: __( 'Payment form', 'optikit' ),
			value: String( props.attributes.formId || 0 ),
			options: options,
			onChange: function ( value ) {
				props.setAttributes( { formId: parseInt( value, 10 ) || 0 } );
			},
			__nextHasNoMarginBottom: true,
		} );
	}

	wp.blocks.registerBlockType( 'optikit/payment-form', {
		title: __( 'Payment Form', 'optikit' ),
		description: __( 'An OptiKit payment form: the visitor enters their details and the amount and pays online.', 'optikit' ),
		edit: function ( props ) {
			const blockProps = blockEditor.useBlockProps();
			const inspector = el( blockEditor.InspectorControls, null, el( components.PanelBody, { title: __( 'Settings', 'optikit' ) }, picker( props ) ) );
			if ( ! props.attributes.formId ) {
				return el( 'div', blockProps, inspector, el(
					components.Placeholder,
					{ icon: 'money-alt', label: __( 'Payment Form', 'optikit' ), instructions: ( config.forms || [] ).length ? __( 'Choose the form to show.', 'optikit' ) : __( 'Create a form first: OptiKit → Payment Forms.', 'optikit' ) },
					( config.forms || [] ).length ? picker( props ) : ( config.manage ? el( components.ExternalLink, { href: config.manage }, __( 'Add a form', 'optikit' ) ) : null )
				) );
			}
			return el( 'div', blockProps, inspector, el( components.Disabled, null, el( ServerSideRender, { block: 'optikit/payment-form', attributes: props.attributes } ) ) );
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
