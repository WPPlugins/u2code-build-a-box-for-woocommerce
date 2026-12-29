/**
 * The customizer shell: controls on the left, preview on the right, a save bar while there are unsaved changes.
 */
import { useCallback, useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button, TabPanel, TextControl } from '@wordpress/components';
import { Card, ChipGroup, ColorField, Field } from './Controls';
import { Preview } from './Preview';

/**
 * Write a value into its hidden input; WooCommerce's settings form saves it.
 */
function syncHiddenInput( key, value ) {
	const input = document.querySelector( `[data-u2code-bab-cz-option="${ key }"]` );
	if ( ! input || input.value === String( value ) ) {
		return;
	}
	input.value = String( value );
	input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
}

export function Customizer( { config } ) {
	const [ values, setValues ] = useState( config.values );
	const samples = config.samples || [];
	const [ sample, setSample ] = useState( samples.length ? samples[ 0 ].value : 'per_item' );
	const [ initial ] = useState( () => JSON.stringify( config.values ) );
	const dirty = JSON.stringify( values ) !== initial;

	const set = useCallback( ( key, value ) => {
		setValues( ( current ) => ( { ...current, [ key ]: value } ) );
		syncHiddenInput( key, value );
	}, [] );

	// WooCommerce warns before leaving with unsaved settings; it only watches its own fields.
	useEffect( () => {
		const warn = ( event ) => {
			if ( dirty ) {
				event.preventDefault();
				event.returnValue = '';
			}
		};
		const form = document.getElementById( 'mainform' );
		const clear = () => window.removeEventListener( 'beforeunload', warn );
		window.addEventListener( 'beforeunload', warn );
		if ( form ) {
			form.addEventListener( 'submit', clear );
		}
		return () => {
			clear();
			if ( form ) {
				form.removeEventListener( 'submit', clear );
			}
		};
	}, [ dirty ] );

	const save = () => {
		const button = document.querySelector( '#mainform .woocommerce-save-button, #mainform button[name="save"]' );
		if ( button ) {
			button.disabled = false;
			button.click();
		}
	};

	const chips = ( key, size ) => (
		<ChipGroup name={ `u2code-bab-cz-${ key }` } options={ config.choices[ key ] } value={ values[ key ] } onChange={ ( value ) => set( key, value ) } size={ size } />
	);
	const label = ( key, hint ) => (
		<Field label={ labelTitles[ key ] } hint={ hint }>
			<TextControl __nextHasNoMarginBottom __next40pxDefaultSize value={ values[ key ] } placeholder={ config.labels[ key ] } onChange={ ( value ) => set( key, value ) } />
		</Field>
	);
	const labelTitles = {
		label_selected: __( 'Counter', 'u2code-build-a-box-for-woocommerce' ),
		label_remaining: __( 'Still to choose', 'u2code-build-a-box-for-woocommerce' ),
		label_full: __( 'Box is full', 'u2code-build-a-box-for-woocommerce' ),
		label_add: __( 'Add button', 'u2code-build-a-box-for-woocommerce' ),
	};

	return (
		<div className="u2code-bab-cz">
			{ ( config.title || samples.length > 1 ) && (
				<div className="u2code-bab-cz__header">
					{ config.title && <h2 className="u2code-bab-cz__title">{ config.title }</h2> }
					{ samples.length > 1 && (
						<TabPanel
							className="u2code-bab-cz__tabs"
							initialTabName={ sample }
							onSelect={ setSample }
							tabs={ samples.map( ( option ) => ( { name: option.value, title: option.label } ) ) }
						>
							{ () => null }
						</TabPanel>
					) }
				</div>
			) }
			<div className="u2code-bab-cz__columns">
				<div className="u2code-bab-cz__controls">
					<Card id="layout" title={ __( 'Layout', 'u2code-build-a-box-for-woocommerce' ) } defaultOpen>
						<Field label={ __( 'Items as', 'u2code-build-a-box-for-woocommerce' ) } hint={ config.note }>{ chips( 'layout' ) }</Field>
						<Field label={ __( 'Place the builder', 'u2code-build-a-box-for-woocommerce' ) }>{ chips( 'position' ) }</Field>
						{ values.layout === 'grid' && (
							<>
								<Field label={ __( 'Columns on wide screens', 'u2code-build-a-box-for-woocommerce' ) } hint={ values.position === 'wide' ? __( 'Fewer on narrow screens, so cards never get too small.', 'u2code-build-a-box-for-woocommerce' ) : __( 'Next to the image most themes have room for 3 or 4; choose Full width above for 5 or 6.', 'u2code-build-a-box-for-woocommerce' ) }>{ chips( 'columns', 'small' ) }</Field>
								<Field label={ __( 'Columns on phones', 'u2code-build-a-box-for-woocommerce' ) }>{ chips( 'columns_phone', 'small' ) }</Field>
							</>
						) }
						<Field label={ __( 'Images', 'u2code-build-a-box-for-woocommerce' ) }>{ chips( 'image_ratio', 'small' ) }</Field>
					</Card>
					<Card id="items" title={ __( 'Items', 'u2code-build-a-box-for-woocommerce' ) }>
						<Field label={ __( 'Item prices', 'u2code-build-a-box-for-woocommerce' ) } hint={ __( 'Always hidden in boxes with a fixed price.', 'u2code-build-a-box-for-woocommerce' ) }>{ chips( 'item_prices', 'small' ) }</Field>
						<Field label={ __( 'Short description', 'u2code-build-a-box-for-woocommerce' ) }>{ chips( 'short_description', 'small' ) }</Field>
						<Field label={ __( 'Sold-out items', 'u2code-build-a-box-for-woocommerce' ) }>{ chips( 'out_of_stock', 'small' ) }</Field>
					</Card>
					<Card id="choosing" title={ __( 'Choosing items', 'u2code-build-a-box-for-woocommerce' ) }>
						<Field label={ __( 'Quantity control', 'u2code-build-a-box-for-woocommerce' ) }>{ chips( 'control' ) }</Field>
						<Field label={ __( 'Counter', 'u2code-build-a-box-for-woocommerce' ) }>{ chips( 'counter', 'small' ) }</Field>
						<Field label={ __( 'Summary on phones', 'u2code-build-a-box-for-woocommerce' ) } hint={ __( 'The count, the total and the add button can stay in view while shoppers scroll.', 'u2code-build-a-box-for-woocommerce' ) }>{ chips( 'phone_summary', 'small' ) }</Field>
					</Card>
					<Card id="colours" title={ __( 'Colours', 'u2code-build-a-box-for-woocommerce' ) }>
						<Field label={ __( 'Accent', 'u2code-build-a-box-for-woocommerce' ) } hint={ __( 'Progress, chosen items and counts.', 'u2code-build-a-box-for-woocommerce' ) }>
							<ColorField label={ __( 'Accent', 'u2code-build-a-box-for-woocommerce' ) } value={ values.accent_color } onChange={ ( value ) => set( 'accent_color', value ) } />
						</Field>
						<Field label={ __( 'Buttons', 'u2code-build-a-box-for-woocommerce' ) }>
							<ColorField label={ __( 'Buttons', 'u2code-build-a-box-for-woocommerce' ) } value={ values.button_color } onChange={ ( value ) => set( 'button_color', value ) } />
						</Field>
					</Card>
					<Card id="wording" title={ __( 'Wording', 'u2code-build-a-box-for-woocommerce' ) } note={ __( 'Leave a field empty to use the default, in the shopper\'s language.', 'u2code-build-a-box-for-woocommerce' ) }>
						{ label( 'label_selected', __( '{selected} is the number chosen, {size} the box size.', 'u2code-build-a-box-for-woocommerce' ) ) }
						{ label( 'label_remaining', __( '{remaining} is how many are still needed.', 'u2code-build-a-box-for-woocommerce' ) ) }
						{ label( 'label_full' ) }
						{ label( 'label_add' ) }
					</Card>
				</div>
				<div className="u2code-bab-cz__preview">
					<Preview
						config={ config }
						values={ values }
						sample={ sample }
						footer={ (
							<div className="u2code-bab-cz-savebar" hidden={ ! dirty } role="status" aria-live="polite">
								<span className="u2code-bab-cz-savebar__text">{ __( 'Unsaved changes', 'u2code-build-a-box-for-woocommerce' ) }</span>
								<Button variant="primary" onClick={ save }>{ __( 'Save changes', 'u2code-build-a-box-for-woocommerce' ) }</Button>
							</div>
						) }
					/>
				</div>
			</div>
		</div>
	);
}
