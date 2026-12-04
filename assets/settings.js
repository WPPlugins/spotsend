( function () {
	document.querySelectorAll( '[data-spotsend-controls]' ).forEach( function ( box ) {
		var targets = box.getAttribute( 'data-spotsend-controls' ).split( ' ' ).map( function ( id ) {
			return document.getElementById( id );
		} ).filter( Boolean );
		box.addEventListener( 'change', function () {
			targets.forEach( function ( row ) {
				row.hidden = ! box.checked;
			} );
		} );
	} );
}() );
