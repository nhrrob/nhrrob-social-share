/**
 * Share by hand: the default Reddit targets and the rotating layouts. Which
 * posts get which link is set in Where posts go.
 */
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { Button, Field, Note, Panel, ScreenHeader } from '../components/ui';

const P = 'nhrrob-social-share-';

export default function Hand( { state, save, saving } ) {
	const [ reddit, setReddit ] = useState(
		state.settings.reddit.join( ', ' )
	);
	const [ rotate, setRotate ] = useState( state.settings.rotate );

	return (
		<>
			<ScreenHeader
				title={ __( 'Share by hand', 'nhrrob-social-share' ) }
				lede={ __(
					'Where an API costs money, is not allowed or removes links, the Posts list opens the network’s own page with the post filled in, and you press Post. Which networks each post gets is set in Where posts go. Once used, a link reads “again”; paste where it was posted into the post’s “Shared on” box to link to it.',
					'nhrrob-social-share'
				) }
			/>
			<div className={ P + 'two' }>
				<Panel
					title={ __( 'Reddit targets', 'nhrrob-social-share' ) }
					icon="hand"
				>
					<Field
						id={ P + 'reddit' }
						label={ __(
							'Subreddits and profiles for every post',
							'nhrrob-social-share'
						) }
						help={ __(
							'Comma separated: r/Wordpress for a subreddit, u/yourname for your own profile. A post can name its own in the editor. Empty: one link to Reddit’s submit page, where you pick.',
							'nhrrob-social-share'
						) }
					>
						<input
							id={ P + 'reddit' }
							className={ P + 'input is-mono' }
							value={ reddit }
							placeholder="u/yourname, r/Wordpress"
							onChange={ ( e ) => setReddit( e.target.value ) }
						/>
					</Field>
					<Note>
						{ __(
							'Most subreddits remove links from accounts that only post their own. A profile post reaches your followers.',
							'nhrrob-social-share'
						) }
					</Note>
				</Panel>
				<Panel
					title={ __( 'Layouts', 'nhrrob-social-share' ) }
					icon="results"
				>
					<div className={ P + 'choices' }>
						<label htmlFor={ P + 'rotate' }>
							<input
								id={ P + 'rotate' }
								type="checkbox"
								checked={ rotate }
								onChange={ () => setRotate( ! rotate ) }
							/>
							<span>
								{ __(
									'Take turns between three layouts',
									'nhrrob-social-share'
								) }
								<small>
									{ __(
										'On LinkedIn, X and Facebook: A link card; B picture, link in the text; C picture, link in the first comment (on X, in a reply). Results shows which brings readers. Off: always A.',
										'nhrrob-social-share'
									) }
								</small>
							</span>
						</label>
					</div>
				</Panel>
			</div>
			<div className={ P + 'actions' }>
				<Button
					variant="primary"
					disabled={ saving }
					onClick={ () =>
						save( {
							reddit: reddit
								.split( ',' )
								.map( ( s ) => s.trim() )
								.filter( Boolean ),
							rotate,
						} ).then( ( next ) =>
							next
								? setReddit( next.settings.reddit.join( ', ' ) )
								: null
						)
					}
				>
					{ __( 'Save', 'nhrrob-social-share' ) }
				</Button>
			</div>
		</>
	);
}
