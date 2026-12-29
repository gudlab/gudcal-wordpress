import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
	Notice,
	Spinner,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

const MODE_OPTIONS = [
	{ label: __( 'Inline calendar', 'gudcal' ), value: 'inline' },
	{ label: __( 'Popup button', 'gudcal' ), value: 'popup' },
	{ label: __( 'Floating button', 'gudcal' ), value: 'floating' },
];

const THEME_OPTIONS = [
	{ label: __( 'Auto', 'gudcal' ), value: 'auto' },
	{ label: __( 'Light', 'gudcal' ), value: 'light' },
	{ label: __( 'Dark', 'gudcal' ), value: 'dark' },
];

const POSITION_OPTIONS = [
	{ label: __( 'Bottom right', 'gudcal' ), value: 'bottom-right' },
	{ label: __( 'Bottom left', 'gudcal' ), value: 'bottom-left' },
	{ label: __( 'Top right', 'gudcal' ), value: 'top-right' },
	{ label: __( 'Top left', 'gudcal' ), value: 'top-left' },
];

function getEditorConfig() {
	return (
		window.gudcalEditor || {
			hasApiKey: false,
			defaultUsername: '',
			eventTypesPath: '/gudcal/v1/event-types',
		}
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		username,
		eventSlug,
		mode,
		theme,
		brandColor,
		hideDetails,
		buttonText,
		buttonColor,
		position,
		height,
	} = attributes;

	const config = getEditorConfig();
	const [ eventTypes, setEventTypes ] = useState( [] );
	const [ loadingTypes, setLoadingTypes ] = useState( false );
	const [ typesError, setTypesError ] = useState( '' );

	useEffect( () => {
		if ( ! config.hasApiKey ) {
			return;
		}
		let cancelled = false;
		setLoadingTypes( true );
		setTypesError( '' );
		apiFetch( { path: config.eventTypesPath } )
			.then( ( data ) => {
				if ( cancelled ) {
					return;
				}
				const list = ( data && data.eventTypes ) || [];
				setEventTypes( Array.isArray( list ) ? list : [] );
			} )
			.catch( () => {
				if ( ! cancelled ) {
					setTypesError(
						__(
							'Could not load event types from GudCal. Enter a slug instead.',
							'gudcal'
						)
					);
				}
			} )
			.finally( () => {
				if ( ! cancelled ) {
					setLoadingTypes( false );
				}
			} );
		return () => {
			cancelled = true;
		};
	}, [ config.hasApiKey, config.eventTypesPath ] );

	const displayUsername = username || config.defaultUsername || '';
	const displayEvent = eventSlug || __( 'all public events', 'gudcal' );
	const modeLabel =
		MODE_OPTIONS.find( ( option ) => option.value === mode )?.label || mode;

	const eventOptions = [
		{
			label: __( 'All public events (profile)', 'gudcal' ),
			value: '',
		},
		...eventTypes.map( ( type ) => ( {
			label:
				type.title +
				( type.duration
					? ` (${ type.duration } ${ __( 'min', 'gudcal' ) })`
					: '' ) +
				( type.isActive === false
					? ` - ${ __( 'inactive', 'gudcal' ) }`
					: '' ),
			value: type.slug,
		} ) ),
	];

	const blockProps = useBlockProps( {
		className: 'gudcal-editor-preview',
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Booking', 'gudcal' ) }
					initialOpen={ true }
				>
					<TextControl
						label={ __( 'Username', 'gudcal' ) }
						value={ username }
						onChange={ ( value ) =>
							setAttributes( { username: value } )
						}
						help={
							config.defaultUsername
								? __(
										'Leave blank to use the default username from Settings → GudCal.',
										'gudcal'
								  )
								: __(
										'Your GudCal username. You can also set a site-wide default under Settings → GudCal.',
										'gudcal'
								  )
						}
						placeholder={ config.defaultUsername || 'jane' }
					/>
					{ config.hasApiKey && loadingTypes && <Spinner /> }
					{ config.hasApiKey && typesError && (
						<Notice status="warning" isDismissible={ false }>
							{ typesError }
						</Notice>
					) }
					{ config.hasApiKey &&
					! loadingTypes &&
					eventTypes.length > 0 &&
					! typesError ? (
						<SelectControl
							label={ __( 'Event type', 'gudcal' ) }
							value={ eventSlug }
							options={ eventOptions }
							onChange={ ( value ) =>
								setAttributes( { eventSlug: value } )
							}
						/>
					) : (
						<TextControl
							label={ __( 'Event slug', 'gudcal' ) }
							value={ eventSlug }
							onChange={ ( value ) =>
								setAttributes( { eventSlug: value } )
							}
							help={ __(
								'Leave blank to show the public profile. Example: intro-call',
								'gudcal'
							) }
						/>
					) }
					<SelectControl
						label={ __( 'Mode', 'gudcal' ) }
						value={ mode }
						options={ MODE_OPTIONS }
						onChange={ ( value ) =>
							setAttributes( { mode: value } )
						}
					/>
				</PanelBody>
				<PanelBody
					title={ __( 'Appearance', 'gudcal' ) }
					initialOpen={ false }
				>
					<SelectControl
						label={ __( 'Theme', 'gudcal' ) }
						value={ theme }
						options={ THEME_OPTIONS }
						onChange={ ( value ) =>
							setAttributes( { theme: value } )
						}
					/>
					<TextControl
						label={ __( 'Brand colour', 'gudcal' ) }
						value={ brandColor }
						onChange={ ( value ) =>
							setAttributes( { brandColor: value } )
						}
						help={ __(
							'Hex colour, for example #0069FF.',
							'gudcal'
						) }
						placeholder="#0069FF"
					/>
					{ mode === 'inline' && (
						<>
							<ToggleControl
								label={ __(
									'Hide host and event details',
									'gudcal'
								) }
								checked={ hideDetails }
								onChange={ ( value ) =>
									setAttributes( { hideDetails: value } )
								}
							/>
							<TextControl
								label={ __( 'Height', 'gudcal' ) }
								value={ height }
								onChange={ ( value ) =>
									setAttributes( { height: value } )
								}
								help={ __(
									'CSS height such as 700px, or auto.',
									'gudcal'
								) }
							/>
						</>
					) }
					{ ( mode === 'popup' || mode === 'floating' ) && (
						<>
							<TextControl
								label={ __( 'Button text', 'gudcal' ) }
								value={ buttonText }
								onChange={ ( value ) =>
									setAttributes( { buttonText: value } )
								}
							/>
							<TextControl
								label={ __( 'Button colour', 'gudcal' ) }
								value={ buttonColor }
								onChange={ ( value ) =>
									setAttributes( { buttonColor: value } )
								}
							/>
						</>
					) }
					{ mode === 'floating' && (
						<SelectControl
							label={ __( 'Position', 'gudcal' ) }
							value={ position }
							options={ POSITION_OPTIONS }
							onChange={ ( value ) =>
								setAttributes( { position: value } )
							}
						/>
					) }
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<div className="gudcal-editor-placeholder">
					<p className="gudcal-editor-placeholder__title">
						{ __( 'GudCal booking', 'gudcal' ) }
					</p>
					<p className="gudcal-editor-placeholder__meta">
						{ modeLabel }
						{ ' · ' }
						{ displayUsername || __( 'no username set', 'gudcal' ) }
						{ ' · ' }
						{ displayEvent }
					</p>
					<p className="gudcal-editor-placeholder__hint">
						{ __(
							'The live calendar loads on the published page. Use the sidebar to change username, event, and mode.',
							'gudcal'
						) }
					</p>
				</div>
			</div>
		</>
	);
}
