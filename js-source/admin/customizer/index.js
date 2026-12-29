/**
 * Layout customizer app (Build a Box → General). Values live in hidden inputs that WooCommerce's settings form saves.
 */
import { createRoot } from '@wordpress/element';
import { Customizer } from './components/Customizer';
import './style.css';

const root = document.querySelector( '[data-u2code-bab-cz-root]' );
const config = window.u2codeBabCustomizer;

if ( root && config ) {
	createRoot( root ).render( <Customizer config={ config } /> );
}
