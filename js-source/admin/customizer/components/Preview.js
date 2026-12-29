/**
 * Live preview: the server renders the real box template with the unsaved values; the frame shows it with the
 * theme's styles and the builder script, so the steppers and counter work as on the store.
 */
import { useEffect, useMemo, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Spinner } from '@wordpress/components';
import { buildDocument } from '../frame';

// A desktop page at most as wide as common theme layouts, and a phone.
const DESKTOP_WIDTH = 1200;
const DESKTOP_MIN = 800;
const PHONE_WIDTH = 375;

// Sizes from box.css and the sample page, to work out how wide a page the chosen columns need.
const CARD_MIN = 136;
const GRID_GAP = 16;
const PAGE_PADDING = 48;
const IMAGE_GAP = 28;
const SUMMARY_SHARE = 0.8;

/**
 * The narrowest desktop page that still shows the chosen columns, so the preview is shrunk only as far as it must.
 *
 * @param {Object} values Unsaved layout values.
 * @return {number} Page width in pixels.
 */
function desktopWidth( values ) {
	if ( values.layout === 'list' ) {
		return DESKTOP_MIN;
	}

	const columns = Math.min( 6, Math.max( 2, parseInt( values.columns, 10 ) || 4 ) );
	const grid = ( columns * ( CARD_MIN + GRID_GAP ) ) - GRID_GAP + 8;
	// Full width: the grid spans the page. Beside the image: the summary column gets 80% of the page, less the gap.
	const page = values.position === 'wide' ? grid : ( grid + IMAGE_GAP ) / SUMMARY_SHARE;

	return Math.min( DESKTOP_WIDTH, Math.max( DESKTOP_MIN, Math.ceil( page + PAGE_PADDING ) ) );
}
const DEBOUNCE_MS = 250;
const CACHE_LIMIT = 40;
const cache = new Map();

function remember( key, data ) {
	cache.delete( key );
	cache.set( key, data );
	if ( cache.size > CACHE_LIMIT ) {
		cache.delete( cache.keys().next().value );
	}
}

function fetchPreview( config, values, sample, signal ) {
	const body = new URLSearchParams();
	body.set( 'action', config.ajax.action );
	body.set( 'nonce', config.ajax.nonce );
	body.set( 'preview[sample]', sample );
	Object.entries( values ).forEach( ( [ key, value ] ) => body.set( `values[${ key }]`, value === null || value === undefined ? '' : String( value ) ) );

	return window.fetch( config.ajax.url, { method: 'POST', credentials: 'same-origin', body, signal } )
		.then( ( response ) => response.json() )
		.then( ( json ) => {
			if ( ! json || ! json.success || typeof json.data.fragment !== 'string' ) {
				throw new Error( 'preview failed' );
			}
			return json.data;
		} );
}

export function Preview( { config, values, sample = 'per_item', footer = null } ) {
	const [ device, setDevice ] = useState( 'desktop' );
	const [ response, setResponse ] = useState( null );
	const [ loading, setLoading ] = useState( true );
	const [ failed, setFailed ] = useState( false );
	const frameRef = useRef( null );
	const key = JSON.stringify( [ sample, values ] );

	useEffect( () => {
		if ( cache.has( key ) ) {
			setResponse( cache.get( key ) );
			setFailed( false );
			return () => {};
		}

		const controller = new window.AbortController();
		setLoading( true );
		const timer = setTimeout( () => {
			fetchPreview( config, values, sample, controller.signal )
				.then( ( data ) => {
					// The skeleton needs the position this response was rendered for.
					const entry = { ...data, position: values.position };
					remember( key, entry );
					setResponse( entry );
					setFailed( false );
				} )
				.catch( ( error ) => {
					if ( error.name !== 'AbortError' ) {
						setFailed( true );
						setLoading( false );
					}
				} );
		}, DEBOUNCE_MS );

		return () => {
			clearTimeout( timer );
			controller.abort();
		};
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ key ] );

	const document = useMemo( () => ( response === null ? null : buildDocument( config, response ) ), [ config, response ] );

	// Desktop renders a page wide enough for the chosen columns (a narrow panel alone would show fewer) and shrinks it
	// to the panel only when the panel is narrower; a wider panel shows it at full size. Phone renders at phone width.
	const [ panelWidth, setPanelWidth ] = useState( 0 );
	const [ frameHeight, setFrameHeight ] = useState( 320 );
	const viewportRef = useRef( null );

	useEffect( () => {
		const node = viewportRef.current;
		if ( ! node || ! window.ResizeObserver ) {
			return () => {};
		}
		const observer = new window.ResizeObserver( ( entries ) => setPanelWidth( entries[ 0 ].contentRect.width ) );
		observer.observe( node );
		return () => observer.disconnect();
	}, [] );

	const frameWidth = device === 'phone' ? PHONE_WIDTH : Math.min( DESKTOP_WIDTH, Math.max( desktopWidth( values ), Math.floor( panelWidth ) ) );
	const scale = device === 'phone' || ! panelWidth ? 1 : Math.min( 1, panelWidth / frameWidth );

	// Fit the frame to its content, and again when the builder inside changes height.
	const onFrameLoad = () => {
		const frame = frameRef.current;
		setLoading( false );
		try {
			const doc = frame.contentDocument;
			const fit = () => {
				const height = Math.max( 320, Math.ceil( doc.documentElement.getBoundingClientRect().height ) + 2 );
				frame.style.height = `${ height }px`;
				setFrameHeight( height );
			};
			fit();
			if ( window.ResizeObserver ) {
				new window.ResizeObserver( fit ).observe( doc.body );
			}
		} catch ( e ) {}
	};

	return (
		<div className="u2code-bab-cz-preview" aria-busy={ loading ? 'true' : 'false' }>
			<div className={ `u2code-bab-cz-preview__browser u2code-bab-cz-preview__browser--${ device }` }>
				<div className="u2code-bab-cz-preview__bar">
					<i aria-hidden="true" /><i aria-hidden="true" /><i aria-hidden="true" />
					<span className="u2code-bab-cz-preview__bar-label" aria-hidden="true">{ __( 'Product page', 'u2code-build-a-box-for-woocommerce' ) }</span>
					<span className="u2code-bab-cz-preview__devices" role="group" aria-label={ __( 'Preview size', 'u2code-build-a-box-for-woocommerce' ) }>
						{ [
							[ 'desktop', __( 'Desktop', 'u2code-build-a-box-for-woocommerce' ) ],
							[ 'phone', __( 'Phone', 'u2code-build-a-box-for-woocommerce' ) ],
						].map( ( [ value, label ] ) => (
							<button
								key={ value }
								type="button"
								className={ `u2code-bab-cz-preview__device${ device === value ? ' is-active' : '' }` }
								aria-pressed={ device === value ? 'true' : 'false' }
								onClick={ () => setDevice( value ) }
							>
								{ label }
							</button>
						) ) }
					</span>
				</div>
				<div className="u2code-bab-cz-preview__viewport" ref={ viewportRef } style={ document !== null ? { height: `${ Math.ceil( frameHeight * scale ) }px` } : undefined }>
					{ document !== null && (
						<iframe
							ref={ frameRef }
							className="u2code-bab-cz-preview__frame"
							title={ __( 'Box builder preview', 'u2code-build-a-box-for-woocommerce' ) }
							srcDoc={ document }
							scrolling="no"
							onLoad={ onFrameLoad }
							style={ {
								width: `${ frameWidth }px`,
								transform: scale < 1 ? `scale(${ scale })` : undefined,
								transformOrigin: '0 0',
							} }
						/>
					) }
				</div>
				{ document === null && <div className="u2code-bab-cz-preview__placeholder" /> }
				{ loading && (
					<div className="u2code-bab-cz-preview__loading">
						<Spinner />
					</div>
				) }
				{ footer }
			</div>
			{ failed && <p className="u2code-bab-cz-preview__note">{ __( 'The preview could not be rendered.', 'u2code-build-a-box-for-woocommerce' ) }</p> }
			{ ! failed && <p className="u2code-bab-cz-preview__note">{ __( 'A sample box with six items. Your product pages may look a little different, depending on your theme.', 'u2code-build-a-box-for-woocommerce' ) }</p> }
		</div>
	);
}
