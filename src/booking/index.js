import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import Edit from './edit';
import metadata from './block.json';
import './editor.scss';

registerBlockType( metadata.name, {
	title: __( 'GudCal Booking', 'gudcal' ),
	description: __(
		'Embed a GudCal booking calendar, popup, or floating button.',
		'gudcal'
	),
	edit: Edit,
	save: () => null,
} );
