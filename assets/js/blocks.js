/**
 * Blocks Frontend
 *
 * @package
 */

/* global blocksPopupConfig, blocksBannerConfig */

// Shared utilities.

const BlocksShared = ( function () {
	'use strict';

	const userLang = navigator.language || navigator.userLanguage;

	function getCookie( name ) {
		const cookies = document.cookie.split( '; ' );
		for ( let i = 0; i < cookies.length; i++ ) {
			const eq = cookies[ i ].indexOf( '=' );
			if ( eq > -1 && cookies[ i ].slice( 0, eq ) === name ) {
				const value = cookies[ i ].slice( eq + 1 );
				return value ? value : null;
			}
		}
		return null;
	}

	function setCookie( name, value, days ) {
		let expires = '';
		if ( days > 0 ) {
			const date = new Date();
			date.setTime( date.getTime() + days * 24 * 60 * 60 * 1000 );
			expires = '; expires=' + date.toUTCString();
		}
		document.cookie =
			name + '=' + value + expires + '; path=/; SameSite=Lax';
	}

	function trackGA4( eventName, params ) {
		document.dispatchEvent(
			new CustomEvent( 'blocks:analytics', {
				detail: { name: eventName, params: params || {} },
			} )
		);
	}

	return {
		getCookie,
		setCookie,
		trackGA4,
		userLang,
	};
} )();

// Smooth scroll.

( function () {
	'use strict';

	document
		.querySelectorAll( 'a.get-it-now[href*="#"]:not([href="#"])' )
		.forEach( function ( link ) {
			link.addEventListener( 'click', function ( e ) {
				if (
					location.pathname.replace( /^\//, '' ) ===
						this.pathname.replace( /^\//, '' ) &&
					location.hostname === this.hostname
				) {
					const hash = this.hash;
					const target =
						document.querySelector( hash ) ||
						document.querySelector(
							'[name=' + hash.slice( 1 ) + ']'
						);
					if ( target ) {
						window.scrollTo( {
							top:
								target.getBoundingClientRect().top +
								window.pageYOffset -
								160,
							behavior: 'smooth',
						} );
						e.preventDefault();
					}
				}
			} );
		} );
} )();

// Popup.

( function () {
	'use strict';

	if (
		typeof blocksPopupConfig === 'undefined' ||
		! blocksPopupConfig.length
	) {
		return;
	}

	const shared = BlocksShared;
	const COOKIE_PREFIX = 'blocks_popup_dismissed_';

	function trackPopup( action, popupId ) {
		shared.trackGA4( 'popup' + action + '-' + shared.userLang, {
			event_category: 'Popups',
			event_label: action + '-' + popupId + '-' + shared.userLang,
			value: action === 'Open' ? '5' : '0',
		} );
	}

	function showPopup( popupEl, closeDelay, hasCloseButton ) {
		if ( ! popupEl ) {
			return;
		}

		const closeBtn = popupEl.querySelector( '.blocks-popup-close' );

		if ( hasCloseButton && closeBtn && closeDelay > 0 ) {
			closeBtn.style.opacity = '0';
			closeBtn.style.pointerEvents = 'none';
		}

		popupEl.style.display = 'flex';
		document.body.style.overflow = 'hidden';
		trackPopup( 'Open', popupEl.id );

		if ( hasCloseButton && closeBtn && closeDelay > 0 ) {
			setTimeout( function () {
				closeBtn.style.transition = 'opacity 0.3s ease-in-out';
				closeBtn.style.opacity = '1';
				closeBtn.style.pointerEvents = 'auto';
				closeBtn.focus();
			}, closeDelay );
		} else if ( hasCloseButton && closeBtn ) {
			closeBtn.focus();
		}
	}

	function hidePopup( popupEl, cookieDays ) {
		if ( ! popupEl ) {
			return;
		}

		popupEl.style.display = 'none';
		document.body.style.overflow = '';
		trackPopup( 'Closed', popupEl.id );
		shared.setCookie( COOKIE_PREFIX + popupEl.id, '1', cookieDays );
	}

	function initPopup( config ) {
		const popupEl = document.getElementById( config.id );
		if ( ! popupEl ) {
			return;
		}

		if ( shared.getCookie( COOKIE_PREFIX + config.id ) ) {
			return;
		}

		function initializeTriggers() {
			let triggered = false;
			const closeDelay = config.closeDelay || 0;
			const hasCloseButton = config.closeButton !== false;
			const hasCloseOverlay = config.closeOverlay !== false;
			const hasCloseEscape = config.closeEscape !== false;

			function trigger() {
				if ( triggered ) {
					return;
				}
				triggered = true;
				showPopup( popupEl, closeDelay, hasCloseButton );
			}

			if ( config.delay > 0 ) {
				setTimeout( trigger, config.delay );
			}

			if ( config.scroll > 0 ) {
				function checkScroll() {
					const docHeight =
						document.documentElement.scrollHeight -
						window.innerHeight;
					if ( docHeight <= 0 ) {
						return;
					}

					const scrollPercent = ( window.scrollY / docHeight ) * 100;
					if ( scrollPercent >= config.scroll ) {
						trigger();
						window.removeEventListener( 'scroll', checkScroll );
					}
				}
				window.addEventListener( 'scroll', checkScroll, {
					passive: true,
				} );
			}

			if ( hasCloseButton ) {
				const closeBtn = popupEl.querySelector( '.blocks-popup-close' );
				if ( closeBtn ) {
					closeBtn.addEventListener( 'click', function () {
						hidePopup( popupEl, config.cookie );
					} );
				}
			}

			if ( hasCloseOverlay ) {
				const overlay = popupEl.querySelector(
					'.blocks-popup-overlay'
				);
				if ( overlay ) {
					overlay.addEventListener( 'click', function () {
						hidePopup( popupEl, config.cookie );
					} );
				}
			}

			if ( hasCloseEscape ) {
				document.addEventListener( 'keydown', function ( e ) {
					if (
						e.key === 'Escape' &&
						popupEl.style.display === 'flex'
					) {
						hidePopup( popupEl, config.cookie );
					}
				} );
			}
		}

		if ( config.requiresGeo ) {
			if (
				! window.blocksGeoReady ||
				typeof window.blocksGeoReady.then !== 'function'
			) {
				return;
			}

			window.blocksGeoReady.then( function ( ready ) {
				if ( ready ) {
					initializeTriggers();
				}
			} );
			return;
		}

		initializeTriggers();
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		blocksPopupConfig.forEach( initPopup );

		// Click-to-open: <a href="#blocks-popup-{id}"> triggers the matching popup.
		const configMap = {};
		blocksPopupConfig.forEach( function ( c ) {
			configMap[ c.id ] = c;
		} );

		document.addEventListener( 'click', function ( e ) {
			const link = e.target.closest( 'a[href^="#blocks-popup-"]' );
			if ( ! link ) {
				return;
			}

			e.preventDefault();
			const id = link.getAttribute( 'href' ).substring( 1 );
			const popupEl = document.getElementById( id );
			const cfg = configMap[ id ];
			if ( ! popupEl || ! cfg ) {
				return;
			}

			function openPopup() {
				showPopup(
					popupEl,
					cfg.closeDelay || 0,
					cfg.closeButton !== false
				);

				// Bind close handlers once per popup, respecting block settings.
				if ( ! popupEl._blocksCloseReady ) {
					popupEl._blocksCloseReady = true;

					if ( cfg.closeButton !== false ) {
						const closeBtn = popupEl.querySelector(
							'.blocks-popup-close'
						);
						if ( closeBtn ) {
							closeBtn.addEventListener( 'click', function () {
								hidePopup( popupEl, cfg.cookie );
							} );
						}
					}

					if ( cfg.closeOverlay !== false ) {
						const overlay = popupEl.querySelector(
							'.blocks-popup-overlay'
						);
						if ( overlay ) {
							overlay.addEventListener( 'click', function () {
								hidePopup( popupEl, cfg.cookie );
							} );
						}
					}

					if ( cfg.closeEscape !== false ) {
						document.addEventListener( 'keydown', function ( ev ) {
							if (
								ev.key === 'Escape' &&
								popupEl.style.display === 'flex'
							) {
								hidePopup( popupEl, cfg.cookie );
							}
						} );
					}
				}
			}

			if ( cfg.requiresGeo ) {
				if (
					window.blocksGeoReady &&
					typeof window.blocksGeoReady.then === 'function'
				) {
					window.blocksGeoReady.then( function ( ready ) {
						if ( ready ) {
							openPopup();
						}
					} );
				}
				return;
			}

			openPopup();
		} );
	} );
} )();

// Banner.

( function () {
	'use strict';

	if (
		typeof blocksBannerConfig === 'undefined' ||
		! blocksBannerConfig.length
	) {
		return;
	}

	const shared = BlocksShared;
	const COOKIE_PREFIX = 'blocks_banner_dismissed_';
	const URGENT_THRESHOLD = 3600000;

	function showBanner( bannerEl ) {
		if ( ! bannerEl ) {
			return;
		}

		bannerEl.style.display = 'block';
		bannerEl.style.opacity = '0';
		bannerEl.style.transition = 'opacity 0.3s ease-in-out';
		bannerEl.getBoundingClientRect();
		bannerEl.style.opacity = '1';
	}

	function hideBanner( bannerEl, cookieDays ) {
		if ( ! bannerEl ) {
			return;
		}

		bannerEl.style.transition = 'opacity 0.2s ease-out';
		bannerEl.style.opacity = '0';

		setTimeout( function () {
			bannerEl.style.display = 'none';
		}, 200 );

		shared.setCookie( COOKIE_PREFIX + bannerEl.id, '1', cookieDays );
	}

	function parseEndDate( dateStr ) {
		return new Date( dateStr ).getTime();
	}

	function formatTimeRemaining( ms ) {
		if ( ms <= 0 ) {
			return { d: 0, h: 0, m: 0, s: 0 };
		}

		const seconds = Math.floor( ms / 1000 );
		const minutes = Math.floor( seconds / 60 );
		const hours = Math.floor( minutes / 60 );
		const days = Math.floor( hours / 24 );

		return {
			d: days,
			h: hours % 24,
			m: minutes % 60,
			s: seconds % 60,
		};
	}

	function pad( num ) {
		return num < 10 ? '0' + num : String( num );
	}

	function updateCountdown( timerEl, endTime ) {
		const remaining = endTime - Date.now();

		if ( remaining <= 0 ) {
			const countdownEl = timerEl.closest( '.blocks-banner-countdown' );
			if ( countdownEl ) {
				countdownEl.style.display = 'none';
			}
			return false;
		}

		const time = formatTimeRemaining( remaining );

		const daysEl = timerEl.querySelector(
			'.countdown-days .countdown-value'
		);
		const hoursEl = timerEl.querySelector(
			'.countdown-hours .countdown-value'
		);
		const minutesEl = timerEl.querySelector(
			'.countdown-minutes .countdown-value'
		);
		const secondsEl = timerEl.querySelector(
			'.countdown-seconds .countdown-value'
		);

		if ( daysEl ) {
			daysEl.textContent = pad( time.d );
		}
		if ( hoursEl ) {
			hoursEl.textContent = pad( time.h );
		}
		if ( minutesEl ) {
			minutesEl.textContent = pad( time.m );
		}
		if ( secondsEl ) {
			secondsEl.textContent = pad( time.s );
		}

		const daysContainer = timerEl.querySelector( '.countdown-days' );
		if ( daysContainer ) {
			daysContainer.style.display = time.d > 0 ? '' : 'none';
		}

		const countdownWrap = timerEl.closest( '.blocks-banner-countdown' );
		if ( countdownWrap ) {
			if ( remaining <= URGENT_THRESHOLD ) {
				countdownWrap.classList.add( 'is-urgent' );
			} else {
				countdownWrap.classList.remove( 'is-urgent' );
			}
		}

		return true;
	}

	function initCountdown( bannerEl, countdownConfig ) {
		if ( ! countdownConfig || ! countdownConfig.end ) {
			return;
		}

		const timerEl = bannerEl.querySelector(
			'.blocks-banner-countdown-timer'
		);
		if ( ! timerEl ) {
			return;
		}

		const endTime = parseEndDate( countdownConfig.end );

		if ( endTime <= Date.now() ) {
			const countdownEl = timerEl.closest( '.blocks-banner-countdown' );
			if ( countdownEl ) {
				countdownEl.style.display = 'none';
			}
			return;
		}

		updateCountdown( timerEl, endTime );

		const interval = setInterval( function () {
			if ( ! updateCountdown( timerEl, endTime ) ) {
				clearInterval( interval );
			}
		}, 1000 );
	}

	function initBanner( config ) {
		const bannerEl = document.getElementById( config.id );
		if ( ! bannerEl ) {
			return;
		}

		if ( shared.getCookie( COOKIE_PREFIX + config.id ) ) {
			return;
		}

		if ( config.countdown && config.countdown.end ) {
			if ( parseEndDate( config.countdown.end ) <= Date.now() ) {
				return;
			}
		}

		showBanner( bannerEl );

		if ( config.countdown ) {
			initCountdown( bannerEl, config.countdown );
		}

		if ( config.dismissible ) {
			const closeBtn = bannerEl.querySelector( '.blocks-banner-close' );
			if ( closeBtn ) {
				closeBtn.addEventListener( 'click', function () {
					hideBanner( bannerEl, config.cookie );
				} );
			}
		}
	}

	function positionDropdown( btn, menu ) {
		menu.classList.remove( 'opens-up', 'opens-down' );
		const rect = btn.getBoundingClientRect();
		const spaceBelow = window.innerHeight - rect.bottom;
		menu.style.visibility = 'hidden';
		menu.style.display = 'block';
		const menuHeight = menu.offsetHeight;
		menu.style.display = '';
		menu.style.visibility = '';
		if ( spaceBelow >= menuHeight + 20 || spaceBelow >= rect.top ) {
			menu.classList.add( 'opens-down' );
		} else {
			menu.classList.add( 'opens-up' );
		}
	}

	function handleOptionClick( e ) {
		const option = e.target.closest( '.blocks-tier-option' );
		if ( ! option ) {
			return;
		}

		const variationId = option.getAttribute( 'data-variation-id' );
		const wrapper = option.closest( '.blocks-btn-dropdown-wrapper' );
		const blockId = wrapper
			? wrapper.getAttribute( 'data-block-id' )
			: null;

		if ( ! variationId || ! blockId ) {
			return;
		}

		e.preventDefault();

		const tierName = option.querySelector( '.blocks-tier-name' );
		const optionName = tierName ? tierName.textContent : 'Unknown';
		shared.trackGA4( 'banner_option_click', {
			event_category: 'Banner',
			variation_id: variationId,
			variation_name: optionName,
			block_id: blockId,
		} );

		option.style.opacity = '0.6';
		option.style.pointerEvents = 'none';
		if ( tierName ) {
			tierName.textContent = 'Generating coupon...';
		}

		const restUrl = window.blocksBannerDropdownConfig
			? window.blocksBannerDropdownConfig.restUrl
			: '';
		if ( ! restUrl ) {
			window.location.href = option.getAttribute( 'href' );
			return;
		}

		const nonce = window.blocksBannerDropdownConfig
			? window.blocksBannerDropdownConfig.nonce
			: '';

		fetch( restUrl, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': nonce,
			},
			body: JSON.stringify( {
				variation_id: parseInt( variationId, 10 ),
				block_id: parseInt( blockId, 10 ),
			} ),
		} )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( data ) {
				if ( data.checkout_url ) {
					shared.trackGA4( 'banner_coupon_generated', {
						event_category: 'Banner',
						coupon_code: data.coupon_code,
						discount: data.discount,
						block_id: blockId,
					} );
					window.location.href = data.checkout_url;
				} else if ( data.code ) {
					option.style.opacity = '1';
					option.style.pointerEvents = '';
					const nameEl = option.querySelector( '.blocks-tier-name' );
					if ( nameEl ) {
						nameEl.textContent = 'Error: ' + data.message;
					}
				}
			} )
			.catch( function () {
				window.location.href = option.getAttribute( 'href' );
			} );
	}

	function initDropdowns() {
		document
			.querySelectorAll( '.blocks-btn-dropdown-wrapper' )
			.forEach( function ( wrapper ) {
				const btn = wrapper.querySelector( '.blocks-btn-cta' );
				const menu = wrapper.querySelector( '.blocks-dropdown-menu' );
				if ( ! btn || ! menu ) {
					return;
				}

				btn.addEventListener( 'click', function ( e ) {
					e.preventDefault();
					e.stopPropagation();
					const isOpen = menu.classList.contains( 'is-active' );

					document
						.querySelectorAll( '.blocks-dropdown-menu' )
						.forEach( function ( m ) {
							m.classList.remove( 'is-active' );
						} );
					document
						.querySelectorAll( '.blocks-btn-cta' )
						.forEach( function ( b ) {
							b.setAttribute( 'aria-expanded', 'false' );
						} );

					if ( ! isOpen ) {
						positionDropdown( btn, menu );
						menu.classList.add( 'is-active' );
						btn.setAttribute( 'aria-expanded', 'true' );
						shared.trackGA4( 'banner_cta_click', {
							event_category: 'Banner',
							block_id: wrapper.getAttribute( 'data-block-id' ),
						} );
					}
				} );

				menu.addEventListener( 'click', handleOptionClick );
			} );

		document.addEventListener( 'click', function ( e ) {
			if ( ! e.target.closest( '.blocks-btn-dropdown-wrapper' ) ) {
				document
					.querySelectorAll( '.blocks-dropdown-menu' )
					.forEach( function ( m ) {
						m.classList.remove( 'is-active' );
					} );
				document
					.querySelectorAll( '.blocks-btn-cta' )
					.forEach( function ( b ) {
						b.setAttribute( 'aria-expanded', 'false' );
					} );
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			blocksBannerConfig.forEach( initBanner );
			initDropdowns();
		} );
	} else {
		blocksBannerConfig.forEach( initBanner );
		initDropdowns();
	}
} )();

// Specials refresh.

( function () {
	'use strict';

	const badge = document.querySelector( '.blocks-banner-discount' );
	if ( ! badge ) {
		return;
	}

	fetch( '/wp-json/specials/current' )
		.then( function ( r ) {
			return r.json();
		} )
		.then( function ( data ) {
			if ( ! data || ! data.discount ) {
				return;
			}

			const current = parseInt( badge.textContent, 10 );
			if ( current === data.discount ) {
				return;
			}

			badge.textContent = data.discount + '% OFF';

			const priceEl = document.querySelector(
				'.blocks-banner-discounted-price'
			);
			const originalEl = document.querySelector(
				'.blocks-banner-original-price'
			);
			if ( priceEl && originalEl ) {
				const original = parseFloat(
					originalEl.dataset.price ||
						originalEl.textContent.replace( /[^0-9.]/g, '' )
				);
				if ( original > 0 ) {
					const newPrice = (
						( original * ( 100 - data.discount ) ) /
						100
					).toFixed( 2 );
					priceEl.textContent = '$' + newPrice;
				}
			}
		} )
		.catch( function () {
			// Silently fail — server-rendered content remains as fallback.
		} );
} )();
