/**
 * The @wordpress/scripts webpack config, plus one comment at the top of every built file that names its source in
 * js-source/, so the minified files in assets/build/ can be traced to the human-readable code shipped next to them.
 * The comment is added after minification (the "report" stage), so the minifier does not strip it.
 */
const webpack = require( 'webpack' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

const SOURCES = {
	builder: 'js-source/frontend/builder.js',
	'cart-filters': 'js-source/blocks/cart-filters.js',
	customizer: 'js-source/admin/customizer/ (index.js, frame.js, components/, style.css)',
};

const sourceOf = ( filename ) => {
	const name = filename.replace( /^.*\//, '' ).replace( /^style-/, '' ).replace( /(-rtl)?\.(js|css)$/, '' );

	return SOURCES[ name ] || 'js-source/';
};

module.exports = {
	...defaultConfig,
	plugins: [
		...defaultConfig.plugins,
		new webpack.BannerPlugin( {
			banner: ( { filename } ) =>
				`U2Code Build a Box for WooCommerce. Built with @wordpress/scripts from ${ sourceOf( filename ) }. To rebuild: npm install, then npm run build. See readme.txt, "Source code".`,
			test: /\.(js|css)$/,
			stage: webpack.Compilation.PROCESS_ASSETS_STAGE_REPORT,
		} ),
	],
};
