/**
 * Where posts go: every post to every network with one click, or per network
 * all posts, only some categories, or off. Automatic LinkedIn shares and the
 * Posts list links both follow these rules.
 */
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { Button, Note, Panel, ScreenHeader } from '../components/ui';

const P = 'nhrrob-social-share-';

const ORDER = [ 'linkedin', 'x', 'facebook', 'reddit', 'medium', 'devto' ];

const LABELS = {
	linkedin: __( 'LinkedIn', 'nhrrob-social-share' ),
	x: __( 'X', 'nhrrob-social-share' ),
	facebook: __( 'Facebook', 'nhrrob-social-share' ),
	reddit: __( 'Reddit', 'nhrrob-social-share' ),
	medium: __( 'Medium', 'nhrrob-social-share' ),
	devto: __( 'dev.to', 'nhrrob-social-share' ),
};

/**
 * Only the rules a network may have: `all`, `off` or category IDs.
 *
 * @param {Object} networks Saved networks setting.
 * @return {Object} Network key => rule.
 */
function rulesOf( networks ) {
	const rules = {};

	ORDER.forEach( ( name ) => {
		const rule = networks[ name ];
		let value = 'all';

		if ( Array.isArray( rule ) ) {
			value = rule.map( Number );
		} else if ( 'off' === rule ) {
			value = 'off';
		}

		rules[ name ] = value;
	} );

	return rules;
}

export default function Where( { state, save, saving } ) {
	const [ mode, setMode ] = useState( state.settings.networks.mode );
	const [ rules, setRules ] = useState( () =>
		rulesOf( state.settings.networks )
	);
	const categories = state.categories || [];

	const setRule = ( name, value ) =>
		setRules( ( current ) => {
			let next = value;

			if ( 'categories' === value ) {
				next = Array.isArray( current[ name ] ) ? current[ name ] : [];
			}

			return { ...current, [ name ]: next };
		} );

	const toggleCategory = ( name, id ) =>
		setRules( ( current ) => {
			const rule = Array.isArray( current[ name ] )
				? current[ name ]
				: [];

			return {
				...current,
				[ name ]: rule.includes( id )
					? rule.filter( ( n ) => n !== id )
					: [ ...rule, id ],
			};
		} );

	return (
		<>
			<ScreenHeader
				title={ __( 'Where posts go', 'nhrrob-social-share' ) }
				lede={ __(
					'Which networks each post goes to, for the automatic LinkedIn share and the Posts list links alike. The rules pick a post’s networks when it is first published; a scheduled post gets them when it goes live. Each post can change them in the editor’s Social Share panel.',
					'nhrrob-social-share'
				) }
			/>
			<Panel
				title={ __(
					'Every post or per network',
					'nhrrob-social-share'
				) }
				icon="posts"
			>
				<div className={ P + 'choices' }>
					<label htmlFor={ P + 'mode-all' }>
						<input
							id={ P + 'mode-all' }
							type="radio"
							name={ P + 'where-mode' }
							checked={ 'all' === mode }
							disabled={ saving }
							onChange={ () => setMode( 'all' ) }
						/>
						<span>
							{ __(
								'Every post to every network',
								'nhrrob-social-share'
							) }
							<small>
								{ __(
									'Nothing changes on publish: every post goes to every network switched on.',
									'nhrrob-social-share'
								) }
							</small>
						</span>
					</label>
					<label htmlFor={ P + 'mode-choose' }>
						<input
							id={ P + 'mode-choose' }
							type="radio"
							name={ P + 'where-mode' }
							checked={ 'choose' === mode }
							disabled={ saving }
							onChange={ () => setMode( 'choose' ) }
						/>
						<span>
							{ __(
								'Choose per network',
								'nhrrob-social-share'
							) }
							<small>
								{ __(
									'Below, each network takes every post, only the categories you pick, or no post.',
									'nhrrob-social-share'
								) }
							</small>
						</span>
					</label>
				</div>
			</Panel>
			{ 'choose' === mode && (
				<Panel
					title={ __(
						'Networks and categories',
						'nhrrob-social-share'
					) }
					icon="hand"
				>
					<div className={ P + 'rules' }>
						{ ORDER.map( ( name ) => {
							const rule = rules[ name ];
							const selected = Array.isArray( rule )
								? 'categories'
								: rule;

							return (
								<div
									className={ P + 'rules__row' }
									key={ name }
								>
									<div className={ P + 'rules__head' }>
										<span className={ P + 'rules__name' }>
											{ LABELS[ name ] }
										</span>
										<select
											className={
												P + 'input ' + P + 'rules__pick'
											}
											aria-label={ sprintf(
												/* translators: %s: network name */
												__(
													'Posts for %s',
													'nhrrob-social-share'
												),
												LABELS[ name ]
											) }
											value={ selected }
											disabled={ saving }
											onChange={ ( e ) =>
												setRule( name, e.target.value )
											}
										>
											<option value="all">
												{ __(
													'All posts',
													'nhrrob-social-share'
												) }
											</option>
											<option value="categories">
												{ __(
													'Only these categories',
													'nhrrob-social-share'
												) }
											</option>
											<option value="off">
												{ __(
													'Off',
													'nhrrob-social-share'
												) }
											</option>
										</select>
									</div>
									{ Array.isArray( rule ) && (
										<div className={ P + 'rules__cats' }>
											{ categories.length ? (
												categories.map(
													( { id, name: cat } ) => (
														<label
															key={ id }
															htmlFor={
																P +
																'rule-' +
																name +
																'-' +
																id
															}
														>
															<input
																id={
																	P +
																	'rule-' +
																	name +
																	'-' +
																	id
																}
																type="checkbox"
																disabled={
																	saving
																}
																checked={ rule.includes(
																	id
																) }
																onChange={ () =>
																	toggleCategory(
																		name,
																		id
																	)
																}
															/>
															<span>{ cat }</span>
														</label>
													)
												)
											) : (
												<span className={ P + 'muted' }>
													{ __(
														'No categories on this site yet.',
														'nhrrob-social-share'
													) }
												</span>
											) }
										</div>
									) }
								</div>
							);
						} ) }
					</div>
					<Note>
						{ __(
							'A network set to “Only these categories” with none ticked gets no post.',
							'nhrrob-social-share'
						) }
					</Note>
				</Panel>
			) }
			<div className={ P + 'actions' }>
				<Button
					variant="primary"
					disabled={ saving }
					onClick={ () =>
						save( { networks: { mode, ...rules } } ).then(
							( next ) => {
								if ( next ) {
									setMode( next.settings.networks.mode );
									setRules(
										rulesOf( next.settings.networks )
									);
								}
							}
						)
					}
				>
					{ __( 'Save', 'nhrrob-social-share' ) }
				</Button>
			</div>
		</>
	);
}
