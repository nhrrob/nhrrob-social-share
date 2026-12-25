/**
 * NHR Social Share — the panel in the block editor's sidebar: the networks
 * this post goes to, the texts and the Reddit targets it is shared with.
 */
import { registerPlugin } from '@wordpress/plugins';
import {
	Button,
	CheckboxControl,
	TextareaControl,
	TextControl,
	SelectControl,
} from '@wordpress/components';
import { useState } from '@wordpress/element';
import { useSelect, useDispatch } from '@wordpress/data';
import {
	PluginDocumentSettingPanel,
	store as editorStore,
} from '@wordpress/editor';
import { __, sprintf } from '@wordpress/i18n';

const boot = window.nhrrobSocialShareEditor || { keys: {} };
const { keys } = boot;
const networks = boot.networks || { order: [], labels: {}, rules: {} };

/**
 * Characters as X counts them: a link is always 23.
 *
 * @param {string} text Text.
 * @return {number} Length.
 */
function xLength( text ) {
	return Array.from(
		( text || '' ).replace( /https?:\/\/\S+/g, 'x'.repeat( 23 ) )
	).length;
}

/**
 * The networks the settings rules pick for a post in these categories.
 *
 * @param {Array} categories Category IDs.
 * @return {Array} Network keys.
 */
function fromRules( categories ) {
	const chosen = ( categories || [] ).map( Number );

	return networks.order.filter( ( name ) => {
		const rule = networks.rules[ name ];

		if ( Array.isArray( rule ) ) {
			return rule.some( ( id ) => chosen.includes( Number( id ) ) );
		}

		return 'off' !== rule;
	} );
}

function Panel() {
	const meta = useSelect(
		( select ) =>
			select( editorStore ).getEditedPostAttribute( 'meta' ) || {},
		[]
	);
	const categories = useSelect(
		( select ) =>
			select( editorStore ).getEditedPostAttribute( 'categories' ) || [],
		[]
	);
	const { editPost } = useDispatch( editorStore );
	const set = ( key, value ) => editPost( { meta: { [ key ]: value } } );
	const savedNetworks = meta[ keys.networks ];
	const picked = Array.isArray( savedNetworks )
		? savedNetworks
		: fromRules( categories );
	const toggleNetwork = ( name ) =>
		set(
			keys.networks,
			picked.includes( name )
				? picked.filter( ( n ) => n !== name )
				: [ ...picked, name ]
		);
	// The field keeps what is typed; the saved list drops the empty pieces.
	const [ reddit, setReddit ] = useState(
		( meta[ keys.reddit ] || [] ).join( ', ' )
	);

	const xText = meta[ keys.xText ] || '';
	// Without its own link, X adds the post's link, which counts 23.
	const used = xLength( xText ) + ( /https?:\/\//.test( xText ) ? 0 : 24 );

	const layouts = [
		{
			value: '',
			label: __( 'Take turns (default)', 'nhrrob-social-share' ),
		},
		{ value: 'a', label: __( 'A: link card', 'nhrrob-social-share' ) },
		{
			value: 'b',
			label: __( 'B: picture, link in the text', 'nhrrob-social-share' ),
		},
		{
			value: 'c',
			label: __(
				'C: picture, link in the first comment',
				'nhrrob-social-share'
			),
		},
	];

	return (
		<PluginDocumentSettingPanel
			name="nhrrob-social-share"
			title={ __( 'Social Share', 'nhrrob-social-share' ) }
		>
			<div
				style={ { display: 'flex', flexDirection: 'column', gap: 16 } }
			>
				{ networks.order.length > 0 && (
					<div>
						<p style={ { margin: 0, fontWeight: 600 } }>
							{ __(
								'Where this post goes',
								'nhrrob-social-share'
							) }
						</p>
						<p
							style={ {
								margin: '4px 0 8px',
								fontSize: 12,
								opacity: 0.75,
							} }
						>
							{ Array.isArray( savedNetworks )
								? __(
										'Saved for this post. Untick a network to skip it, or use the rules again.',
										'nhrrob-social-share'
								  )
								: __(
										'Ticked from the rules in Settings → Social Share. Untick a network to skip it for this post only.',
										'nhrrob-social-share'
								  ) }
						</p>
						{ networks.order.map( ( name ) => (
							<CheckboxControl
								key={ name }
								__nextHasNoMarginBottom
								label={ networks.labels[ name ] || name }
								checked={ picked.includes( name ) }
								onChange={ () => toggleNetwork( name ) }
							/>
						) ) }
						{ Array.isArray( savedNetworks ) && (
							<Button
								variant="link"
								onClick={ () => set( keys.networks, null ) }
							>
								{ __( 'Use the rules', 'nhrrob-social-share' ) }
							</Button>
						) }
					</div>
				) }
				<TextareaControl
					__nextHasNoMarginBottom
					label={ __( 'LinkedIn text', 'nhrrob-social-share' ) }
					help={ __(
						'Empty: the title and the excerpt. A link of its own is posted as written.',
						'nhrrob-social-share'
					) }
					rows={ 6 }
					value={ meta[ keys.linkedinText ] || '' }
					onChange={ ( value ) => set( keys.linkedinText, value ) }
				/>
				<TextareaControl
					__nextHasNoMarginBottom
					label={ __( 'Facebook text', 'nhrrob-social-share' ) }
					help={ __(
						'Empty: the LinkedIn text. Write one for a different audience or language.',
						'nhrrob-social-share'
					) }
					rows={ 4 }
					value={ meta[ keys.facebookText ] || '' }
					onChange={ ( value ) => set( keys.facebookText, value ) }
				/>
				<TextareaControl
					__nextHasNoMarginBottom
					label={ __( 'X text', 'nhrrob-social-share' ) }
					help={ sprintf(
						/* translators: %d: characters used of 280 */
						__(
							'%d of 280 characters, with the link. Empty: the title.',
							'nhrrob-social-share'
						),
						xText ? used : 0
					) }
					rows={ 3 }
					value={ xText }
					onChange={ ( value ) => set( keys.xText, value ) }
				/>
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Reddit', 'nhrrob-social-share' ) }
					help={
						boot.reddit && boot.reddit.length
							? sprintf(
									/* translators: %s: default Reddit targets */
									__(
										'Comma separated, r/name or u/name. Empty: %s.',
										'nhrrob-social-share'
									),
									boot.reddit.join( ', ' )
							  )
							: __(
									'Comma separated, r/name or u/name. Empty: Reddit’s submit page.',
									'nhrrob-social-share'
							  )
					}
					value={ reddit }
					onChange={ ( value ) => {
						setReddit( value );
						set(
							keys.reddit,
							value
								.split( ',' )
								.map( ( name ) => name.trim() )
								.filter( Boolean )
						);
					} }
				/>
				{ boot.rotate && (
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'LinkedIn layout', 'nhrrob-social-share' ) }
						value={ meta[ keys.linkedinLayout ] || '' }
						options={ layouts }
						onChange={ ( value ) =>
							set( keys.linkedinLayout, value )
						}
					/>
				) }
			</div>
		</PluginDocumentSettingPanel>
	);
}

registerPlugin( 'nhrrob-social-share', { render: Panel } );
