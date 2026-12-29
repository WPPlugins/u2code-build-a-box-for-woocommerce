/* U2Code Build a Box: product editor. Loaded on product edit screens only. */
( function ( $, config ) {
	'use strict';

	// The Box contents table only: module tabs may reuse its look and classes.
	var PANEL = '#u2code_bab_contents_panel';
	var ITEMS = PANEL + ' .u2code-bab-items';

	if ( ! config ) {
		return;
	}

	var type = config.type;
	var showIf = 'show_if_' + type;

	function isBox() {
		return $( 'select#product-type' ).val() === type;
	}

	// Standard groups a box uses: prices (fixed boxes), stock and "sold individually".
	function markSharedFields() {
		$( '.options_group.pricing, ._manage_stock_field, .stock_fields, ._sold_individually_field, .stock_status_field, ._backorders_field' ).addClass( showIf );
	}

	function nextIndex() {
		var max = -1;
		$( ITEMS + ' tbody tr' ).each( function () {
			$( this ).find( 'input[name^="u2code_bab_items["]' ).each( function () {
				var match = this.name.match( /^u2code_bab_items\[(\d+)\]/ );
				if ( match ) {
					max = Math.max( max, parseInt( match[ 1 ], 10 ) );
				}
			} );
		} );
		return max + 1;
	}

	function addRow( id, name ) {
		var $tbody = $( ITEMS + ' tbody' );

		if ( ! id || $tbody.find( 'tr[data-id="' + id + '"]' ).length ) {
			return;
		}

		// The search shows "Name (SKU)" or "Name (#ID)": the SKU goes on its own line, as on saved rows.
		var parts = /^(.*) \(([^()]*)\)$/.exec( name );
		var title = parts ? parts[ 1 ] : name;
		var i = nextIndex();
		var $row = $( '<tr class="u2code-bab-item" />' ).attr( 'data-id', id );
		var $name = $( '<td class="u2code-bab-items__name" />' );

		$name.append( $( '<span class="u2code-bab-items__title" />' ).text( title ) );
		if ( parts ) {
			$name.append( $( '<span class="u2code-bab-items__meta" />' ).text( parts[ 2 ] ) );
		}
		$name.append( $( '<input type="hidden" />' ).attr( 'name', 'u2code_bab_items[' + i + '][id]' ).val( id ) );
		$name.append( $( '<input type="hidden" />' ).attr( 'name', 'u2code_bab_items[' + i + '][all_variations]' ).val( '1' ) );

		$row.append( $( '<td class="u2code-bab-items__handle" />' ).attr( 'title', config.i18n.drag ).append( '<span class="u2code-bab-grip" aria-hidden="true"></span>' ) );
		$row.append( $name );
		$row.append( $( '<td class="u2code-bab-items__number" />' ).append( $( '<input type="number" min="0" step="1" />' ).attr( { name: 'u2code_bab_items[' + i + '][min]', 'aria-label': config.i18n.minimumOf.replace( '%s', title ) } ).val( '0' ) ) );
		$row.append( $( '<td class="u2code-bab-items__number" />' ).append( $( '<input type="number" min="1" step="1" />' ).attr( { name: 'u2code_bab_items[' + i + '][max]', placeholder: config.i18n.noLimit, 'aria-label': config.i18n.maximumOf.replace( '%s', title ) } ) ) );
		$row.append( $( '<td class="u2code-bab-items__actions" />' ).append(
			$( '<button type="button" class="u2code-bab-icon-button u2code-bab-item-remove" />' )
				.attr( { title: config.i18n.remove, 'aria-label': config.i18n.removeItem.replace( '%s', title ) } )
				.append( '<span class="dashicons dashicons-trash" aria-hidden="true"></span>' )
		) );

		$tbody.append( $row );
		toggleEmpty();
	}

	function toggleEmpty() {
		$( PANEL + ' .u2code-bab-items__empty' ).prop( 'hidden', $( ITEMS + ' tbody tr.u2code-bab-item' ).length > 0 );
	}

	function toggleGroups() {
		var source = $( 'input[name="u2code_bab_source"]:checked' ).val() || 'items';
		$( '.u2code-bab-source-group' ).each( function () {
			$( this ).toggle( $( this ).data( 'source' ) === source );
		} );

		$( '.u2code-bab-range-only' ).toggle( $( '#u2code_bab_size_mode' ).val() === 'range' );

		var perItem = $( '#u2code_bab_pricing_mode' ).val() === 'per_item';
		$( '.u2code-bab-per-item-only' ).toggle( perItem );
		$( '.u2code-bab-discount-only' ).toggle( perItem && $( '#u2code_bab_discount_type' ).val() !== 'none' );
		$( '.u2code-bab-together-only' ).toggle( $( '#u2code_bab_packing_mode' ).val() === 'together' );

		// A per-item box is priced from its contents: its own price fields do not apply.
		if ( isBox() ) {
			$( '.options_group.pricing' ).toggle( ! perItem );
		}
	}

	$( function () {
		markSharedFields();

		// "Create a box" from Getting started preselects the type on a new product.
		if ( /[?&]u2code_bab_type=1(&|$)/.test( window.location.search ) && $( 'body' ).hasClass( 'post-new-php' ) ) {
			$( 'select#product-type' ).val( type );
		}

		$( 'select#product-type' ).trigger( 'change' );
		toggleGroups();

		$( document.body ).on( 'change', 'input[name="u2code_bab_source"], #u2code_bab_size_mode, #u2code_bab_pricing_mode, #u2code_bab_discount_type, #u2code_bab_packing_mode, select#product-type', toggleGroups );

		$( '#u2code_bab_item_search' ).on( 'change', function () {
			var $select = $( this );
			$select.find( 'option:selected' ).each( function () {
				addRow( $( this ).val(), $( this ).text() );
			} );
			$select.val( null ).trigger( 'change.select2' );
		} );

		$( document.body ).on( 'click', '.u2code-bab-item-remove', function () {
			$( this ).closest( 'tr' ).remove();
			toggleEmpty();
		} );

		if ( $.fn.sortable ) {
			$( ITEMS + ' tbody' ).sortable( {
				items: '> tr.u2code-bab-item',
				handle: '.u2code-bab-items__handle',
				axis: 'y',
				// Keep the dragged row's cells at their widths.
				helper: function ( event, $row ) {
					$row.children().each( function () {
						$( this ).width( $( this ).width() );
					} );
					return $row;
				},
			} );
		}
	} );
} )( jQuery, window.u2codeBabEditor );
