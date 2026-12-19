( () => {
	'use strict';

	const counters = {};

	function addRow( tableId, template ) {
		const body = document.querySelector( `#${ tableId } tbody` );
		if ( ! body ) {
			return;
		}

		if ( ! Object.hasOwn( counters, tableId ) ) {
			counters[ tableId ] = body.querySelectorAll( 'tr' ).length;
		}

		const row = document.createElement( 'tr' );
		row.innerHTML = template( counters[ tableId ] );
		counters[ tableId ] += 1;
		body.appendChild( row );
	}

	function recurringRow( index ) {
		const days = [ 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' ];
		const checkboxes = days
			.map(
				( day, value ) =>
					`<label><input type="checkbox" name="recurring[${ index }][days][]" value="${ value }"> ${ day }</label>`
			)
			.join( ' ' );

		return (
			`<td>${ checkboxes }</td>` +
			`<td><input type="number" name="recurring[${ index }][discount]" value="0" min="0" max="90" style="width:70px"></td>` +
			`<td><input type="text" name="recurring[${ index }][label]" placeholder="e.g., Weekend Special" style="width:200px"></td>` +
			'<td><button type="button" class="button blocks-remove-row" aria-label="Remove rule">&times;</button></td>'
		);
	}

	function timeRow( index ) {
		const options = Array.from( { length: 24 }, ( unused, hour ) => {
			const label = `${ String( hour ).padStart( 2, '0' ) }:00`;
			return `<option value="${ hour }">${ label }</option>`;
		} ).join( '' );

		return (
			`<td><select name="time_rules[${ index }][start_hour]">${ options }</select></td>` +
			`<td><select name="time_rules[${ index }][end_hour]">${ options }</select></td>` +
			`<td><input type="number" name="time_rules[${ index }][extra_discount]" value="0" min="0" max="20" step="1" style="width:70px"></td>` +
			`<td><input type="text" name="time_rules[${ index }][label]" placeholder="e.g., Night Owl Bonus" style="width:200px"></td>` +
			'<td><button type="button" class="button blocks-remove-row" aria-label="Remove rule">&times;</button></td>'
		);
	}

	function overrideRow( index ) {
		return (
			`<td><input type="date" name="overrides[${ index }][date]"></td>` +
			`<td><input type="number" name="overrides[${ index }][discount]" value="0" min="0" max="90" style="width:70px"></td>` +
			`<td><input type="text" name="overrides[${ index }][label]" placeholder="e.g., Black Friday" style="width:200px"></td>` +
			'<td><button type="button" class="button blocks-remove-row" aria-label="Remove rule">&times;</button></td>'
		);
	}

	function init() {
		document
			.getElementById( 'add-recurring' )
			?.addEventListener( 'click', () =>
				addRow( 'recurring-rules', recurringRow )
			);
		document
			.getElementById( 'add-time-rule' )
			?.addEventListener( 'click', () =>
				addRow( 'time-rules', timeRow )
			);
		document
			.getElementById( 'add-override' )
			?.addEventListener( 'click', () =>
				addRow( 'override-rules', overrideRow )
			);

		document.addEventListener( 'click', ( event ) => {
			const button = event.target.closest( '.blocks-remove-row' );
			button?.closest( 'tr' )?.remove();
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
