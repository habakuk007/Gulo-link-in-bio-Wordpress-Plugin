// Version selector. Reads versions.json from the root of the deployed site (written by the workflow
// docs-pages.yml, no "mike"). Root = released version, /next/ = develop branch.
( function () {
	var script = document.currentScript;
	if ( ! script || ! window.fetch ) {
		return;
	}
	// This script lives in <version root>/javascripts/; the unreleased docs are one folder deeper.
	var versionRoot = new URL( '../', script.src );
	var siteRoot = /\/next\/$/.test( versionRoot.pathname ) ? new URL( '../', versionRoot ) : versionRoot;
	var current = siteRoot.href === versionRoot.href ? 'stable' : 'next';
	var title = document.querySelector( '.md-header__title' );
	if ( ! title ) {
		return;
	}
	fetch( new URL( 'versions.json', siteRoot ) )
		.then( function ( r ) { return r.ok ? r.json() : []; } )
		.then( function ( versions ) {
			if ( ! versions.length ) {
				return;
			}
			var page = location.href.slice( versionRoot.href.length );
			var label = document.createElement( 'label' );
			label.className = 'guloli-version';
			var text = document.createElement( 'span' );
			text.className = 'guloli-version-label';
			text.textContent = 'Version: ';
			var select = document.createElement( 'select' );
			versions.forEach( function ( v ) {
				var option = document.createElement( 'option' );
				option.value = v.alias;
				option.textContent = v.title;
				option.selected = v.alias === current;
				select.appendChild( option );
			} );
			select.setAttribute( 'aria-label', 'Version' );
			var go = document.createElement( 'button' );
			go.type = 'button';
			go.textContent = 'Go';
			// A button instead of navigating on change: no change of context just by arrowing through the options (WCAG 3.2.2).
			go.addEventListener( 'click', function () {
				var target = new URL( select.value === 'next' ? 'next/' : '', siteRoot );
				// Same page in the other version; fall back to its start page when it does not exist there.
				var url = new URL( page, target );
				fetch( url, { method: 'HEAD' } )
					.then( function ( r ) { location.href = r.ok ? url.href : target.href; } )
					.catch( function () { location.href = target.href; } );
			} );
			label.appendChild( text );
			label.appendChild( select );
			label.appendChild( go );
			// Next to the title, not inside it: the title block fills the whole header height, so a child would wrap below the bar.
			title.after( label );
		} )
		.catch( function () {} );
}() );
