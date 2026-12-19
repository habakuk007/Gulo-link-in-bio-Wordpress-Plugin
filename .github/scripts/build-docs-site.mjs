// Builds the static documentation site (GitHub Pages) from the Markdown files in docs/.
//
// Usage: node .github/scripts/build-docs-site.mjs [outDir]   (default: _site)
// Needs the npm package "marked" (installed by the workflow docs-pages.yml, not a project dependency).
//
// - docs/<path>/README.md becomes <path>/index.html, other .md files become <name>.html.
// - Relative links between the pages are rewritten; links to files outside docs/ point to GitHub.
// - Images next to the pages are copied. No external fonts, no CDN. The only script is the cookieless Matomo
//   statistics snippet below (self-hosted, Site ID 30); docs/de/datenschutz.md explains it and has the opt-out.

import { copyFileSync, mkdirSync, readdirSync, readFileSync, rmSync, statSync, writeFileSync } from 'node:fs';
import { dirname, join, posix, relative, resolve, sep } from 'node:path';
import { Marked } from 'marked';

const outDir = resolve( process.argv[ 2 ] || '_site' );
const docsDir = resolve( 'docs' );
const repoUrl = 'https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/blob/develop/';
const langs = { en: 'English', de: 'Deutsch', fr: 'Français', es: 'Español', uk: 'Українська' };

// Same anchors as GitHub (and .github/scripts/check-doc-links.mjs). Works on the Markdown source of
// the heading, not on rendered HTML, so no tags have to be stripped.
function slug( heading ) {
	return heading
		.replace( /\[([^\]]*)\]\([^)]*\)/g, '$1' )
		.replace( /[`*_]/g, '' )
		.trim()
		.toLowerCase()
		.replace( /[^\p{L}\p{N}\s_-]/gu, '' )
		.replace( /\s/g, '-' );
}

function walk( dir, files = [] ) {
	for ( const entry of readdirSync( dir ) ) {
		const path = join( dir, entry );
		statSync( path ).isDirectory() ? walk( path, files ) : files.push( path );
	}
	return files;
}

// Path of a docs file inside the site, with forward slashes.
function target( rel ) {
	return rel.endsWith( '/README.md' ) || rel === 'README.md' ? rel.replace( /README\.md$/, 'index.html' ) : rel.replace( /\.md$/, '.html' );
}

function rewriteHref( href, fromRel ) {
	if ( /^([a-z][a-z0-9+.-]*:|#|\/\/)/i.test( href ) ) {
		return href;
	}
	const [ pathPart, hash ] = href.split( '#' );
	const abs = posix.normalize( posix.join( posix.dirname( fromRel ), pathPart ) );
	if ( abs.startsWith( '..' ) ) {
		// A file outside docs/ (SECURITY.md, README.md ...): link to the repository.
		return repoUrl + posix.normalize( posix.join( 'docs', posix.dirname( fromRel ), pathPart ) ) + ( hash ? '#' + hash : '' );
	}
	const out = pathPart.endsWith( '.md' ) ? target( abs ) : abs;
	return posix.relative( posix.dirname( target( fromRel ) ), out ) + ( hash ? '#' + hash : '' );
}

const css = `
:root{color-scheme:light dark;--fg:#1d2327;--bg:#fff;--muted:#50575e;--link:#5b21b6;--line:#d0d4d9;--code:#f3f4f6}
@media (prefers-color-scheme:dark){:root{--fg:#e6e8ea;--bg:#16181a;--muted:#b0b6bc;--link:#c4b5fd;--line:#3a3f44;--code:#23272b}}
*{box-sizing:border-box}
body{margin:0;font:1.0625rem/1.65 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:var(--fg);background:var(--bg)}
a{color:var(--link)}a:focus-visible{outline:3px solid currentColor;outline-offset:2px}
.skip{position:absolute;left:-999px}.skip:focus{left:1rem;top:1rem;background:var(--bg);padding:.5rem;z-index:1}
header,main,footer{max-width:50rem;margin:0 auto;padding:1rem}
nav ul{display:flex;flex-wrap:wrap;gap:.25rem 1rem;list-style:none;margin:0;padding:0}
nav a{display:inline-block;min-height:24px;padding-block:.25rem}
nav a[aria-current]{font-weight:700;color:var(--fg)}
img{max-width:100%;height:auto;border:1px solid var(--line);border-radius:4px}
table{border-collapse:collapse;display:block;overflow-x:auto}th,td{border:1px solid var(--line);padding:.4rem .6rem;text-align:left;vertical-align:top}
code,pre{background:var(--code);border-radius:4px;font-size:.9em}code{padding:.1em .3em}pre{padding:1rem;overflow-x:auto}pre code{padding:0}
h1,h2,h3{line-height:1.25}footer{color:var(--muted);font-size:.9rem}
`;

// Cookieless Matomo (self-hosted). disableCookies must come before trackPageView.
const matomo = `<script>
var _paq=window._paq=window._paq||[];
_paq.push(['disableCookies']);
_paq.push(['trackPageView']);
_paq.push(['enableLinkTracking']);
(function(){var u="https://statistik.trumpkin.de/";_paq.push(['setTrackerUrl',u+'matomo.php']);_paq.push(['setSiteId','30']);var d=document,g=d.createElement('script'),s=d.getElementsByTagName('script')[0];g.async=true;g.src=u+'matomo.js';s.parentNode.insertBefore(g,s);})();
</script>`;
const legal = ( base ) => `<span lang="de">Reichweitenmessung mit Matomo, ohne Cookies. <a href="https://trumpkin.de/impressum/">Impressum</a> · <a href="${ base }/de/datenschutz.html">Datenschutz</a></span>`;

const esc = ( s ) => s.replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /"/g, '&quot;' );

rmSync( outDir, { recursive: true, force: true } );
for ( const file of walk( docsDir ) ) {
	const rel = relative( docsDir, file ).split( sep ).join( '/' );
	if ( ! rel.endsWith( '.md' ) ) {
		if ( /\.(png|jpe?g|gif|svg|webp)$/i.test( rel ) ) {
			mkdirSync( dirname( join( outDir, rel ) ), { recursive: true } );
			copyFileSync( file, join( outDir, rel ) );
		}
		continue;
	}
	const marked = new Marked( {
		gfm: true,
		renderer: {
			heading( { tokens, depth, text } ) {
				return `<h${ depth } id="${ esc( slug( text ) ) }">${ this.parser.parseInline( tokens ) }</h${ depth }>\n`;
			},
			link( { href, title, tokens } ) {
				return `<a href="${ esc( rewriteHref( href, rel ) ) }"${ title ? ` title="${ esc( title ) }"` : '' }>${ this.parser.parseInline( tokens ) }</a>`;
			},
		},
	} );
	const source = readFileSync( file, 'utf8' );
	const title = ( source.match( /^# (.+)$/m ) || [ , 'Gulo Link-in-Bio' ] )[ 1 ];
	const lang = ( rel.match( /^(?:user|admin)\/([a-z]{2})\// ) || rel.match( /^(de)\/datenschutz\.md$/ ) || [] )[ 1 ] || 'en';
	const dest = target( rel );
	const base = posix.relative( posix.dirname( dest ), '.' ) || '.';
	const section = rel.split( '/' )[ 0 ];
	const links = [ [ 'user', 'User guide' ], [ 'admin', 'Administrator guide' ] ]
		.map( ( [ s, label ] ) => `<li><a href="${ base }/${ s }/${ lang }/"${ s === section ? ' aria-current="page"' : '' }>${ label }</a></li>` )
		.join( '' );
	const html = `<!DOCTYPE html>
<html lang="${ lang }">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${ esc( title ) }</title>
<style>${ css }</style>
${ matomo }
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header><nav aria-label="Documentation"><ul><li><a href="${ base }/">Gulo Link-in-Bio</a></li>${ links }</ul></nav></header>
<main id="main">
${ marked.parse( source ) }
</main>
<footer><p>${ legal( base ) } · <a href="https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin">Source on GitHub</a></p></footer>
</body>
</html>
`;
	mkdirSync( dirname( join( outDir, dest ) ), { recursive: true } );
	writeFileSync( join( outDir, dest ), html );
}

// Landing page: the language index of the user guide.
const index = Object.entries( langs ).map( ( [ code, name ] ) => `<li><a href="user/${ code }/" hreflang="${ code }" lang="${ code }">${ name }</a></li>` ).join( '' );
writeFileSync( join( outDir, 'index.html' ), `<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gulo Link-in-Bio documentation</title><style>${ css }</style>${ matomo }</head>
<body><a class="skip" href="#main">Skip to content</a>
<main id="main"><h1>Gulo Link-in-Bio documentation</h1>
<p>Free link-in-bio page for WordPress. Choose a language for the user guide:</p><ul>${ index }</ul>
<p><a href="admin/en/">Administrator guide</a> (English, Deutsch, Français, Español, Українська) · <a href="dev/styling.html">Styling API</a></p></main>
<footer><p><a href="https://wordpress.org/plugins/gulo-link-in-bio/">Plugin on WordPress.org</a> · ${ legal( '.' ) }</p></footer></body></html>
` );
console.log( `Site written to ${ outDir }` );
