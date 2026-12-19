/**
 * Blocks Admin
 *
 * @package
 */
( function () {
	'use strict';

	// Helpers.

	function $( selector, parent ) {
		return ( parent || document ).querySelector( selector );
	}

	function $$( selector, parent ) {
		return ( parent || document ).querySelectorAll( selector );
	}

	function createElement( tag, attrs, content ) {
		const el = document.createElement( tag );
		if ( attrs ) {
			Object.keys( attrs ).forEach( function ( key ) {
				if ( key === 'class' ) {
					el.className = attrs[ key ];
				} else if ( key.indexOf( 'data-' ) === 0 ) {
					el.setAttribute( key, attrs[ key ] );
				} else {
					el[ key ] = attrs[ key ];
				}
			} );
		}
		if ( content ) {
			el.textContent = content;
		}
		return el;
	}

	function escapeHtml( text ) {
		const div = document.createElement( 'div' );
		div.textContent = text;
		return div.innerHTML;
	}

	// Categories.

	function initCategoryTabs() {
		const tabs = $$( '.blocks-category-tab' );

		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function ( e ) {
				e.preventDefault();

				const target = tab.getAttribute( 'href' );

				$$( '#blocks-category-tabs li' ).forEach( function ( li ) {
					li.classList.remove( 'tabs' );
				} );

				tab.parentElement.classList.add( 'tabs' );

				$$( '#blocks-category-all .tabs-panel' ).forEach(
					function ( panel ) {
						panel.classList.add( 'blocks-hidden' );
					}
				);

				const targetPanel = $( target );
				if ( targetPanel ) {
					targetPanel.classList.remove( 'blocks-hidden' );
				}
			} );
		} );
	}

	function initCategoryAddToggle() {
		const toggleBtn = $( '#blocks-category-add-toggle' );
		if ( ! toggleBtn ) {
			return;
		}

		toggleBtn.addEventListener( 'click', function ( e ) {
			e.preventDefault();

			const addForm = $( '#blocks-category-add' );
			const input = $( '#new-blocks-category' );

			if ( addForm.style.display === 'none' || ! addForm.style.display ) {
				addForm.style.display = 'block';
				if ( input ) {
					input.focus();
				}
			} else {
				addForm.style.display = 'none';
			}
		} );
	}

	function categoryExists( categoryName ) {
		const checkboxes = $$(
			'#blocks-category-all-tab .categorychecklist input[type="checkbox"]'
		);
		const lowerName = categoryName.toLowerCase();

		for ( let i = 0; i < checkboxes.length; i++ ) {
			const label = checkboxes[ i ].parentElement.textContent.trim();
			if ( label.toLowerCase() === lowerName ) {
				return true;
			}
		}
		return false;
	}

	function addCategoryToDom( categoryName ) {
		const timestamp = Date.now();
		const listItem = createElement( 'li', {
			id: 'blocks-category-new-' + timestamp,
		} );
		const label = createElement( 'label', { class: 'selectit' } );
		const checkbox = createElement( 'input', {
			type: 'checkbox',
			name: 'blocks_category_new[]',
			value: categoryName,
			checked: true,
		} );
		label.appendChild( checkbox );
		label.appendChild( document.createTextNode( ' ' + categoryName ) );
		listItem.appendChild( label );

		const checklist = $( '#blocks-category-all-tab .categorychecklist' );
		if ( checklist ) {
			checklist.appendChild( listItem );
		}
	}

	function showSuccessMessage( message, duration ) {
		duration = duration || 3000;
		const messageDiv = createElement( 'div', {
			class: 'notice notice-success is-dismissible',
		} );
		messageDiv.appendChild( createElement( 'p', null, message ) );
		messageDiv.style.margin = '10px 0';

		const adder = $( '#blocks-category-adder' );
		if ( adder && adder.parentNode ) {
			// phpcs:ignore WordPressVIPMinimum.JS.HTMLExecutingFunctions.insertBefore -- messageDiv created locally with escaped content.
			adder.parentNode.insertBefore( messageDiv, adder.nextSibling );

			setTimeout( function () {
				messageDiv.style.opacity = '0';
				messageDiv.style.transition = 'opacity 0.5s';
				setTimeout( function () {
					messageDiv.remove();
				}, 500 );
			}, duration );
		}
	}

	function initCategoryAddSubmit() {
		const submitBtn = $( '#blocks-category-add-submit' );
		if ( ! submitBtn ) {
			return;
		}

		submitBtn.addEventListener( 'click', function ( e ) {
			e.preventDefault();

			const input = $( '#new-blocks-category' );
			const categoryName = input ? input.value.trim() : '';

			const refuse = ( message ) => {
				if ( input ) {
					input.setCustomValidity( message );
					input.reportValidity();
					input.addEventListener(
						'input',
						() => input.setCustomValidity( '' ),
						{ once: true }
					);
					input.focus();
				}
			};

			if ( categoryName === '' ) {
				refuse( 'Please enter a category name' );
				return;
			}

			if ( categoryExists( categoryName ) ) {
				refuse( 'A category with this name already exists' );
				return;
			}

			addCategoryToDom( categoryName );

			if ( input ) {
				input.value = '';
			}
			const addForm = $( '#blocks-category-add' );
			if ( addForm ) {
				addForm.style.display = 'none';
			}

			showSuccessMessage(
				'Category will be created when you save the block.'
			);
		} );
	}

	function initCategoryInputEnter() {
		const input = $( '#new-blocks-category' );
		if ( ! input ) {
			return;
		}

		input.addEventListener( 'keypress', function ( e ) {
			if ( e.which === 13 || e.keyCode === 13 ) {
				e.preventDefault();
				const submitBtn = $( '#blocks-category-add-submit' );
				if ( submitBtn ) {
					submitBtn.click();
				}
			}
		} );
	}

	// Tags.

	function updateTagsTextarea() {
		const tags = [];
		$$( '.tagchecklist span' ).forEach( function ( span ) {
			const deleteBtn = $( '.ntdelbutton', span );
			if ( deleteBtn && deleteBtn.dataset.tag ) {
				tags.push( deleteBtn.dataset.tag );
			}
		} );

		const textarea = $( '#blocks-tags-input' );
		if ( textarea ) {
			textarea.value = tags.join( ', ' );
		}
	}

	function addTagToChecklist( tagName ) {
		if ( ! tagName ) {
			return;
		}

		const existingTags = $$( '.tagchecklist span' );
		for ( let i = 0; i < existingTags.length; i++ ) {
			const deleteBtn = $( '.ntdelbutton', existingTags[ i ] );
			if ( deleteBtn && deleteBtn.dataset.tag === tagName ) {
				return;
			}
		}

		const tagSpan = createElement( 'span' );
		const deleteLink = createElement(
			'a',
			{ class: 'ntdelbutton', 'data-tag': tagName },
			'X'
		);
		tagSpan.appendChild( deleteLink );
		tagSpan.appendChild( document.createTextNode( ' ' + tagName ) );

		const checklist = $( '.tagchecklist' );
		if ( checklist ) {
			checklist.appendChild( tagSpan );
		}

		updateTagsTextarea();
	}

	function removeTagFromChecklist( tagName ) {
		$$( '.tagchecklist span' ).forEach( function ( span ) {
			const deleteBtn = $( '.ntdelbutton', span );
			if ( deleteBtn && deleteBtn.dataset.tag === tagName ) {
				span.remove();
			}
		} );

		updateTagsTextarea();
	}

	function initializeTags() {
		const textarea = $( '#blocks-tags-input' );
		if ( ! textarea || ! textarea.value ) {
			return;
		}

		const tags = textarea.value.split( ',' );
		tags.forEach( function ( tag ) {
			tag = tag.trim();
			if ( tag ) {
				addTagToChecklist( tag );
			}
		} );
	}

	function initTagAddButton() {
		const addBtn = $( '.tagadd' );
		if ( ! addBtn ) {
			return;
		}

		addBtn.addEventListener( 'click', function ( e ) {
			e.preventDefault();

			const input = $( '#new-tag-blocks-tag' );
			const tagValue = input ? input.value.trim() : '';

			if ( tagValue ) {
				const tags = tagValue.split( ',' );
				tags.forEach( function ( tag ) {
					tag = tag.trim();
					if ( tag ) {
						addTagToChecklist( tag );
					}
				} );

				if ( input ) {
					input.value = '';
				}
			}
		} );
	}

	function initTagInputEnter() {
		const input = $( '#new-tag-blocks-tag' );
		if ( ! input ) {
			return;
		}

		input.addEventListener( 'keypress', function ( e ) {
			if ( e.which === 13 || e.keyCode === 13 ) {
				e.preventDefault();
				const addBtn = $( '.tagadd' );
				if ( addBtn ) {
					addBtn.click();
				}
			}
		} );
	}

	function initTagDeleteButtons() {
		document.addEventListener( 'click', function ( e ) {
			if ( e.target.classList.contains( 'ntdelbutton' ) ) {
				e.preventDefault();
				const tagName = e.target.dataset.tag;
				if ( tagName ) {
					removeTagFromChecklist( tagName );
				}
			}
		} );
	}

	function initTagCloudToggle() {
		const toggleLink = $( '#link-blocks-tag' );
		if ( ! toggleLink ) {
			return;
		}

		toggleLink.addEventListener( 'click', function ( e ) {
			e.preventDefault();

			const cloud = $( '#tagcloud-blocks-tag' );
			if ( ! cloud ) {
				return;
			}

			const isExpanded =
				toggleLink.getAttribute( 'aria-expanded' ) === 'true';

			if ( isExpanded ) {
				cloud.classList.add( 'blocks-hidden' );
				toggleLink.setAttribute( 'aria-expanded', 'false' );
			} else {
				cloud.classList.remove( 'blocks-hidden' );
				toggleLink.setAttribute( 'aria-expanded', 'true' );
			}
		} );
	}

	function initTagCloudLinks() {
		document.addEventListener( 'click', function ( e ) {
			if ( e.target.classList.contains( 'tag-cloud-link' ) ) {
				e.preventDefault();
				const tagName = e.target.dataset.tagName;
				if ( tagName ) {
					addTagToChecklist( tagName );
				}
			}
		} );
	}

	// Shortcode copy.

	function initShortcodeCopy() {
		document.addEventListener( 'click', function ( e ) {
			if (
				! e.target.classList.contains( 'shortcode-copy' ) &&
				! e.target.closest( '.shortcode-copy' )
			) {
				return;
			}

			e.preventDefault();

			const button = e.target.classList.contains( 'shortcode-copy' )
				? e.target
				: e.target.closest( '.shortcode-copy' );
			const shortcodeSpan = button.closest( '.shortcode' );
			if ( ! shortcodeSpan ) {
				return;
			}

			const input = shortcodeSpan.querySelector( 'input' );
			if ( ! input ) {
				return;
			}

			const fallback = function () {
				input.focus();
				input.select();
				document.execCommand( 'copy' );
			};

			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( input.value ).catch( fallback );
			} else {
				fallback();
			}
		} );
	}

	// Delete button.

	function initDeleteButton() {
		document.addEventListener( 'click', function ( e ) {
			if ( ! e.target.classList.contains( 'blocks-delete-btn' ) ) {
				return;
			}

			e.preventDefault();

			const button = e.target;
			const confirmMessage = button.dataset.confirm;
			const nonce = button.dataset.nonce;

			// eslint-disable-next-line no-alert
			if ( confirm( confirmMessage ) ) {
				const form = button.closest( 'form' );
				if ( form ) {
					const nonceInput =
						form.querySelector( '[name="_wpnonce"]' );
					const actionInput = form.querySelector( '[name="action"]' );

					if ( nonceInput ) {
						nonceInput.value = nonce;
					}
					if ( actionInput ) {
						actionInput.value = 'delete';
					}
					form.submit();
				}
			}
		} );
	}

	// Duplicate button.

	function initDuplicateButton() {
		const duplicateBtn = $( '#blocks-duplicate-btn' );
		if ( ! duplicateBtn ) {
			return;
		}

		duplicateBtn.addEventListener( 'click', function ( e ) {
			e.preventDefault();

			const postId = duplicateBtn.dataset.postId;
			const actionUrl = duplicateBtn.dataset.actionUrl;
			const nonce = duplicateBtn.dataset.nonce;

			const form = document.createElement( 'form' );
			form.method = 'POST';
			form.action = actionUrl;

			const nonceInput = createElement( 'input', {
				type: 'hidden',
				name: '_wpnonce',
				value: nonce,
			} );
			form.appendChild( nonceInput );

			const postIdInput = createElement( 'input', {
				type: 'hidden',
				name: 'post_ID',
				value: postId,
			} );
			form.appendChild( postIdInput );

			const actionInput = createElement( 'input', {
				type: 'hidden',
				name: 'action',
				value: 'copy',
			} );
			form.appendChild( actionInput );

			document.body.appendChild( form );
			form.submit();
		} );
	}

	// Range outputs.

	function initRangeOutputs() {
		[
			[
				'blocks-popup-overlay-opacity',
				'blocks-popup-overlay-opacity-value',
				'',
			],
			[
				'blocks-banner-bg-opacity',
				'blocks-banner-bg-opacity-value',
				'',
			],
			[ 'blocks-banner-bg-blur', 'blocks-banner-bg-blur-value', 'px' ],
		].forEach( function ( config ) {
			const input = document.getElementById( config[ 0 ] );
			const output = document.getElementById( config[ 1 ] );
			if ( ! input || ! output ) {
				return;
			}

			input.addEventListener( 'input', function () {
				output.textContent = input.value + config[ 2 ];
			} );
		} );
	}

	// Banner products.

	function initBannerProducts() {
		const bpConfig = window.blocksBannerProducts || {};

		const productSelect = document.getElementById(
			'blocks-banner-product-id'
		);
		if ( ! productSelect ) {
			return;
		}

		const variationsRow = document.getElementById(
			'blocks-banner-variations-row'
		);
		const variationsContainer = document.getElementById(
			'blocks-banner-variations-container'
		);
		const variationIdsInput = document.getElementById(
			'blocks-banner-variation-ids'
		);
		const buttonRow = document.getElementById( 'blocks-banner-button-row' );
		const styleRow = document.getElementById( 'blocks-banner-style-row' );
		const discountRow = document.getElementById(
			'blocks-banner-discount-row'
		);
		const expiryRow = document.getElementById( 'blocks-banner-expiry-row' );

		function showRelatedRows() {
			[
				variationsRow,
				buttonRow,
				styleRow,
				discountRow,
				expiryRow,
			].forEach( function ( el ) {
				if ( el ) {
					el.style.display = '';
				}
			} );
		}

		function hideRelatedRows() {
			[
				variationsRow,
				buttonRow,
				styleRow,
				discountRow,
				expiryRow,
			].forEach( function ( el ) {
				if ( el ) {
					el.style.display = 'none';
				}
			} );
		}

		function clearVariations() {
			if ( variationsContainer ) {
				variationsContainer.innerHTML = '';
			}
			if ( variationIdsInput ) {
				variationIdsInput.value = '';
			}
		}

		function getSelectedVariationIds() {
			if ( ! variationIdsInput || ! variationIdsInput.value ) {
				return [];
			}
			return variationIdsInput.value
				.split( ',' )
				.map( function ( id ) {
					return parseInt( id, 10 );
				} )
				.filter( function ( id ) {
					return ! isNaN( id );
				} );
		}

		function updateVariationIdsInput() {
			if ( ! variationIdsInput || ! variationsContainer ) {
				return;
			}
			const checkboxes = variationsContainer.querySelectorAll(
				'input[type="checkbox"]:checked'
			);
			const ids = [];
			checkboxes.forEach( function ( cb ) {
				ids.push( cb.value );
			} );
			variationIdsInput.value = ids.join( ',' );
		}

		function renderVariations( variations ) {
			if ( ! variationsContainer ) {
				return;
			}

			if ( ! variations || variations.length === 0 ) {
				variationsContainer.innerHTML =
					'<p style="color:#666;">' +
					( ( bpConfig.i18n && bpConfig.i18n.noVariations ) ||
						'No variations found.' ) +
					'</p>';
				return;
			}

			const selectedIds = getSelectedVariationIds();
			let html = '';

			variations.forEach( function ( variation ) {
				const isChecked =
					selectedIds.indexOf( variation.id ) !== -1
						? ' checked'
						: '';
				const stockLabel = variation.in_stock
					? ''
					: ' <span style="color:#dc3232;font-size:11px;">(' +
						( ( bpConfig.i18n && bpConfig.i18n.outOfStock ) ||
							'Out of Stock' ) +
						')</span>';

				html += '<label style="display:block;margin-bottom:8px;">';
				html +=
					'<input type="checkbox" name="blocks-banner-variation-ids[]" value="' +
					variation.id +
					'"' +
					isChecked +
					' />';
				html +=
					' ' +
					escapeHtml( variation.name ) +
					' - ' +
					variation.price_html;
				html += stockLabel;
				html += '</label>';
			} );

			variationsContainer.innerHTML = html;
		}

		function loadVariations( productId ) {
			if ( ! variationsContainer ) {
				return;
			}

			variationsContainer.innerHTML =
				'<p style="color:#666;font-style:italic;">' +
				( ( bpConfig.i18n && bpConfig.i18n.loading ) || 'Loading...' ) +
				'</p>';

			fetch( bpConfig.restUrl + 'products/' + productId + '/variations', {
				method: 'GET',
				headers: { 'X-WP-Nonce': bpConfig.nonce },
			} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( data ) {
					if ( Array.isArray( data ) && data.length ) {
						renderVariations( data );
					} else {
						variationsContainer.innerHTML =
							'<p style="color:#dc3232;">' +
							( ( bpConfig.i18n && bpConfig.i18n.noVariations ) ||
								'No variations found.' ) +
							'</p>';
					}
				} )
				.catch( function () {
					variationsContainer.innerHTML =
						'<p style="color:#dc3232;">Error loading variations.</p>';
				} );
		}

		productSelect.addEventListener( 'change', function ( event ) {
			const productId = event.target.value;

			if ( ! productId ) {
				hideRelatedRows();
				clearVariations();
				return;
			}

			showRelatedRows();
			loadVariations( productId );
		} );

		if ( variationsContainer ) {
			variationsContainer.addEventListener(
				'change',
				updateVariationIdsInput
			);
		}
	}

	// Initialization.

	function init() {
		try {
			initCategoryTabs();
			initCategoryAddToggle();
			initCategoryAddSubmit();
			initCategoryInputEnter();
			initializeTags();
			initTagAddButton();
			initTagInputEnter();
			initTagDeleteButtons();
			initTagCloudToggle();
			initTagCloudLinks();
			initDuplicateButton();
			initShortcodeCopy();
			initDeleteButton();
			initRangeOutputs();
			initBannerProducts();
		} catch ( error ) {
			window.setTimeout( () => {
				throw error;
			} );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
