( function () {
	'use strict';

	function updateLineCounters() {
		document
			.querySelectorAll( '.blocks-release-list' )
			.forEach( function ( textarea ) {
				const counter = document.querySelector(
					'[data-target="' + textarea.id + '"]'
				);
				if ( ! counter ) {
					return;
				}
				textarea.addEventListener( 'input', function () {
					const lines = textarea.value
						.trim()
						.split( '\n' )
						.filter( function ( line ) {
							return line.trim() !== '';
						} );
					counter.textContent = '(' + lines.length + ')';
				} );
			} );
	}

	function enforceSingleTerm() {
		const box = document.getElementById( 'changelog_pluginchecklist' );
		if ( ! box ) {
			return;
		}
		box.addEventListener( 'change', function ( event ) {
			if ( event.target.type !== 'checkbox' || ! event.target.checked ) {
				return;
			}
			box.querySelectorAll( 'input[type="checkbox"]' ).forEach(
				function ( checkbox ) {
					if ( checkbox !== event.target ) {
						checkbox.checked = false;
					}
				}
			);
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			updateLineCounters();
			enforceSingleTerm();
		} );
	} else {
		updateLineCounters();
		enforceSingleTerm();
	}
} )();
