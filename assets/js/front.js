/**
 * Horizontal Scrolling Announcement – keeps every ticker at the speed set in
 * the settings (pixels per second), whatever the length of its text.
 */
( function () {
	'use strict';

	function update( ticker ) {
		var track = ticker.querySelector( '.hsa-ticker__track' );
		var speed = parseFloat( ticker.getAttribute( 'data-speed' ) ) || 33;
		if ( ! track ) {
			return;
		}
		// The track is container width + text width; it moves its full width.
		ticker.style.setProperty( '--hsa-duration', ( track.offsetWidth / speed ).toFixed( 2 ) + 's' );
	}

	function init() {
		var tickers = document.querySelectorAll( '.hsa-ticker[data-speed]' );
		var observer = 'ResizeObserver' in window ? new ResizeObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				update( entry.target );
			} );
		} ) : null;

		Array.prototype.forEach.call( tickers, function ( ticker ) {
			update( ticker );
			if ( observer ) {
				observer.observe( ticker );
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
