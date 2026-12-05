// Checks the Playground blueprints (CI job "Docs").
//
// 1. The blueprints must be identical except for the plugin source (steps[0].pluginData), the
//    title, description, landing page and login, so their seed steps cannot drift apart. The develop
//    variants may append extra debug steps after the shared ones (SCRIPT_DEBUG, Editor test user).
// 2. The keys seeded into guloli_settings must be exactly the keys of GULOLI_Settings::get_defaults(),
//    so a settings schema change that is not reflected in the blueprints fails the build.
//
// Usage: node .github/scripts/check-blueprints.mjs

import { readFileSync } from 'node:fs';

const files = [
	'.wordpress-org/blueprints/blueprint.json',
	'docs/dev/playground/blueprint-develop.json',
	'docs/dev/playground/blueprint-develop-editor.json',
];
const errors = [];
const blueprints = files.map( ( file ) => {
	try {
		return JSON.parse( readFileSync( file, 'utf8' ) );
	} catch ( e ) {
		errors.push( `${ file }: ${ e.message }` );
		return null;
	}
} );

function seedKeys( code ) {
	const block = code.match( /'guloli_settings',\s*array\(([\s\S]*?)\n\t\)\s*\);/ );
	return block ? [ ...block[ 1 ].matchAll( /^\s*'([a-z_]+)'\s*=>/gm ) ].map( ( m ) => m[ 1 ] ).sort() : null;
}

if ( blueprints.every( Boolean ) ) {
	const normalize = ( bp, editorVariant = false ) => {
		const copy = JSON.parse( JSON.stringify( bp ) );
		delete copy.meta.description;
		if ( editorVariant ) {
			// The Editor variant logs in as the Editor and opens the settings page.
			delete copy.meta.title;
			delete copy.login;
			delete copy.landingPage;
		}
		delete copy.steps[ 0 ].pluginData;
		copy.steps = copy.steps.slice( 0, blueprints[ 0 ].steps.length );
		return JSON.stringify( copy );
	};
	files.slice( 1 ).forEach( ( file, i ) => {
		const editorVariant = file.endsWith( 'blueprint-develop-editor.json' );
		if ( normalize( blueprints[ 0 ], editorVariant ) !== normalize( blueprints[ i + 1 ], editorVariant ) ) {
			errors.push( `${ files[ 0 ] } and ${ file } differ beyond the plugin source and meta.description. Keep the seed steps identical.` );
		}
	} );

	const settings = readFileSync( 'includes/class-guloli-settings.php', 'utf8' );
	const defaults = settings.match( /function get_defaults\(\)[\s\S]*?return array\(([\s\S]*?)\n\t\t\);/ );
	const expected = defaults ? [ ...defaults[ 1 ].matchAll( /^\s*'([a-z_]+)'\s*=>/gm ) ].map( ( m ) => m[ 1 ] ).sort() : null;
	if ( ! expected ) {
		errors.push( 'Could not read the keys of GULOLI_Settings::get_defaults().' );
	} else {
		files.forEach( ( file, i ) => {
			const keys = seedKeys( blueprints[ i ].steps[ 1 ].code );
			if ( ! keys || keys.join() !== expected.join() ) {
				errors.push( `${ file }: seeded guloli_settings keys (${ keys ? keys.join( ', ' ) : 'not found' }) differ from get_defaults() (${ expected.join( ', ' ) }).` );
			}
		} );
	}
}

if ( errors.length ) {
	errors.forEach( ( e ) => console.error( `::error::${ e }` ) );
	process.exit( 1 );
}
console.log( 'Playground blueprints: seed steps identical and settings keys match get_defaults().' );
