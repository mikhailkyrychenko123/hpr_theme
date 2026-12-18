( function () {
	function setExpanded( button, panel, expanded ) {
		button.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
		panel.hidden = ! expanded;
		var icon = button.querySelector( '.hpr-catalog-filters-icon' );
		if ( icon ) icon.textContent = expanded ? '−' : '+';
	}

	function initCatalogFilters() {
		var mobile = window.matchMedia( '(max-width: 700px)' );
		document.querySelectorAll( '.hpr-catalog-filters' ).forEach( function ( filters ) {
			var button = filters.querySelector( '.hpr-catalog-filters-toggle' );
			var panel = filters.querySelector( '.hpr-catalog-filters-content' );
			if ( ! button || ! panel ) return;

			setExpanded( button, panel, ! mobile.matches );
			button.addEventListener( 'click', function () {
				setExpanded( button, panel, button.getAttribute( 'aria-expanded' ) !== 'true' );
			} );

			mobile.addEventListener( 'change', function ( event ) {
				setExpanded( button, panel, ! event.matches );
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initCatalogFilters );
	} else {
		initCatalogFilters();
	}
} )();
