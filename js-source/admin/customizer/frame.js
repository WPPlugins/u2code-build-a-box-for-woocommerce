/**
 * The preview frame's document: a product page skeleton (image, title, price, grey placeholder lines) around the
 * server-rendered box builder, with the theme's stylesheets and global styles, the plugin's box styles and the
 * builder script. The builder sits in the summary column next to the image, or under both when the layout position
 * is "full width", as on a real product page, so the grid shows the columns that fit there. Built here, not in PHP, because it is a document of its own.
 */
const escapeAttr = ( text ) => String( text ).replace( /&/g, '&amp;' ).replace( /"/g, '&quot;' ).replace( /</g, '&lt;' );

/* Document defaults, placed before the theme's global styles so a theme's own body rule wins. */
const BASE_CSS = `
html, body { margin: 0; background: #fff; }
body { font: 16px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; color: #1d2327; }
`;

/* The skeleton, after the theme's sheets. Same proportions as the U2Code suite's product page preview. */
const SKELETON_CSS = `
body { padding: 20px 24px 24px; }
.u2code-bab-cz-skel { max-width: 1152px; margin: 0 auto; }
.u2code-bab-cz-skel__columns { display: flex; gap: 28px; align-items: flex-start; }
.u2code-bab-cz-skel__gallery { position: relative; flex: 0 0 20%; max-width: 240px; aspect-ratio: 4 / 5; border-radius: 8px; background: linear-gradient(135deg, #f0f0f1, #e0e0e2); }
.u2code-bab-cz-skel__gallery::after { content: ""; position: absolute; inset: 34% 30%; border-radius: 6px; background: rgba(255,255,255,.55); }
.u2code-bab-cz-skel__gallery--image { aspect-ratio: auto; background: none; }
.u2code-bab-cz-skel__gallery--image::after { content: none; }
.u2code-bab-cz-skel__gallery--image img { display: block; width: 100%; height: auto; border-radius: 8px; }
.u2code-bab-cz-skel .u2code-bab-cz-skel__summary { flex: 1 1 auto; float: none; width: auto; min-width: 0; margin: 0; padding: 0; }
.u2code-bab-cz-skel__title { margin: 0 0 10px; font-size: 24px; font-weight: 600; line-height: 1.25; }
.u2code-bab-cz-skel__price { margin: 0 0 22px; font-size: 20px; font-weight: 600; }
.u2code-bab-cz-skel__price del { margin-right: 6px; color: #757575; font-weight: 400; }
.u2code-bab-cz-skel__price ins { text-decoration: none; }
.u2code-bab-cz-skel__bar { height: 10px; margin: 0 0 8px; border-radius: 5px; background: #e6e6e8; }
.u2code-bab-cz-skel__bar--short { width: 62%; }
.u2code-bab-cz-skel__desc { margin: 0 0 18px; }
.u2code-bab-cz-skel__wide { margin: 28px 0 0; }
.u2code-bab-cz-skel__pointer { margin: 0; font-size: 15px; text-decoration: underline; }
.u2code-bab-cz-skel__tabs { display: flex; gap: 18px; margin: 28px 0 14px; padding-bottom: 8px; border-bottom: 1px solid #e6e6e8; }
.u2code-bab-cz-skel__tab { width: 84px; height: 10px; border-radius: 5px; background: #e6e6e8; }
@media (max-width: 640px) {
	body { padding: 16px; }
	.u2code-bab-cz-skel__columns { flex-direction: column; align-items: stretch; gap: 18px; }
	.u2code-bab-cz-skel__gallery { flex: none; width: 100%; max-width: none; aspect-ratio: 4 / 3; }
	.u2code-bab-cz-skel__gallery--image { aspect-ratio: auto; }
	.u2code-bab-cz-skel__gallery--image img { aspect-ratio: 4 / 3; object-fit: cover; }
}
/* compact spacing on top of the theme and WooCommerce (preview only) */
.u2code-bab-cz-skel form.cart { margin-bottom: 0 !important; }
.u2code-bab-cz-skel .summary { margin-bottom: 0 !important; }
/* the sample page is always on white, whatever the theme paints behind its pages */
html, body { background: #fff !important; }
`;

/**
 * The frame document for a preview response.
 *
 * @param {Object} config Customizer config (stylesheets, inline styles, builder script).
 * @param {Object} data   From the preview endpoint: fragment, title and price (escaped HTML).
 * @return {string} HTML document.
 */
export function buildDocument( config, data ) {
	const links = ( config.stylesheets || [] ).map( ( url ) => `<link rel="stylesheet" href="${ escapeAttr( url ) }">` ).join( '' );
	// The theme's global styles come before the linked sheets, as on the storefront.
	const global = config.inlineStyles ? `<style>${ config.inlineStyles }</style>` : '';
	// The body classes WooCommerce sets on the storefront; its stylesheet and some themes key their rules on them.
	const bodyClass = `woocommerce woocommerce-page woocommerce-js${ config.blockTheme ? ' wp-theme-block woocommerce-uses-block-theme' : '' }`;
	const bar = ( short ) => `<div class="u2code-bab-cz-skel__bar${ short ? ' u2code-bab-cz-skel__bar--short' : '' }"></div>`;
	// Light text (a dark theme) would vanish on the forced white background: fall back to a dark text colour.
	const readable = '<script>(function(){var c=(getComputedStyle(document.body).color.match(/\\d+(\\.\\d+)?/g)||[]).map(Number);if(c.length>=3&&(0.2126*c[0]+0.7152*c[1]+0.0722*c[2])/255>0.55){document.body.style.color="#1d2327";}})();</script>';

	// Full width: the builder moves under the image and summary, and the summary points down to it (as on the store).
	const wide = data.position === 'wide';
	const pointer = '<p class="u2code-bab-cz-skel__pointer u2code-bab-pointer">' + escapeAttr( config.pointer || 'Choose the items for your box below' ) + '</p>';

	// The WooCommerce wrappers (div.product, .summary) are what the theme and WooCommerce key their product page rules on.
	const page = `
<div class="u2code-bab-cz-skel woocommerce single-product">
	<div class="product type-product product-type-u2code_bab_box">
		<div class="u2code-bab-cz-skel__columns">
			<div class="u2code-bab-cz-skel__gallery${ config.placeholder ? ' u2code-bab-cz-skel__gallery--image' : '' }" aria-hidden="true">${ config.placeholder ? `<img src="${ escapeAttr( config.placeholder ) }" alt="">` : '' }</div>
			<div class="u2code-bab-cz-skel__summary summary entry-summary">
				<h1 class="u2code-bab-cz-skel__title product_title entry-title">${ data.title || '' }</h1>
				<p class="u2code-bab-cz-skel__price price">${ data.price || '' }</p>
				<div class="u2code-bab-cz-skel__desc" aria-hidden="true">${ bar() }${ bar( true ) }</div>
				${ wide ? pointer : data.fragment || '' }
			</div>
		</div>
		${ wide ? `<div class="u2code-bab-cz-skel__wide u2code-bab-wide">${ data.fragment || '' }</div>` : '' }
		<div aria-hidden="true">
			<div class="u2code-bab-cz-skel__tabs"><div class="u2code-bab-cz-skel__tab"></div><div class="u2code-bab-cz-skel__tab"></div><div class="u2code-bab-cz-skel__tab"></div></div>
			${ bar() }${ bar() }${ bar( true ) }
		</div>
	</div>
</div>`;

	return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">' +
		`<style>${ BASE_CSS }</style>${ global }${ links }<style>${ SKELETON_CSS }</style></head>` +
		`<body class="${ bodyClass }">${ page }${ readable }` +
		// The preview never submits: the form would leave the frame.
		'<script>document.addEventListener("submit",function(e){e.preventDefault();},true);</script>' +
		`<script src="${ escapeAttr( config.script ) }"></script></body></html>`;
}
