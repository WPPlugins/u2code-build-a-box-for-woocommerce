=== U2Code Build a Box for WooCommerce ===
Contributors: bycrik
Tags: build a box, mix and match, gift box, product bundles, bundle builder
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let shoppers build their own box: any 6 beers, 12 cookies or a gift set. Box size rules, fixed or per-item pricing, blocks and HPOS ready.

== Description ==

U2Code Build a Box adds a Box product type to WooCommerce. You choose the items that can go in a box and how many fit; shoppers fill it on the product page and buy it as one product. Think of a mixed case of beer, a dozen cookies of their choice, a coffee sampler or a gift set.

= Boxes the way you sell them =

* **Any size:** an exact number of items (any 6) or a range (3 to 5 items).
* **Items you pick or whole categories:** choose products and variations one by one, or fill a box from categories and tags so new products join it by themselves. Leave out the ones that do not belong.
* **Limits per item:** a minimum makes an item part of every box (the greeting card in a gift set), a maximum keeps one item from filling the box.
* **Two ways to price:** one fixed price for the box, or the sum of its items with a percentage or fixed box discount and an optional box fee.
* **Stock that adds up:** stock is tracked per item, a box that cannot be filled shows as out of stock, and its "From" price follows its items.

= A builder shoppers understand =

* A grid or a list of the items with steppers or tap to add, a live count, what is still missing and, for boxes priced per item, a running total.
* Beside the product image or full width under it, so large boxes get room for five or six columns.
* Built for phones: two columns, a summary that stays at the bottom of the screen, large touch targets.
* Pick the layout, columns, image shape, controls, colours and texts in a live preview of a product page; a box can still choose its own layout and columns.

= Boxes in the cart and orders =

* A box is one line in the cart with its items underneath, in the classic cart and in the Cart, Checkout and Mini-Cart blocks.
* Items in a fixed-price box show "Included" (or a label of your own) instead of a price.
* Shoppers open a box from the cart, change what is in it and put it back in one step.
* Orders, order e-mails, My Account and "Order again" list what is in each box; refunds restock the items.
* Ship a box as one parcel, or its items one by one.

= More in the box =

* **Gift notes:** shoppers add a note for the recipient; it shows with the order and in its e-mails.
* **Items sold only in boxes:** shoppers can choose them in a box but cannot buy them on their own.
* **Shortcode:** `[u2code_bab_box id="123"]` puts a box builder in any post or page.
* Works with block and classic themes, High-Performance Order Storage (HPOS) and WPML.

= Works with =

* **Tiered Pricing Table:** quantity tiers on a fixed-price box apply by the number of boxes; items inside keep the box price.
* **U2Code Product Addons:** paid options on a box, such as gift wrap, kept when the box is edited from the cart.
* **U2Code Multicurrency:** box prices, item prices, fees and box discounts follow the shopper's currency.
* **Paperwork:** invoices list a fixed-price box once, packing slips list every item, gift notes print on the gift receipt.
* **WooCommerce Subscriptions:** boxes stay out of subscription plans and are bought once, while your other products keep their plans.
* **Mix and Match Products and Product Bundles** keep working next to your boxes.

= Premium modules =

Two modules extend the free plugin: **Sections and quotas** splits a box into sections with their own items and limits ("3 ales and 3 stouts") and can open them one after another, and **Several box sizes** sells 6, 12 or 24 items in one product, each size with its own price or discount, with a minimum box value and items that cost extra. The free plugin is complete without them.

== Installation ==

1. Install and activate WooCommerce.
2. Install and activate U2Code Build a Box from Plugins → Add New, or upload the zip.
3. Follow the Getting started page, or add a product and choose the Box product type.

== Frequently Asked Questions ==

= How do I create a box? =

Add a product and choose the Box product type. On the Box contents tab, pick the items or the categories they come from; on the Box rules tab, set how many items go in the box and how it is priced. Publish, and the builder shows on the product page.

= Can a box hold variations? =

Yes. Add a variable product to offer all its variations, or add single variations to offer only those. Boxes filled from categories include the variations of their products.

= What happens to stock? =

Each item's stock goes down when a box is ordered and back up when the order is refunded or cancelled with restock. A box that can no longer be filled from the items in stock shows as out of stock.

= Does it work with the Cart and Checkout blocks? =

Yes. Boxes and their items show in the Cart, Checkout and Mini-Cart blocks as well as in the classic cart and checkout.

= Does it work with High-Performance Order Storage (HPOS)? =

Yes.

= Can shoppers change a box after adding it to the cart? =

Yes. With the "Edit in cart" module on (it is on by default), each box in the cart has a link that opens the builder with its items, and the changed box takes the place of the old one.

= My theme shows the builder too narrow. What can I do? =

Open WooCommerce → Settings → Build a Box and set "Place the builder" to "Full width": it moves below the product image and summary, where it has room for more columns.

= Can I change the templates? =

Yes. Copy a template from the plugin's `views/frontend/` folder to `yourtheme/u2code-build-a-box/frontend/` and change the copy. Developers also get actions and filters for the box rules, prices, the builder and the cart.

= Is it translated? =

It comes with Arabic, Chinese (China), Dutch, French, German, Italian, Japanese, Portuguese (Brazil), Russian and Spanish. Translations from translate.wordpress.org take precedence when they exist.

== Screenshots ==

1. A box builder on the product page, with the count, the items and the running total.
2. The builder on a phone, with the summary at the bottom of the screen.
3. A box in the Cart block: one line with its items underneath.
4. The Box contents tab: the items a box offers and their limits.
5. The Box rules tab: box size, pricing and shipping.
6. The layout settings with their live preview.

== External services ==

This plugin uses Freemius (https://freemius.com/) for an optional usage and licensing service and for its upgrade page.

* **Opt-in, only if you agree:** after activation the plugin asks whether you want update notices and diagnostic tracking. If you click "Allow & Continue", Freemius receives your name and e-mail, the site's address and title, your WordPress and PHP versions, the site language, the plugin's version and whether it is active, and, unless you untick it, the list of your plugins and themes. If you click "Skip", nothing is sent.
* **Deactivation feedback, only if you send it:** when you deactivate the plugin, a form asks why. Answering is optional; if you have not opted in, your answer reaches Freemius with an anonymous ID only.
* **Upgrade page:** the Upgrade links and the free trial offer open a pricing page in your dashboard that loads Freemius's pricing and checkout from checkout.freemius.com. Your browser connects to Freemius when you open that page, and payment details go to Freemius only when you buy.

Freemius terms: https://freemius.com/terms/ and privacy policy: https://freemius.com/privacy/

== Source code ==

The human-readable source of every built file ships with the plugin, in the js-source/ folder. The files in assets/build/ are built from it with @wordpress/scripts (webpack), and each one starts with a comment that names its source.

* `assets/build/frontend/builder.js` is built from `js-source/frontend/builder.js`.
* `assets/build/blocks/cart-filters.js` is built from `js-source/blocks/cart-filters.js`.
* `assets/build/admin/customizer.js`, `style-customizer.css` and `style-customizer-rtl.css` are built from `js-source/admin/customizer/` (`index.js`, `frame.js`, `components/` and `style.css`).

The other JavaScript and CSS files in assets/admin/ and assets/frontend/ are not built: they ship as written.

To rebuild, install Node.js 20 or later, then run `npm install` and `npm run build` in the plugin folder. The build setup is in package.json and webpack.config.js.

Third-party code: vendor/freemius/wordpress-sdk is the Freemius WordPress SDK (https://github.com/Freemius/wordpress-sdk), and vendor/composer is Composer's autoloader (https://github.com/composer/composer). Both are included unchanged.

== Changelog ==

= 1.0.0 =
* New: First release.
