/**
 * Memzu blocks — server-rendered wrappers around the shortcodes.
 */
( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.blocks ) {
		return;
	}
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var SSR = wp.serverSideRender;
	var Inspector = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var C = wp.components;
	var DATA = window.MEMZU_BLOCKS || { forms: [] };

	var icon = el( 'svg', { viewBox: '0 0 24 24', width: 24, height: 24, fill: 'none', stroke: 'currentColor', strokeWidth: 1.8, strokeLinecap: 'round', strokeLinejoin: 'round' }, el( 'circle', { cx: 9, cy: 8, r: 3.5 } ), el( 'path', { d: 'M2.5 20a6.5 6.5 0 0 1 13 0' } ), el( 'path', { d: 'm16 11 2 2 4-4' } ) );

	function formPicker( type, props ) {
		var options = [ { value: 0, label: __( 'Default form', 'memzu-membership' ) } ].concat( DATA.forms.filter( function ( f ) {
			return f.type === type;
		} ).map( function ( f ) {
			return { value: f.value, label: f.label };
		} ) );
		return el( Inspector, {}, el( C.PanelBody, { title: __( 'Form', 'memzu-membership' ) }, el( C.SelectControl, {
			label: __( 'Which form', 'memzu-membership' ),
			value: props.attributes.id,
			options: options,
			onChange: function ( v ) {
				props.setAttributes( { id: parseInt( v, 10 ) } );
			},
		} ) ) );
	}

	// Block list and titles come from PHP (Memzu_Blocks::blocks()).
	var defs = DATA.blocks || {};

	Object.keys( defs ).forEach( function ( name ) {
		var d = defs[ name ];
		wp.blocks.registerBlockType( 'memzu/' + name, {
			apiVersion: 3,
			title: d.title,
			category: 'widgets',
			icon: icon,
			edit: function ( props ) {
				var blockProps = useBlockProps();
				var controls = null;
				if ( d.form ) {
					controls = formPicker( d.form, props );
				} else if ( d.perPage ) {
					controls = el( Inspector, {}, el( C.PanelBody, { title: d.title }, el( C.RangeControl, { label: d.perPageLabel || __( 'Items per page', 'memzu-membership' ), min: 3, max: 48, value: props.attributes.per_page, onChange: function ( v ) {
						props.setAttributes( { per_page: v } );
					} } ) ) );
				} else if ( d.heading ) {
					controls = el( Inspector, {}, el( C.PanelBody, { title: __( 'Pricing', 'memzu-membership' ) }, el( C.TextControl, { label: __( 'Heading', 'memzu-membership' ), value: props.attributes.heading, onChange: function ( v ) {
						props.setAttributes( { heading: v } );
					} } ) ) );
				}
				return el( 'div', blockProps, controls, el( C.Disabled, {}, el( SSR, { block: 'memzu/' + name, attributes: props.attributes } ) ) );
			},
			save: function () {
				return null;
			},
		} );
	} );
} )( window.wp );
