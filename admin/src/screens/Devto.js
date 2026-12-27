/**
 * dev.to: the author's API key, the connection test and how posts are sent to
 * dev.to's API.
 */
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import api from '../api';
import {
	Button,
	External,
	Field,
	Note,
	Panel,
	Pill,
	ScreenHeader,
} from '../components/ui';
import { useToast } from '../components/ToastProvider';

const P = 'nhrrob-social-share-';

export default function Devto( { state, save, refresh, saving } ) {
	const { devto } = state;
	const [ key, setKey ] = useState( '' );
	const [ testing, setTesting ] = useState( false );
	const toast = useToast();

	let status = (
		<Pill tone="off">{ __( 'No API key', 'nhrrob-social-share' ) }</Pill>
	);
	if ( devto.key ) {
		status =
			devto.name || devto.username ? (
				<Pill tone="ok">
					{ __( 'Connected', 'nhrrob-social-share' ) }
				</Pill>
			) : (
				<Pill tone="warn">
					{ __( 'Key saved', 'nhrrob-social-share' ) }
				</Pill>
			);
	}

	let account = '';
	if ( devto.name ) {
		account = devto.username
			? devto.name + ' (@' + devto.username + ')'
			: devto.name;
	} else if ( devto.username ) {
		account = '@' + devto.username;
	}

	const test = () => {
		setTesting( true );
		const ready = key
			? save( { devto_key: key } )
			: Promise.resolve( state );

		Promise.resolve( ready )
			.then( ( next ) => {
				if ( ! next ) {
					return null;
				}

				return api( '/devto/test', 'POST', {} ).then( ( me ) => {
					setKey( '' );
					refresh();
					toast(
						sprintf(
							/* translators: %s: dev.to account name */
							__(
								'Connected to dev.to as %s.',
								'nhrrob-social-share'
							),
							me.name || me.username
						)
					);
				} );
			} )
			.catch( ( e ) => toast( e.message || String( e ), 'error' ) )
			.finally( () => setTesting( false ) );
	};

	return (
		<>
			<ScreenHeader
				title={ __( 'dev.to', 'nhrrob-social-share' ) }
				lede={ __(
					'Shares each post for dev.to through its API with your own API key. The key stays on this site; nothing passes through another service.',
					'nhrrob-social-share'
				) }
			/>
			<div className={ P + 'two' }>
				<Panel
					title={ __( 'Connection', 'nhrrob-social-share' ) }
					icon="key"
					meta={ status }
				>
					{ devto.key ? (
						<p>
							{ account
								? sprintf(
										/* translators: %s: dev.to account name and username */
										__(
											'Connected as %s.',
											'nhrrob-social-share'
										),
										account
								  )
								: __(
										'The key is saved. Press Test to check it and show the account.',
										'nhrrob-social-share'
								  ) }
						</p>
					) : (
						<p>
							{ __(
								'Save your dev.to API key to share posts through the API.',
								'nhrrob-social-share'
							) }
						</p>
					) }
					{ 'production' !== devto.environment && (
						<Note tone="warn">
							{ sprintf(
								/* translators: %s: environment type, such as staging */
								__(
									'This site’s environment type is “%s”, so posts are not shared on dev.to by themselves here. Only a production site shares automatically.',
									'nhrrob-social-share'
								),
								devto.environment
							) }
						</Note>
					) }
					<Field
						id={ P + 'devto-key' }
						label={ __( 'API key', 'nhrrob-social-share' ) }
						help={
							devto.key
								? __(
										'Saved. Leave empty to keep it; it is never shown again.',
										'nhrrob-social-share'
								  )
								: ''
						}
					>
						<input
							id={ P + 'devto-key' }
							type="password"
							className={ P + 'input is-mono' }
							value={ key }
							autoComplete="new-password"
							onChange={ ( e ) => setKey( e.target.value ) }
						/>
					</Field>
					<div className={ P + 'actions' }>
						<Button
							variant="primary"
							disabled={ saving || testing }
							onClick={ () =>
								save( { devto_key: key } ).then( ( next ) =>
									next ? setKey( '' ) : null
								)
							}
						>
							{ __( 'Save API key', 'nhrrob-social-share' ) }
						</Button>
						<Button
							disabled={
								saving || testing || ( ! key && ! devto.key )
							}
							onClick={ test }
						>
							{ testing
								? __( 'Testing…', 'nhrrob-social-share' )
								: __( 'Test', 'nhrrob-social-share' ) }
						</Button>
					</div>
				</Panel>
				<Panel
					title={ __( 'Sharing', 'nhrrob-social-share' ) }
					icon="share"
				>
					<p>
						{ __(
							'A post goes to dev.to once, the first time it is published on a production site, or when you choose “Share on dev.to” in the Posts list. It is published at once, with its canonical URL pointing back to your site, up to four tags and its picture.',
							'nhrrob-social-share'
						) }
					</p>
					<p className={ P + 'field__help' }>
						{ __(
							'Only posts in the categories ticked under Share by hand → Posts for dev.to are sent, and dev.to must be ticked there. Without a key, the Posts list keeps “Copy to dev.to”.',
							'nhrrob-social-share'
						) }
					</p>
				</Panel>
			</div>
			<Panel
				title={ __( 'Your dev.to API key', 'nhrrob-social-share' ) }
				icon="settings"
			>
				<ol className={ P + 'steps' }>
					<li>
						<External href="https://dev.to/settings/extensions">
							{ __(
								'Open dev.to Settings → Extensions',
								'nhrrob-social-share'
							) }
						</External>{ ' ' }
						{ __(
							'and generate an API key under DEV API Keys.',
							'nhrrob-social-share'
						) }
					</li>
					<li>
						{ __(
							'Paste the key here, save, then press Test. dev.to answers with the account name when the key works.',
							'nhrrob-social-share'
						) }
					</li>
					<li>
						{ __(
							'dev.to allows 10 new articles per 30 seconds (30 updates per 30 seconds). Each post is sent once; a failure is retried once automatically, then shown in the Posts list to retry there.',
							'nhrrob-social-share'
						) }
					</li>
				</ol>
			</Panel>
		</>
	);
}
