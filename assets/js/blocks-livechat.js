/**
 * Blocks LiveChat — support-hours and operator-availability controller.
 *
 * @package
 */

const BlocksLiveChat = ( () => {
	'use strict';

	const config = window.blocksLivechatConfig || {};
	const geoConfig = window.blocksGeoConfig || {};
	const baseUrl = config.restUrl || '/wp-json/blocks/';
	const providers = Array.isArray( config.providers ) ? config.providers : [];
	const availability = Object.fromEntries(
		providers.map( ( provider ) => [ provider, false ] )
	);
	const loaded = new Set();
	const loading = new Map();
	const contactSelector =
		'[data-blocks-contact-support],#blocks-contact-support,#contact-chimpmatic-support';
	const liveSelector =
		'[data-blocks-live-support],#blocks-live-support,#live-chimpmatic-support';
	const maxTimerDelay = 2147483647;
	const olarkConfirmationDelay = Number.isFinite(
		Number( config.olarkConfirmationDelay )
	)
		? Math.max( 10, Number( config.olarkConfirmationDelay ) )
		: 1500;
	const reloadCooldown = Number.isFinite( Number( config.reloadCooldown ) )
		? Math.max( 1000, Number( config.reloadCooldown ) )
		: 300000;
	const reloadStorageKey = 'blocks:livechat:olark-reload';

	const state = {
		supportOpen: false,
		activeProvider: null,
		transitionTimer: null,
		olarkVerificationTimer: null,
		olarkShowAttempts: 0,
		olarkVisible: false,
		pendingReload: false,
		phase: 'closed',
		initialized: false,
		lastRefreshAt: 0,
	};

	const buildRequestUrl = ( endpoint ) => {
		const url = new URL( endpoint, window.location.origin );
		const requestId =
			window.crypto && typeof window.crypto.randomUUID === 'function'
				? window.crypto.randomUUID()
				: `${ Date.now() }-${ Math.random().toString( 36 ).slice( 2 ) }`;

		url.searchParams.set( 'request_id', requestId );
		return url.toString();
	};

	const api = async ( endpoint ) => {
		const response = await fetch( endpoint, {
			method: 'GET',
			headers: { Accept: 'application/json' },
			credentials: 'same-origin',
			cache: 'no-store',
		} );

		if ( ! response.ok ) {
			throw new Error( `API error: ${ response.status }` );
		}

		return response.json();
	};

	const setSupportUi = ( showLive ) => {
		document.querySelectorAll( liveSelector ).forEach( ( element ) => {
			element.style.display = showLive ? 'block' : 'none';
		} );
		document.querySelectorAll( contactSelector ).forEach( ( element ) => {
			element.style.display = showLive ? 'none' : 'block';
		} );
	};

	const ensureOlarkHiddenStyle = () => {
		if ( document.getElementById( 'olark-hide-css' ) ) {
			return;
		}

		const style = document.createElement( 'style' );
		style.id = 'olark-hide-css';
		style.textContent =
			'#olark-box-container,.olark-launch-button{display:none!important;visibility:hidden!important;}';
		document.head.appendChild( style );
	};

	const hideProvider = ( provider ) => {
		if ( provider === 'olark' && window.olark ) {
			window.olark( 'api.box.hide' );
			ensureOlarkHiddenStyle();
		}

		if ( provider === 'crisp' && window.$crisp ) {
			window.$crisp.push( [ 'do', 'chat:hide' ] );
		}

		if (
			provider === 'tawk' &&
			window.Tawk_API &&
			typeof window.Tawk_API.hideWidget === 'function'
		) {
			window.Tawk_API.hideWidget();
		}
	};

	const showProvider = ( provider ) => {
		if ( provider === 'olark' && window.olark ) {
			document.getElementById( 'olark-hide-css' )?.remove();
			window.olark( 'api.box.show' );
		}

		if ( provider === 'crisp' && window.$crisp ) {
			window.$crisp.push( [ 'do', 'chat:show' ] );
		}

		if (
			provider === 'tawk' &&
			window.Tawk_API &&
			typeof window.Tawk_API.showWidget === 'function'
		) {
			window.Tawk_API.showWidget();
		}
	};

	const clearOlarkVerification = () => {
		if ( state.olarkVerificationTimer === null ) {
			return;
		}

		window.clearTimeout( state.olarkVerificationTimer );
		state.olarkVerificationTimer = null;
	};

	const isOlarkContainerVisible = () => {
		if ( document.getElementById( 'olark-hide-css' ) ) {
			return false;
		}

		const element = document.querySelector(
			'#olark-box-container,.olark-launch-button'
		);
		if ( ! element ) {
			return false;
		}

		const style =
			typeof window.getComputedStyle === 'function'
				? window.getComputedStyle( element )
				: null;
		if (
			style &&
			( style.display === 'none' ||
				style.visibility === 'hidden' ||
				Number( style.opacity ) === 0 )
		) {
			return false;
		}

		if ( typeof element.getBoundingClientRect !== 'function' ) {
			return true;
		}

		const rect = element.getBoundingClientRect();
		return rect.width > 0 && rect.height > 0;
	};

	const isReloadProtected = () => {
		if ( String( config.reloadAllowed ?? '1' ) === '0' ) {
			return true;
		}
		if ( document.body?.classList?.contains( 'woocommerce-checkout' ) ) {
			return true;
		}

		const path = window.location.pathname || '';
		return /\/(?:checkout|order-pay|order-received)(?:\/|$)/i.test( path );
	};

	const reloadForOlark = () => {
		if ( isReloadProtected() ) {
			state.pendingReload = false;
			state.phase = 'recovery-blocked';
			return false;
		}

		if ( document.visibilityState === 'hidden' ) {
			state.pendingReload = true;
			state.phase = 'recovery-pending';
			return false;
		}

		let lastReload = 0;
		try {
			lastReload = Number(
				window.sessionStorage?.getItem( reloadStorageKey ) || 0
			);
		} catch {
			lastReload = 0;
		}

		if (
			Number.isFinite( lastReload ) &&
			Date.now() - lastReload < reloadCooldown
		) {
			state.pendingReload = false;
			state.phase = 'recovery-throttled';
			return false;
		}

		try {
			window.sessionStorage?.setItem(
				reloadStorageKey,
				String( Date.now() )
			);
		} catch {
			// Storage may be unavailable in privacy-restricted browsers.
		}

		state.pendingReload = false;
		state.phase = 'reloading';
		window.location.reload();
		return true;
	};

	const confirmOlarkVisible = () => {
		clearOlarkVerification();
		state.olarkVisible = true;
		state.pendingReload = false;
		state.phase = 'visible';
	};

	const verifyOlarkVisible = () => {
		state.olarkVerificationTimer = null;
		if ( ! state.supportOpen || state.activeProvider !== 'olark' ) {
			return;
		}

		if ( state.olarkVisible || isOlarkContainerVisible() ) {
			confirmOlarkVisible();
			return;
		}

		if ( state.olarkShowAttempts < 2 ) {
			state.olarkShowAttempts++;
			showProvider( 'olark' );
			state.olarkVerificationTimer = window.setTimeout(
				verifyOlarkVisible,
				olarkConfirmationDelay
			);
			return;
		}

		state.phase = 'recovering';
		reloadForOlark();
	};

	const beginOlarkVerification = () => {
		clearOlarkVerification();
		state.olarkVisible = false;
		state.olarkShowAttempts = 1;
		state.phase = 'showing';
		state.olarkVerificationTimer = window.setTimeout(
			verifyOlarkVisible,
			olarkConfirmationDelay
		);
	};

	const reconcile = () => {
		if ( window.olark && typeof window.olark.configure === 'function' ) {
			window.olark.configure(
				'system.force_offline',
				! state.supportOpen
			);
		}

		const activeProvider = state.supportOpen
			? providers.find(
					( provider ) =>
						loaded.has( provider ) &&
						availability[ provider ] === true
				) || null
			: null;

		const previousActiveProvider = state.activeProvider;
		state.activeProvider = activeProvider;
		if (
			activeProvider === 'olark' &&
			previousActiveProvider !== 'olark'
		) {
			beginOlarkVerification();
		} else if ( activeProvider === null ) {
			clearOlarkVerification();
			state.olarkVisible = false;
			state.pendingReload = false;
			state.phase = state.supportOpen ? 'away' : 'closed';
		}
		providers.forEach( ( provider ) => {
			if ( provider === activeProvider ) {
				showProvider( provider );
			} else {
				hideProvider( provider );
			}
		} );
		setSupportUi( activeProvider !== null );
	};

	const bareHost = ( host ) =>
		String( host )
			.toLowerCase()
			.replace( /^www\./, '' );

	/**
	 * Resolve an operator-supplied target to an https URL, or null.
	 *
	 * @param {string} raw Target typed by the operator.
	 */
	const resolveTarget = ( raw ) => {
		const text =
			String( raw || '' )
				.trim()
				.split( /\s+/ )[ 0 ] || '';
		if ( ! text ) {
			return null;
		}
		let url;
		try {
			url =
				text.startsWith( '/' ) && ! text.startsWith( '//' )
					? new URL( text, window.location.origin )
					: new URL(
							/^[a-z][a-z0-9+.-]*:/i.test( text )
								? text
								: `https://${ text }`
						);
		} catch {
			return null;
		}
		if ( url.protocol !== 'https:' || url.username || url.password ) {
			return null;
		}
		return {
			url,
			external:
				bareHost( url.hostname ) !==
				bareHost( window.location.hostname ),
		};
	};

	/**
	 * Crisp has no hidden operator commands, so an operator message that starts with
	 * !go changes the visitor's page. The visitor sees the message itself. Each message is
	 * handled once, and only when it arrives after the page loaded.
	 */
	const createCrispCommands = () => {
		const storageKey = 'blocks:crisp-go';
		const pageLoadedAt = Date.now();
		let attached = false;

		const handled = () => {
			try {
				return (
					JSON.parse( window.sessionStorage.getItem( storageKey ) ) ||
					[]
				);
			} catch {
				return [];
			}
		};

		const remember = ( id ) => {
			try {
				window.sessionStorage.setItem(
					storageKey,
					JSON.stringify( [ ...handled().slice( -19 ), id ] )
				);
			} catch {}
		};

		const onMessage = ( message ) => {
			const content =
				message && typeof message.content === 'string'
					? message.content.trim()
					: '';
			const match = /^!go\s+(\S+)/i.exec( content );
			if ( ! match || ( message.type && message.type !== 'text' ) ) {
				return;
			}
			const timestamp = Number( message.timestamp ) || 0;
			if ( timestamp && timestamp < pageLoadedAt - 5000 ) {
				return;
			}
			const id = String(
				message.fingerprint || `${ timestamp }:${ content }`
			);
			if ( handled().includes( id ) ) {
				return;
			}
			remember( id );
			const target = resolveTarget( match[ 1 ] );
			if ( target ) {
				window.location.assign( target.url.toString() );
			}
		};

		const attach = () => {
			if ( attached || ! Array.isArray( window.$crisp ) ) {
				return;
			}
			attached = true;
			window.$crisp.push( [ 'on', 'message:received', onMessage ] );
		};

		return { attach, onMessage };
	};

	/**
	 * Olark visitor activity and operator commands, created only when a setting asks for them.
	 * Activity reaches the operator through api.chat.updateVisitorStatus (short lines for the
	 * narrow column) and api.visitor.updateCustomFields; buying moments become private notes
	 * during a conversation. Commands: !go /path or !go https://host/path changes the page,
	 * !link https://host/path sends the address in the chat. Only https addresses are accepted.
	 *
	 * @param {Object}  options          Trail options.
	 * @param {boolean} options.trail    Send visitor activity.
	 * @param {boolean} options.commands Accept operator commands.
	 * @param {string}  options.timezone Site timezone for clock times.
	 */
	const createOlarkTrail = ( options ) => {
		const storageKey = 'blocks:olark-trail';
		const minGap = 4000;
		const settleDelay = 800;
		const startedAt = Date.now();
		const ownHost = window.location.hostname.replace( /^www\./, '' );
		const path = window.location.pathname.replace( /\/+$/, '' ) || '/';
		const skipSelector =
			'header, footer, nav, aside, #olark, #olark-box-container, [aria-hidden="true"]';

		const bare = bareHost;

		const cut = ( text, length ) => {
			// Olark escapes these in the operator column, so &gt; would show literally.
			const clean = String( text || '' )
				.replace( /&/g, '+' )
				.replace( /[<>]/g, '' )
				.replace( /"/g, '”' )
				.replace( /\s+/g, ' ' )
				.trim();
			return clean.length > length
				? `${ clean.slice( 0, length - 1 ).trimEnd() }…`
				: clean;
		};

		let clockFormat = null;
		try {
			clockFormat = new Intl.DateTimeFormat( 'en-GB', {
				hour: '2-digit',
				minute: '2-digit',
				hourCycle: 'h23',
				timeZone: options.timezone || undefined,
			} );
		} catch {
			clockFormat = new Intl.DateTimeFormat( 'en-GB', {
				hour: '2-digit',
				minute: '2-digit',
				hourCycle: 'h23',
			} );
		}
		const clock = ( time ) => clockFormat.format( new Date( time ) );

		const span = ( ms ) => {
			const seconds = Math.round( ms / 1000 );
			return seconds < 60
				? `${ seconds }s`
				: `${ Math.floor( seconds / 60 ) }m${ seconds % 60 }s`;
		};

		const olark = () =>
			typeof window.olark === 'function' ? window.olark : null;

		const loadVisit = () => {
			try {
				return (
					JSON.parse( window.sessionStorage.getItem( storageKey ) ) ||
					null
				);
			} catch {
				return null;
			}
		};

		const visit =
			loadVisit() ||
			( () => {
				let referrer = '';
				try {
					referrer = document.referrer
						? bare( new URL( document.referrer ).hostname )
						: '';
				} catch {
					referrer = '';
				}
				const source = new URLSearchParams(
					window.location.search
				).get( 'utm_source' );
				return {
					from:
						source ||
						( referrer && referrer !== ownHost
							? referrer
							: 'direct' ),
					landing: path,
					pages: [],
				};
			} )();

		if ( visit.pages[ visit.pages.length - 1 ] !== path ) {
			visit.pages = visit.pages.concat( path ).slice( -12 );
		}
		try {
			window.sessionStorage.setItem(
				storageKey,
				JSON.stringify( visit )
			);
		} catch {
			// Private browsing: the visit covers this page only.
		}

		const trail = {
			attached: false,
			conversing: false,
			maxScroll: 0,
			view: '',
			section: '',
			sectionSince: startedAt,
			dwell: new Map(),
			visits: new Map(),
			back: null,
			click: null,
			copy: null,
			field: null,
			awayAt: null,
			lastKey: '',
			lastAt: 0,
			timer: null,
			settleTimer: null,
			notified: new Set(),
		};

		const cartItems = () => {
			const match = document.cookie.match(
				/(?:^|;\s*)woocommerce_items_in_cart=(\d+)/
			);
			return match ? Number( match[ 1 ] ) : 0;
		};

		const headingLabel = ( heading ) =>
			cut( heading.textContent, 22 ) ||
			( heading.id ? `#${ heading.id }` : '' );

		const headings = () =>
			Array.from( document.querySelectorAll( 'h1, h2, h3' ) ).filter(
				( heading ) =>
					! heading.closest( skipSelector ) &&
					heading.getClientRects().length > 0 &&
					headingLabel( heading )
			);

		const anchorLabel = () => {
			if ( typeof document.elementFromPoint !== 'function' ) {
				return '';
			}
			const element = document.elementFromPoint(
				window.innerWidth / 2,
				window.innerHeight / 2
			);
			const anchor = element ? element.closest( '[id]' ) : null;
			return anchor && anchor !== document.body ? `#${ anchor.id }` : '';
		};

		const measureView = () => {
			const list = headings();
			let top = null;
			let bottom = null;
			list.forEach( ( heading ) => {
				const box = heading.getBoundingClientRect();
				if ( box.top <= 1 ) {
					top = heading;
				}
				if ( box.top < window.innerHeight && box.bottom > 0 ) {
					bottom = heading;
					if ( ! top ) {
						top = heading;
					}
				}
			} );
			if ( ! top ) {
				const anchor = anchorLabel();
				return { view: anchor, section: anchor };
			}
			const first = headingLabel( top );
			const last = bottom ? headingLabel( bottom ) : first;
			return {
				view:
					last && last !== first
						? `“${ first }” → “${ last }”`
						: `“${ first }”`,
				section: first,
			};
		};

		const closeSection = ( now ) => {
			if ( trail.section && trail.awayAt === null ) {
				trail.dwell.set(
					trail.section,
					( trail.dwell.get( trail.section ) || 0 ) +
						( now - trail.sectionSince )
				);
			}
			trail.sectionSince = now;
		};

		const settle = () => {
			trail.settleTimer = null;
			const measured = measureView();
			trail.view = measured.view;
			if ( measured.section !== trail.section ) {
				const now = Date.now();
				closeSection( now );
				if ( measured.section ) {
					const seen = trail.visits.get( measured.section ) || 0;
					trail.visits.set( measured.section, seen + 1 );
					if ( seen > 0 ) {
						trail.back = {
							label: measured.section,
							count: seen + 1,
						};
					}
				}
				trail.section = measured.section;
			}
			schedule();
		};

		const settleSoon = () => {
			if ( trail.settleTimer ) {
				window.clearTimeout( trail.settleTimer );
			}
			trail.settleTimer = window.setTimeout( settle, settleDelay );
		};

		const topSections = () => {
			const now = Date.now();
			const totals = new Map( trail.dwell );
			if ( trail.section && trail.awayAt === null ) {
				totals.set(
					trail.section,
					( totals.get( trail.section ) || 0 ) +
						( now - trail.sectionSince )
				);
			}
			return Array.from( totals.entries() )
				.filter( ( [ , ms ] ) => ms >= 5000 )
				.sort( ( a, b ) => b[ 1 ] - a[ 1 ] )
				.slice( 0, 2 )
				.map( ( [ label, ms ] ) => `“${ label }” ${ span( ms ) }` );
		};

		const statusLines = () => {
			const lines = [ `Now ${ path } ${ clock( startedAt ) }` ];
			if ( trail.view ) {
				lines.push( `View ${ trail.view }` );
			}
			const top = topSections();
			if ( top.length ) {
				lines.push( `Top ${ top.join( ', ' ) }` );
			}
			if ( trail.back ) {
				lines.push(
					`Back “${ trail.back.label }” ×${ trail.back.count }`
				);
			}
			if ( trail.click ) {
				lines.push(
					`Click ${ trail.click.label } ${ clock( trail.click.at ) }`
				);
			}
			if ( trail.copy ) {
				lines.push(
					`Copy “${ trail.copy.text }” ${ clock( trail.copy.at ) }`
				);
			}
			if ( trail.field ) {
				lines.push(
					`Form “${ trail.field.label }” ${ clock( trail.field.at ) }`
				);
			}
			lines.push(
				`Win ${ window.innerWidth }x${ window.innerHeight } / ${ window.screen.width }x${ window.screen.height }`
			);
			if ( visit.pages.length > 1 ) {
				const pages =
					visit.pages.length > 4
						? [ '…', ...visit.pages.slice( -4 ) ]
						: visit.pages;
				lines.push(
					`Visit ${ pages.join( ' › ' ) } (${ visit.pages.length })`
				);
			}
			lines.push(
				visit.landing === path
					? `From ${ visit.from }`
					: `From ${ visit.from } › ${ visit.landing }`
			);
			const items = cartItems();
			if ( items ) {
				lines.push( `Cart ${ items }` );
			}
			if ( document.body.classList.contains( 'logged-in' ) ) {
				lines.push( 'Signed in' );
			}
			if ( trail.awayAt !== null ) {
				lines.push( `Away ${ clock( trail.awayAt ) }` );
			}
			return lines;
		};

		const send = ( force = false ) => {
			trail.timer = null;
			const chat = olark();
			if ( ! options.trail || ! trail.attached || ! chat ) {
				return;
			}
			const lines = statusLines();
			const key = lines.join( '\n' ).replace( /\d+m\d+s|\d+s/g, '' );
			if ( ! force && key === trail.lastKey ) {
				return;
			}
			trail.lastKey = key;
			trail.lastAt = Date.now();
			chat( 'api.chat.updateVisitorStatus', { snippet: lines } );
			chat( 'api.visitor.updateCustomFields', {
				currentPage: path,
				viewing: trail.view,
				maxScroll: trail.maxScroll,
				windowSize: `${ window.innerWidth }x${ window.innerHeight }`,
				screenSize: `${ window.screen.width }x${ window.screen.height }`,
				pagesThisVisit: visit.pages.length,
				landingPage: visit.landing,
				cameFrom: visit.from,
				lastClick: trail.click ? trail.click.label : '',
				copied: trail.copy ? trail.copy.text : '',
				formField: trail.field ? trail.field.label : '',
				cartItems: cartItems(),
			} );
		};

		function schedule() {
			if ( trail.timer ) {
				return;
			}
			trail.timer = window.setTimeout(
				send,
				Math.max( 0, minGap - ( Date.now() - trail.lastAt ) )
			);
		}

		const note = ( id, body ) => {
			const chat = olark();
			if (
				! options.trail ||
				! chat ||
				! trail.conversing ||
				trail.notified.has( id )
			) {
				return;
			}
			trail.notified.add( id );
			chat( 'api.chat.sendNotificationToOperator', { body } );
		};

		const onScroll = () => {
			const range =
				document.documentElement.scrollHeight - window.innerHeight;
			const percent =
				range <= 0
					? 100
					: Math.min(
							100,
							Math.round( ( window.scrollY / range ) * 100 )
						);
			trail.maxScroll = Math.max( trail.maxScroll, percent );
			const table = document.querySelector(
				'.blocks-pricing, [class*="pricing-table"], #pricing'
			);
			if ( table ) {
				const box = table.getBoundingClientRect();
				if ( box.top < window.innerHeight * 0.6 && box.bottom > 0 ) {
					note(
						'pricing-table',
						'Visitor is looking at the pricing table now.'
					);
				}
			}
			settleSoon();
		};

		const clickLabel = ( element ) =>
			cut(
				element.getAttribute( 'aria-label' ) ||
					element.getAttribute( 'title' ) ||
					element.textContent ||
					element.getAttribute( 'href' ) ||
					'',
				28
			);

		const onClick = ( event ) => {
			const element =
				event.target instanceof Element
					? event.target.closest(
							'a, button, [role="button"], summary'
						)
					: null;
			if (
				! element ||
				element.closest( '#olark, #olark-box-container' )
			) {
				return;
			}
			let label = clickLabel( element );
			if ( ! label ) {
				return;
			}
			const href = element.getAttribute( 'href' ) || '';
			let leaves = false;
			if ( href && ! href.startsWith( '#' ) ) {
				try {
					const host = new URL( href, window.location.href ).hostname;
					if ( bare( host ) !== ownHost ) {
						label += ` › ${ bare( host ) }`;
					}
					leaves = ! element.target;
				} catch {
					leaves = false;
				}
			}
			trail.click = { label, at: Date.now() };
			if ( /add-to-cart|blocks_pricing_offer|\/checkout/.test( href ) ) {
				note( `buy:${ href }`, `Visitor clicked “${ label }”.` );
			}
			if ( leaves ) {
				send();
			} else {
				schedule();
			}
		};

		const onCopy = ( event ) => {
			const doc =
				( event.target && event.target.ownerDocument ) || document;
			const active = doc.activeElement;
			let text = '';
			if (
				active &&
				( active.tagName === 'INPUT' ||
					active.tagName === 'TEXTAREA' ) &&
				typeof active.selectionStart === 'number'
			) {
				text = String( active.value || '' ).slice(
					active.selectionStart,
					active.selectionEnd
				);
			} else if ( doc.defaultView ) {
				text = String( doc.defaultView.getSelection() || '' );
			}
			text = cut( text, 28 );
			if ( ! text ) {
				return;
			}
			trail.copy = { text, at: Date.now() };
			schedule();
		};

		const fieldLabel = ( field ) => {
			const label =
				( field.labels && field.labels[ 0 ]
					? field.labels[ 0 ].textContent
					: '' ) ||
				field.getAttribute( 'aria-label' ) ||
				field.getAttribute( 'placeholder' ) ||
				field.getAttribute( 'name' ) ||
				'';
			return cut( label.replace( /\*\s*$/, '' ), 24 );
		};

		const onFocus = ( event ) => {
			const field = event.target;
			if (
				! ( field instanceof Element ) ||
				! field.matches( 'input, select, textarea' ) ||
				field.matches(
					'[type="hidden"], [type="submit"], [type="button"], [type="search"]'
				) ||
				field.closest( '#olark, #olark-box-container' )
			) {
				return;
			}
			const label = fieldLabel( field );
			if ( ! label ) {
				return;
			}
			trail.field = { label, at: Date.now() };
			schedule();
		};

		const onVisibility = () => {
			const now = Date.now();
			if ( document.visibilityState === 'hidden' ) {
				closeSection( now );
				trail.awayAt = now;
				send();
				return;
			}
			trail.awayAt = null;
			trail.sectionSince = now;
			send();
		};

		const onCommand = ( event ) => {
			const chat = olark();
			const command = event && event.command ? event.command : {};
			const name = String( command.name || '' ).toLowerCase();
			if ( ! chat || ( name !== 'go' && name !== 'link' ) ) {
				return;
			}
			const target = resolveTarget( command.body );
			if ( ! target ) {
				chat( 'api.chat.sendNotificationToOperator', {
					body: `Not sent: “${ String( command.body || '' )
						.replace( /[<>&"]/g, '' )
						.trim() }” is not an https address.`,
				} );
				return;
			}
			const address = target.url.toString();
			if ( name === 'link' ) {
				chat( 'api.chat.sendMessageToVisitor', { body: address } );
				return;
			}
			chat( 'api.chat.sendNotificationToOperator', {
				body: target.external
					? `Sending the visitor to ${ address }. This chat ends when they leave the site.`
					: `Sending the visitor to ${ target.url.pathname }.`,
			} );
			window.location.assign( address );
		};

		const attach = () => {
			const chat = olark();
			if ( trail.attached || ! chat ) {
				return;
			}
			trail.attached = true;
			if ( options.commands ) {
				chat( 'api.chat.onCommandFromOperator', onCommand );
			}
			if ( ! options.trail ) {
				return;
			}
			chat( 'api.chat.onBeginConversation', () => {
				trail.conversing = true;
				send( true );
			} );
			chat( 'api.visitor.getDetails', ( details ) => {
				trail.conversing = Boolean( details && details.isConversing );
			} );
			const visitor = options.visitor || {};
			if ( visitor.name ) {
				chat( 'api.visitor.updateFullName', {
					fullName: String( visitor.name ),
				} );
			}
			if ( visitor.email ) {
				chat( 'api.visitor.updateEmailAddress', {
					emailAddress: String( visitor.email ),
				} );
			}
			settle();
			send( true );
			if ( /\/checkout$/.test( path ) ) {
				note( 'checkout', 'Visitor is on the checkout page.' );
			}
		};

		if ( options.trail ) {
			window.addEventListener( 'scroll', onScroll, { passive: true } );
			window.addEventListener( 'resize', settleSoon, { passive: true } );
			document.addEventListener( 'click', onClick, true );
			document.addEventListener( 'copy', onCopy, true );
			document.addEventListener( 'focusin', onFocus, true );
			document.addEventListener( 'visibilitychange', onVisibility );
		}

		return { attach, resolveTarget, statusLines };
	};

	const olarkTrail =
		providers.includes( 'olark' ) &&
		( Number( config.olarkTrail ) === 1 ||
			Number( config.olarkCommands ) === 1 )
			? createOlarkTrail( {
					trail: Number( config.olarkTrail ) === 1,
					commands: Number( config.olarkCommands ) === 1,
					timezone: String( config.timezone || '' ),
					visitor:
						config.visitor && typeof config.visitor === 'object'
							? config.visitor
							: null,
				} )
			: null;

	const crispCommands =
		providers.includes( 'crisp' ) && Number( config.crispCommands ) === 1
			? createCrispCommands()
			: null;

	const loadChat = async ( provider ) => {
		if ( loading.has( provider ) ) {
			return loading.get( provider );
		}

		const request = ( async () => {
			try {
				const data = await api(
					`${ baseUrl }livechat?provider=${ encodeURIComponent( provider ) }`
				);
				const scriptFn = new Function( data.script );
				scriptFn();
				loaded.add( provider );
				if ( provider === 'olark' ) {
					olarkTrail?.attach();
				}
				if ( provider === 'crisp' ) {
					crispCommands?.attach();
				}
				reconcile();
				return data;
			} catch ( error ) {
				availability[ provider ] = false;
				reconcile();
				// eslint-disable-next-line no-console -- a provider that fails to load is reported to the developer console only.
				console.error(
					'BlocksLiveChat: Failed to load',
					provider,
					error
				);
				return null;
			} finally {
				loading.delete( provider );
			}
		} )();

		loading.set( provider, request );
		return request;
	};

	const loadOlark = async () => {
		if ( window.olark ) {
			loaded.add( 'olark' );
			olarkTrail?.attach();
			reconcile();
			return;
		}

		const data = await loadChat( 'olark' );
		if (
			data &&
			document.querySelector(
				'[data-blocks-live-support],#blocks-live-support,#live-chimpmatic-support,#olark-box-container'
			)
		) {
			window.olark.configure( 'box.inline', true );
		}
	};

	const loadCrisp = async () => {
		if ( window.$crisp ) {
			loaded.add( 'crisp' );
			crispCommands?.attach();
			reconcile();
			return;
		}
		await loadChat( 'crisp' );
	};

	const loadTawk = async () => {
		if ( window.Tawk_API ) {
			loaded.add( 'tawk' );
			reconcile();
			return;
		}
		await loadChat( 'tawk' );
	};

	const loaders = {
		olark: loadOlark,
		crisp: loadCrisp,
		tawk: loadTawk,
	};

	const loadEnabledProviders = async () => {
		await Promise.all(
			providers.map( ( provider ) => loaders[ provider ]?.() )
		);
		reconcile();
	};

	const scheduleTransition = ( nextTransitionAt ) => {
		if ( state.transitionTimer !== null ) {
			window.clearTimeout( state.transitionTimer );
			state.transitionTimer = null;
		}

		if ( typeof nextTransitionAt !== 'string' || nextTransitionAt === '' ) {
			return;
		}

		const transitionAt = Date.parse( nextTransitionAt );
		if ( ! Number.isFinite( transitionAt ) ) {
			return;
		}

		const delay = Math.min(
			Math.max( transitionAt - Date.now() + 250, 250 ),
			maxTimerDelay
		);
		state.transitionTimer = window.setTimeout( refreshHours, delay );
	};

	const updateSupportState = async ( hours ) => {
		state.supportOpen = hours?.isOpen === true;
		scheduleTransition( hours?.nextTransitionAt || null );
		reconcile();

		if ( state.supportOpen ) {
			await loadEnabledProviders();
		}
	};

	async function refreshHours() {
		if ( ! geoConfig.hoursUrl ) {
			await updateSupportState( null );
			return;
		}

		state.lastRefreshAt = Date.now();
		try {
			const hours = await api( buildRequestUrl( geoConfig.hoursUrl ) );
			await updateSupportState( hours );
		} catch {
			await updateSupportState( null );
		}
	}

	const revalidateAfterResume = () => {
		if ( ! state.initialized || document.visibilityState === 'hidden' ) {
			return;
		}
		if ( state.pendingReload ) {
			reloadForOlark();
			return;
		}
		if ( Date.now() - state.lastRefreshAt < 30000 ) {
			return;
		}
		refreshHours();
	};

	const initialize = async () => {
		reconcile();
		const runtime =
			window.blocksGeoReady instanceof Promise
				? await window.blocksGeoReady
				: null;

		state.initialized = true;
		state.lastRefreshAt = Date.now();
		await updateSupportState( runtime?.hours || null );
	};

	window.addEventListener( 'blocks:chat-availability', ( event ) => {
		const provider = event.detail?.provider;
		if ( ! providers.includes( provider ) ) {
			return;
		}

		availability[ provider ] = event.detail?.available === true;
		reconcile();
	} );
	window.addEventListener( 'blocks:chat-visible', ( event ) => {
		if (
			event.detail?.provider !== 'olark' ||
			state.activeProvider !== 'olark'
		) {
			return;
		}
		confirmOlarkVisible();
	} );
	document.addEventListener( 'visibilitychange', revalidateAfterResume );
	window.addEventListener( 'focus', revalidateAfterResume );
	window.addEventListener( 'pageshow', revalidateAfterResume );

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initialize, {
			once: true,
		} );
	} else {
		initialize();
	}

	return {
		loadOlark,
		loadCrisp,
		loadTawk,
		loadEnabledProviders,
		refreshHours,
		updateSupportState,
		getState: () => ( {
			supportOpen: state.supportOpen,
			activeProvider: state.activeProvider,
			availability: { ...availability },
			loaded: [ ...loaded ],
			olarkVisible: state.olarkVisible,
			pendingReload: state.pendingReload,
			phase: state.phase,
		} ),
		olarkTrail,
		crispCommands,
	};
} )();

window.BlocksLiveChat = BlocksLiveChat;
