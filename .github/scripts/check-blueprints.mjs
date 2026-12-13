// Checks the Playground blueprints (CI job "Docs").
//
// 1. The blueprints must be identical except for the plugin source (steps[0].pluginData), the
//    title, description, landing page and login, so their seed steps cannot drift apart. The develop
//    variants may append extra debug steps after the shared ones (SCRIPT_DEBUG, Editor test user).
// 2. The keys seeded into guloli_settings must be exactly the keys of GULOLI_Settings::get_defaults(),
//    so a settings schema change that is not reflected in the blueprints fails the build.
// 3. The seeded social_links must use platform ids that exist in includes/social-platforms.php, and
//    the demo avatar URL must point at a file that exists in the repository.
//
// Usage: node .github/scripts/check-blueprints.mjs

import { existsSync, readFileSync } from 'node:fs';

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
			errors.push( `${ files[ 0 ] } and ${ file } differ beyond the plugin source, meta.description${ editorVariant ? ', meta.title, login, landingPage' : '' } and the trailing debug steps. Keep the seed steps identical.` );
		}
	} );

	// The trailing steps are exempt from the comparison above, so check them here. The develop
	// variants may only append these steps, in this order: the Editor user, then (Editor variant)
	// the login as that user, then SCRIPT_DEBUG. The login must come before SCRIPT_DEBUG, otherwise
	// the page opens as administrator.
	const sharedCount = blueprints[ 0 ].steps.length;
	files.slice( 1 ).forEach( ( file, i ) => {
		const trailing = blueprints[ i + 1 ].steps.slice( sharedCount );
		const kinds = trailing.map( ( step ) => step.step + ( step.step === 'runPHP' && /wp_insert_user/.test( step.code ) ? ':editor-user' : '' ) );
		const expectedKinds = file.endsWith( 'blueprint-develop-editor.json' )
			? [ 'runPHP:editor-user', 'login', 'defineWpConfigConsts' ]
			: [ 'runPHP:editor-user', 'defineWpConfigConsts' ];
		const login = trailing.find( ( step ) => step.step === 'login' );
		const debugStep = trailing.find( ( step ) => step.step === 'defineWpConfigConsts' );
		if ( kinds.join() !== expectedKinds.join() || ( login && login.username !== 'editor' ) || ! debugStep || debugStep.consts?.SCRIPT_DEBUG !== true ) {
			errors.push( `${ file }: trailing steps are (${ kinds.join( ', ' ) }), expected (${ expectedKinds.join( ', ' ) }) with SCRIPT_DEBUG true and a login as "editor".` );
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

if ( blueprints.every( Boolean ) ) {
	const catalogue = readFileSync( 'includes/social-platforms.php', 'utf8' );
	const platformIds = new Set( [ ...catalogue.matchAll( /^\t'([a-z0-9_-]+)'\s*=>\s*array\(/gm ) ].map( ( m ) => m[ 1 ] ) );
	if ( ! platformIds.size ) {
		errors.push( 'Could not read any platform ids from includes/social-platforms.php (layout changed?).' );
	}
	files.forEach( ( file, i ) => {
		const seedStep = blueprints[ i ].steps.find( ( step ) => step.step === 'runPHP' && /guloli_settings/.test( step.code ) );
		const code = seedStep ? seedStep.code : '';
		if ( ! seedStep ) {
			errors.push( `${ file }: no runPHP step seeding guloli_settings found.` );
		}
		if ( blueprints[ i ].features?.networking !== true ) {
			errors.push( `${ file }: features.networking must be true, the demo avatar is downloaded at setup time.` );
		}
		const used = [ ...code.matchAll( /'platform'\s*=>\s*'([^']+)'/g ) ].map( ( m ) => m[ 1 ] );
		if ( ! used.length ) {
			errors.push( `${ file }: no social_links platforms are seeded.` );
		}
		used.filter( ( id ) => ! platformIds.has( id ) ).forEach( ( id ) => errors.push( `${ file }: seeded social platform "${ id }" is not in includes/social-platforms.php.` ) );
		const image = code.match( /download_url\( '[^']*\/develop\/([^']+)' \)/ );
		if ( ! image || ! existsSync( image[ 1 ] ) ) {
			errors.push( `${ file }: demo avatar download_url() missing or its file (${ image ? image[ 1 ] : 'n/a' }) does not exist in the repository.` );
		}
		if ( ! /_wp_attachment_image_alt/.test( code ) ) {
			errors.push( `${ file }: the demo avatar needs alt text (_wp_attachment_image_alt).` );
		}
	} );
}

if ( errors.length ) {
	errors.forEach( ( e ) => console.error( `::error::${ e }` ) );
	process.exit( 1 );
}
console.log( 'Playground blueprints: seed steps identical, settings keys match get_defaults(), social platforms and avatar valid.' );
