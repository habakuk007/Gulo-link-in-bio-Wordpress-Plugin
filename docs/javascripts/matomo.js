// Cookieless Matomo statistics (self-hosted, Site ID 30). Described in de/datenschutz.md, which also has the opt-out.
// disableCookies must come before trackPageView.
var _paq = window._paq = window._paq || [];
_paq.push( [ 'disableCookies' ] );
_paq.push( [ 'trackPageView' ] );
_paq.push( [ 'enableLinkTracking' ] );
( function () {
	var u = 'https://statistik.trumpkin.de/';
	_paq.push( [ 'setTrackerUrl', u + 'matomo.php' ] );
	_paq.push( [ 'setSiteId', '30' ] );
	var d = document, g = d.createElement( 'script' ), s = d.getElementsByTagName( 'script' )[ 0 ];
	g.async = true;
	g.src = u + 'matomo.js';
	s.parentNode.insertBefore( g, s );
}() );
