/**
 * Generic customizer controls, shared in look with the other U2Code customizers.
 */
import { useState, useId } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { ColorPicker, ColorIndicator, Dropdown, Button } from '@wordpress/components';

export function Field( { label, hint, children } ) {
	return (
		<div className="u2code-bab-cz-field">
			<div className="u2code-bab-cz-field__label">{ label }</div>
			<div className="u2code-bab-cz-field__control">{ children }</div>
			{ hint && <div className="u2code-bab-cz-field__hint">{ hint }</div> }
		</div>
	);
}

function readCollapsed( id, defaultOpen ) {
	try {
		const stored = window.localStorage.getItem( `u2code-bab-cz-card:${ id }` );
		if ( 'collapsed' === stored || 'open' === stored ) {
			return 'collapsed' === stored;
		}
	} catch ( e ) {}
	return ! defaultOpen;
}

function storeCollapsed( id, collapsed ) {
	try {
		window.localStorage.setItem( `u2code-bab-cz-card:${ id }`, collapsed ? 'collapsed' : 'open' );
	} catch ( e ) {}
}

/**
 * A group of settings that folds under its heading. The choice is remembered per viewer.
 */
export function Card( { id, title, note, defaultOpen = false, children } ) {
	const [ collapsed, setCollapsed ] = useState( () => readCollapsed( id, defaultOpen ) );
	const bodyId = `u2code-bab-cz-card-${ id }`;

	return (
		<div className={ `u2code-bab-cz-card${ collapsed ? ' u2code-bab-cz-card--collapsed' : '' }` }>
			<button
				type="button"
				className="u2code-bab-cz-card__head"
				aria-expanded={ collapsed ? 'false' : 'true' }
				aria-controls={ bodyId }
				onClick={ () => {
					setCollapsed( ! collapsed );
					storeCollapsed( id, ! collapsed );
				} }
			>
				<span className="u2code-bab-cz-card__title">{ title }</span>
				<span className="u2code-bab-cz-card__chevron" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="20" height="20" focusable="false"><path d="M7.4 9.2 12 13.7l4.6-4.5 1.4 1.4-6 6-6-6z" fill="currentColor" /></svg>
				</span>
			</button>
			{ ! collapsed && (
				<div className="u2code-bab-cz-card__body" id={ bodyId }>
					{ note && <div className="u2code-bab-cz-notice u2code-bab-cz-notice--info" role="note">{ note }</div> }
					{ children }
				</div>
			) }
		</div>
	);
}

/**
 * A colour with a "theme default" state: empty means the theme decides.
 */
export function ColorField( { value, onChange, label } ) {
	const [ draft, setDraft ] = useState( value || '#000000' );

	return (
		<div className="u2code-bab-cz-color-row">
			<Dropdown
				className="u2code-bab-cz-color"
				contentClassName="u2code-bab-cz-color__popover"
				popoverProps={ { placement: 'bottom-start' } }
				renderToggle={ ( { isOpen, onToggle } ) => (
					<Button className="u2code-bab-cz-color__toggle" onClick={ onToggle } aria-expanded={ isOpen } variant="secondary" aria-label={ label }>
						<ColorIndicator colorValue={ value || 'transparent' } />
						<code>{ value || __( 'Theme default', 'u2code-build-a-box-for-woocommerce' ) }</code>
					</Button>
				) }
				renderContent={ () => (
					<ColorPicker
						color={ draft }
						enableAlpha={ false }
						onChange={ ( color ) => {
							setDraft( color );
							onChange( color );
						} }
					/>
				) }
			/>
			{ value && (
				<Button variant="link" onClick={ () => onChange( '' ) }>
					{ __( 'Use the theme colour', 'u2code-build-a-box-for-woocommerce' ) }
				</Button>
			) }
		</div>
	);
}

/**
 * Single choice as chips backed by native radios: Tab into the group, arrow keys move the selection.
 */
export function ChipGroup( { name, options, value, onChange, size = 'normal' } ) {
	const groupId = useId();
	const described = options.some( ( option ) => option.description );

	return (
		<div className={ [ 'u2code-bab-cz-chips', size === 'small' ? 'u2code-bab-cz-chips--small' : '', described ? 'u2code-bab-cz-chips--described' : '' ].join( ' ' ) } role="radiogroup">
			{ options.map( ( option ) => {
				const id = `${ groupId }-${ option.value }`;

				return (
					<div className="u2code-bab-cz-chip" key={ option.value }>
						<input type="radio" className="u2code-bab-cz-chip__input" id={ id } name={ name } value={ option.value } checked={ String( value ) === option.value } onChange={ () => onChange( option.value ) } />
						<label className="u2code-bab-cz-chip__surface" htmlFor={ id }>
							<span className="u2code-bab-cz-chip__check" aria-hidden="true">
								<svg viewBox="0 0 20 20" width="16" height="16" focusable="false"><path d="M7.6 14.2 3.9 10.5l1.4-1.4 2.3 2.3 7-7 1.4 1.4z" fill="currentColor" /></svg>
							</span>
							<span className="u2code-bab-cz-chip__text">
								<span className="u2code-bab-cz-chip__label">{ option.label }</span>
								{ option.description && <span className="u2code-bab-cz-chip__desc">{ option.description }</span> }
							</span>
						</label>
					</div>
				);
			} ) }
		</div>
	);
}
