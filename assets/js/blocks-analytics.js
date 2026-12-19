( function () {
	'use strict';

	const config = window.blocksAnalyticsConfig;
	if ( ! config || typeof config !== 'object' || ! config.measurementId ) {
		return;
	}

	const events = config.events || {};
	const customEvents = config.customEvents === true;
	const useZaraz = config.transport === 'zaraz';
	const queue = [];
	let retryTimer = null;
	let retries = 0;
	const maxRetries = 40;
	const servicePaths = [
		'wordpress-support',
		'hacked-wordpress-repair',
		'woocommerce-support',
		'wordpress-security-services',
		'wordpress-maintenance-plans',
		'migrate-to-wordpress',
		'emergency-wordpress-support',
	];
	const commerceNames = {
		view_item_list: 'Product List Viewed',
		select_item: 'Product Clicked',
		view_item: 'Product Viewed',
		add_to_cart: 'Product Added',
		remove_from_cart: 'Product Removed',
		view_cart: 'Cart Viewed',
		begin_checkout: 'Checkout Started',
		add_shipping_info: 'Shipping Info Entered',
		add_payment_info: 'Payment Info Entered',
		purchase: 'Order Completed',
		refund: 'Order Refunded',
	};

	function enabled( name ) {
		return customEvents || events[ name ] === true;
	}

	function safeParams( params ) {
		const clean = {};
		Object.keys( params || {} ).forEach( function ( key ) {
			const value = params[ key ];
			if (
				typeof value === 'string' ||
				typeof value === 'number' ||
				typeof value === 'boolean'
			) {
				clean[ key ] = value;
			}
		} );
		return clean;
	}

	function product( item ) {
		const source = item || {};
		return {
			product_id: String( source.item_id || '' ),
			sku: String( source.item_sku || source.item_id || '' ),
			name: String( source.item_name || '' ),
			price: Number( source.price || 0 ),
			quantity: Number( source.quantity || 1 ),
			category: String( source.item_category || '' ),
		};
	}

	function productFromElement( element ) {
		const container =
			element.closest &&
			element.closest( '.product, li.product, .wc-block-grid__product' );
		const nameNode =
			container &&
			container.querySelector(
				'.woocommerce-loop-product__title, .wc-block-grid__product-title, .product_title'
			);
		const priceNode =
			container && container.querySelector( '[data-price], .amount' );
		const rawPrice =
			( priceNode &&
				( priceNode.dataset.price || priceNode.textContent ) ) ||
			'0';
		return {
			item_id: String(
				element.dataset.product_id || config.currentProductId || ''
			),
			item_name: String(
				( nameNode && nameNode.textContent ) || ''
			).trim(),
			price:
				Number(
					String( rawPrice )
						.replace( /[^0-9.,-]/g, '' )
						.replace( ',', '.' )
				) || 0,
			quantity: 1,
		};
	}

	function ecommercePayload( name, params ) {
		const source = params || {};
		const products = Array.isArray( source.items )
			? source.items.map( product )
			: [];
		const payload = {
			currency: String( source.currency || '' ),
			value: Number( source.value || 0 ),
			products,
		};
		if ( name === 'purchase' || name === 'refund' ) {
			payload.order_id = String( source.transaction_id || '' );
			payload.total = Number( source.value || 0 );
			payload.tax = Number( source.tax || 0 );
			payload.shipping = Number( source.shipping || 0 );
			payload.coupon = String( source.coupon || '' );
		}
		if ( name === 'view_item_list' ) {
			payload.category = String(
				source.item_list_name || source.item_list_id || ''
			);
		}
		if ( products.length === 1 ) {
			Object.assign( payload, products[ 0 ] );
		}
		return payload;
	}

	function transportReady() {
		return useZaraz
			? window.zaraz &&
					typeof window.zaraz.track === 'function' &&
					typeof window.zaraz.ecommerce === 'function'
			: typeof window.gtag === 'function';
	}

	function deliver( entry ) {
		if ( useZaraz ) {
			if ( commerceNames[ entry.name ] ) {
				window.zaraz.ecommerce(
					commerceNames[ entry.name ],
					ecommercePayload( entry.name, entry.params )
				);
			} else {
				window.zaraz.track( entry.name, safeParams( entry.params ) );
			}
			return;
		}
		window.gtag( 'event', entry.name, entry.params || {} );
	}

	function flush() {
		retryTimer = null;
		if ( ! transportReady() ) {
			retries += 1;
			if ( retries <= maxRetries && queue.length ) {
				retryTimer = window.setTimeout( flush, 250 );
			}
			return;
		}
		retries = 0;
		while ( queue.length ) {
			deliver( queue.shift() );
		}
	}

	function track( name, params ) {
		if ( ! enabled( name ) ) {
			return;
		}
		queue.push( { name, params: params || {} } );
		if ( transportReady() ) {
			flush();
		} else if ( ! retryTimer ) {
			retryTimer = window.setTimeout( flush, 250 );
		}
	}

	function trackPurchase( event ) {
		const transactionId = event.params && event.params.transaction_id;
		const key = transactionId ? 'blocks_ga4_purchase_' + transactionId : '';
		if ( ! key || window.sessionStorage.getItem( key ) !== '1' ) {
			track( event.name, event.params );
			if ( key ) {
				window.sessionStorage.setItem( key, '1' );
			}
		}
	}

	( config.initialEvents || [] ).forEach( function ( event ) {
		if ( event && event.name ) {
			if ( event.name === 'purchase' ) {
				trackPurchase( event );
			} else {
				track( event.name, event.params );
			}
		}
	} );

	document.addEventListener( 'blocks:analytics', function ( event ) {
		const detail = event.detail || {};
		if ( detail.name ) {
			track( detail.name, detail.params || {} );
		}
	} );

	const startedForms = {};
	document.addEventListener( 'focusin', function ( event ) {
		const form =
			event.target.closest && event.target.closest( '.wpcf7 form' );
		const wrapper = form && form.closest( '.wpcf7' );
		const input =
			wrapper && wrapper.querySelector( 'input[name="_wpcf7"]' );
		const formId =
			wrapper &&
			( wrapper.dataset.contactFormId || ( input && input.value ) );
		if ( form && formId && ! startedForms[ formId ] ) {
			startedForms[ formId ] = true;
			track( 'form_start', {
				form_id: String( formId ),
				form_name: 'contact_form_7',
			} );
		}
	} );

	document.addEventListener( 'submit', function ( event ) {
		const form =
			event.target.closest && event.target.closest( '.wpcf7 form' );
		const wrapper = form && form.closest( '.wpcf7' );
		const input =
			wrapper && wrapper.querySelector( 'input[name="_wpcf7"]' );
		const formId =
			wrapper &&
			( wrapper.dataset.contactFormId || ( input && input.value ) );
		if ( form && formId ) {
			track( 'form_submit', {
				form_id: String( formId ),
				form_name: 'contact_form_7',
			} );
		}
	} );

	document.addEventListener( 'wpcf7mailsent', function ( event ) {
		track( 'generate_lead', {
			form_id: String(
				( event.detail && event.detail.contactFormId ) || ''
			),
			form_name: 'contact_form_7',
		} );
	} );

	[ 'wpcf7invalid', 'wpcf7spam', 'wpcf7mailfailed' ].forEach(
		function ( eventName ) {
			document.addEventListener( eventName, function ( event ) {
				track( 'form_error', {
					form_id: String(
						( event.detail && event.detail.contactFormId ) || ''
					),
					form_name: 'contact_form_7',
					error_type: eventName.replace( 'wpcf7', '' ),
				} );
			} );
		}
	);

	document.addEventListener( 'click', function ( event ) {
		const target =
			event.target.closest &&
			event.target.closest( 'a,button,[data-product_id]' );
		if ( ! target ) {
			return;
		}

		const remove = target.closest(
			'.woocommerce-cart-form .remove[data-product_id]'
		);
		if (
			remove &&
			config.cartItems &&
			config.cartItems[ remove.dataset.product_id ]
		) {
			track( 'remove_from_cart', {
				items: [ config.cartItems[ remove.dataset.product_id ] ],
			} );
		}

		const add = target.closest(
			'.add_to_cart_button[data-product_id], .single_add_to_cart_button'
		);
		if ( add ) {
			const productId =
				add.dataset.product_id ||
				String( config.currentProductId || '' );
			const addItem =
				( config.products && config.products[ productId ] ) ||
				productFromElement( add );
			track( 'add_to_cart', {
				currency: config.currency || '',
				value: Number( addItem.price || 0 ),
				items: [ addItem ],
			} );
		}

		const productLink = target.closest( '[data-product_id]' );
		if ( productLink ) {
			const selectedItem =
				( config.products &&
					config.products[ productLink.dataset.product_id ] ) ||
				productFromElement( productLink );
			track( 'select_item', { items: [ selectedItem ] } );
		}

		if ( target.tagName !== 'A' || ! target.href ) {
			return;
		}
		let url;
		try {
			url = new URL( target.href, window.location.href );
		} catch {
			return;
		}
		const path = url.pathname.replace( /^\/+|\/+$/g, '' );
		const extension = path.split( '.' ).pop().toLowerCase();
		if (
			[ 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip' ].indexOf(
				extension
			) !== -1
		) {
			track( 'file_download', {
				file_extension: extension,
				file_name: path.split( '/' ).pop(),
			} );
		}
		if (
			url.hostname !== window.location.hostname &&
			/^https?:$/.test( url.protocol )
		) {
			track( 'click', { link_domain: url.hostname, outbound: true } );
		}
		if ( path === 'get-help' ) {
			track( 'select_content', {
				content_type: 'cta',
				content_id: 'get_help',
			} );
		} else if ( servicePaths.indexOf( path ) !== -1 ) {
			track( 'select_content', {
				content_type: 'service',
				content_id: path,
			} );
		}
	} );

	document.addEventListener( 'change', function ( event ) {
		if (
			event.target.matches &&
			event.target.matches(
				'input[name^="shipping_method"], select[name^="shipping_method"]'
			)
		) {
			track( 'add_shipping_info', config.checkout || {} );
		}
		if (
			event.target.matches &&
			event.target.matches( 'input[name="payment_method"]' )
		) {
			track( 'add_payment_info', config.checkout || {} );
		}
	} );

	let scrollSent = false;
	window.addEventListener(
		'scroll',
		function () {
			const available =
				document.documentElement.scrollHeight - window.innerHeight;
			if (
				! scrollSent &&
				available > 0 &&
				window.scrollY / available >= 0.9
			) {
				scrollSent = true;
				track( 'scroll', { percent_scrolled: 90 } );
			}
		},
		{ passive: true }
	);

	window.blocksAnalytics = { track };
} )();
