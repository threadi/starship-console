/**
 * Block bindings source "starship-console/site-status" for the editor.
 *
 * Shows the current values in bound blocks (WordPress 6.7 and later) and offers them in the panel
 * "Attributes" of paragraphs, headings and buttons (WordPress 6.9 and later). The values and labels
 * come from PHP (window.starshipConsoleSiteStatus); the website gets its values from PHP directly.
 *
 * @package starship-console
 */
( function () {
	'use strict';

	const config = window.starshipConsoleSiteStatus;
	if ( ! config || ! window.wp || ! window.wp.blocks || 'function' !== typeof window.wp.blocks.registerBlockBindingsSource ) {
		return;
	}

	window.wp.blocks.registerBlockBindingsSource( {
		name: config.source,

		/**
		 * Return the values of all bound attributes of a block.
		 *
		 * @param {Object} props          The properties.
		 * @param {Object} props.bindings The bindings of the block: attribute => { args: { key } }.
		 * @return {Object} Attribute => value.
		 */
		getValues( { bindings } ) {
			const values = {};
			Object.keys( bindings ).forEach( ( attribute ) => {
				const key = bindings[ attribute ]?.args?.key;
				values[ attribute ] = Object.prototype.hasOwnProperty.call( config.values, key ) ? config.values[ key ] : key;
			} );
			return values;
		},

		/**
		 * Return the values which can be selected in the panel "Attributes".
		 *
		 * @return {Array<Object>} The fields.
		 */
		getFieldsList() {
			return config.fields.map( ( field ) => ( {
				label: field.label,
				type: 'string',
				args: { key: field.key },
			} ) );
		},
	} );
} )();
