/**
 * Gulo Link-in-Bio — Admin JavaScript
 *
 * Manages:
 *  - Dynamic links repeater (add / remove / reorder via sortable)
 *  - WordPress media uploader for profile image
 *  - Background-type radio toggle (gradient vs. solid)
 *  - wp-color-picker initialization
 *  - JSON serialization of links into the hidden field before form submit
 *  - Social links picker (add / remove / reorder platform rows)
 *
 * @param {Function} $ jQuery object.
 * @package
 */

( function( $ ) {
	'use strict';

	// ── DOM references ──────────────────────────────────────────────

	const $linksList = $( '#lib-links-list' );
	const $linksJson = $( '#lib-links-json' );
	const $addLinkBtn = $( '#lib-add-link' );
	const $addHeadingBtn = $( '#lib-add-heading' );
	const i18n = guloAdmin.i18n || {};
	const $uploadBtn = $( '#lib-upload-image' );
	const $removeImgBtn = $( '#lib-remove-image' );
	const $imageField = $( '#lib-profile-image' );
	const $imagePreview = $( '#lib-image-preview' );
	const $bgTypeRadios = $( '.lib-bg-type-radio' );
	const $bgGradient = $( '#lib-bg-gradient' );
	const $bgSolid = $( '#lib-bg-solid' );

	// ── Color pickers ───────────────────────────────────────────────

	// Design fields are only rendered for users with the design capability.
	if ( guloAdmin.canDesign ) {
		$( '.lib-color-picker' ).wpColorPicker();
	}

	// ── Background type toggle ──────────────────────────────────────

	function updateBgVisibility() {
		const type = $bgTypeRadios.filter( ':checked' ).val();
		if ( 'gradient' === type ) {
			$bgGradient.removeClass( 'hidden' );
			$bgSolid.addClass( 'hidden' );
		} else {
			$bgGradient.addClass( 'hidden' );
			$bgSolid.removeClass( 'hidden' );
		}
	}

	$bgTypeRadios.on( 'change', updateBgVisibility );
	updateBgVisibility();

	// ── Media uploader ──────────────────────────────────────────────

	let mediaFrame;

	$uploadBtn.on( 'click', function( e ) {
		e.preventDefault();

		if ( mediaFrame ) {
			mediaFrame.open();
			return;
		}

		mediaFrame = wp.media( {
			title: guloAdmin.mediaTitle,
			button: { text: guloAdmin.mediaButton },
			multiple: false,
			library: { type: 'image' },
		} );

		mediaFrame.on( 'select', function() {
			const attachment = mediaFrame
				.state()
				.get( 'selection' )
				.first()
				.toJSON();
			$imageField.val( attachment.url );
			$imagePreview.attr( 'src', attachment.url );
			$imagePreview.closest( '.lib-image-preview-wrap' ).removeClass( 'hidden' );
			$removeImgBtn.removeClass( 'hidden' );
		} );

		mediaFrame.open();
	} );

	$removeImgBtn.on( 'click', function( e ) {
		e.preventDefault();
		$imageField.val( '' );
		$imagePreview.attr( 'src', '' );
		$imagePreview.closest( '.lib-image-preview-wrap' ).addClass( 'hidden' );
		$( this ).addClass( 'hidden' );
	} );

	// ── Link row template ───────────────────────────────────────────

	/**
	 * Builds a link-row jQuery element.
	 *
	 * @param {string}  title  Link title.
	 * @param {string}  url    Link URL.
	 * @param {boolean} active Whether the link is active.
	 * @return {jQuery} The constructed row element.
	 */
	function buildLinkRow( title, url, active ) {
		const $row = $( '<div>', {
			class: 'lib-link-row',
			role: 'listitem',
		} );

		const $handle = $( '<span>', {
			class: 'lib-drag-handle',
			'aria-hidden': 'true',
			title: i18n.dragHandle || 'Drag to reorder',
			html: '&#9776;',
		} );

		const $fields = $( '<div>', { class: 'lib-link-fields' } );

		const $titleInput = $( '<input>', {
			type: 'text',
			class: 'lib-link-title',
			placeholder: i18n.linkTitle || 'Link title',
			value: title || '',
			'aria-label': i18n.linkTitle || 'Link title',
		} );

		const $urlInput = $( '<input>', {
			type: 'url',
			class: 'lib-link-url',
			placeholder: 'https://example.com',
			value: url || '',
			'aria-label': i18n.linkUrl || 'Link URL',
		} );

		const $activeLabel = $( '<label>' );
		const $activeCheck = $( '<input>', {
			type: 'checkbox',
			class: 'lib-link-active',
		} ).prop( 'checked', false !== active );
		$activeLabel.append( $activeCheck ).append( ' ' + ( i18n.active || 'Active' ) );

		$fields.append( $titleInput, $urlInput, $activeLabel );

		const $removeBtn = $( '<button>', {
			type: 'button',
			class: 'lib-remove-link button button-link-delete',
			text: i18n.remove || 'Remove',
			'aria-label': i18n.removeLink || 'Remove link',
		} );

		$row.append( $handle, $fields, $removeBtn );
		return $row;
	}

	/**
	 * Builds a heading-row jQuery element (title only, no URL).
	 *
	 * @param {string}  title  Heading text.
	 * @param {boolean} active Whether the heading is shown.
	 * @return {jQuery} The constructed row element.
	 */
	function buildHeadingRow( title, active ) {
		const $row = buildLinkRow( title, '', active );
		const $fields = $row.find( '.lib-link-fields' );

		$row.addClass( 'lib-heading-row' ).attr( 'data-type', 'heading' );
		$fields.find( '.lib-link-url' ).remove();
		$fields.find( '.lib-link-title' ).attr( {
			placeholder: i18n.headingPlaceholder || 'Heading text',
			'aria-label': i18n.headingLabel || 'Heading text',
		} );
		$fields.prepend(
			$( '<span>', {
				class: 'lib-heading-badge',
				text: i18n.headingBadge || 'Heading',
			} )
		);
		$row.find( '.lib-remove-link' ).attr(
			'aria-label',
			i18n.removeHeading || 'Remove heading'
		);
		return $row;
	}

	/**
	 * Builds the right row for a saved item; no type means a link.
	 *
	 * @param {Object} item Saved item.
	 * @return {jQuery} The constructed row element.
	 */
	function buildRow( item ) {
		if ( 'heading' === item.type ) {
			return buildHeadingRow( item.title, item.active );
		}
		return buildLinkRow( item.title, item.url, item.active );
	}

	// ── Render initial links ────────────────────────────────────────

	if ( guloAdmin.links && guloAdmin.links.length ) {
		$.each( guloAdmin.links, function( i, link ) {
			$linksList.append( buildRow( link ) );
		} );
	}

	// ── Add link ────────────────────────────────────────────────────

	$addLinkBtn.on( 'click', function() {
		const $row = buildLinkRow( '', '', true );
		$linksList.append( $row );
		$row.find( '.lib-link-title' ).trigger( 'focus' );
	} );

	// ── Add heading ─────────────────────────────────────────────────

	$addHeadingBtn.on( 'click', function() {
		const $row = buildHeadingRow( '', true );
		$linksList.append( $row );
		$row.find( '.lib-link-title' ).trigger( 'focus' );
	} );

	// ── Remove link (event delegation) ─────────────────────────────

	$linksList.on( 'click', '.lib-remove-link', function() {
		$( this ).closest( '.lib-link-row' ).remove();
	} );

	// ── Drag-to-sort ────────────────────────────────────────────────

	$linksList.sortable( {
		handle: '.lib-drag-handle',
		placeholder: 'lib-link-row ui-sortable-placeholder',
		tolerance: 'pointer',
		axis: 'y',
	} );

	// ── Serialize links to JSON before submit ───────────────────────

	$linksList.closest( 'form' ).on( 'submit', function() {
		const links = [];

		$linksList.find( '.lib-link-row' ).each( function() {
			const $r = $( this );
			if ( 'heading' === $r.attr( 'data-type' ) ) {
				links.push( {
					type: 'heading',
					title: $r.find( '.lib-link-title' ).val().trim(),
					active: $r.find( '.lib-link-active' ).is( ':checked' ),
				} );
				return;
			}
			links.push( {
				type: 'link',
				title: $r.find( '.lib-link-title' ).val().trim(),
				url: $r.find( '.lib-link-url' ).val().trim(),
				active: $r.find( '.lib-link-active' ).is( ':checked' ),
			} );
		} );

		$linksJson.val( JSON.stringify( links ) );
	} );

	// ── Social links ────────────────────────────────────────────────

	const social = guloAdmin.social || { platforms: {}, links: [] };
	const $socialList = $( '#lib-social-list' );
	const $socialJson = $( '#lib-social-json' );
	const $socialEmpty = $( '#lib-social-empty' );
	const $socialStatus = $( '#lib-social-status' );
	const $socialOptions = $( '#lib-social-options' );
	const $socialEnabled = $( '#lib-social-enabled' );
	const $socialStyle = $( '.lib-social-style-radio' );
	const $socialCustom = $( '#lib-social-custom-color' );

	/**
	 * Replaces %s in a translated template with a value.
	 *
	 * @param {string} template Template containing %s.
	 * @param {string} value    Replacement.
	 * @return {string} The filled string.
	 */
	function fill( template, value ) {
		return ( template || '%s' ).replace( '%s', value );
	}

	/**
	 * Announces a message to screen readers.
	 *
	 * @param {string} message Text to announce.
	 */
	function announce( message ) {
		$socialStatus.text( '' );
		window.setTimeout( function() {
			$socialStatus.text( message );
		}, 50 );
	}

	/**
	 * Builds an <svg><use/></svg> icon pointing at the admin sprite.
	 *
	 * @param {string} id Platform ID.
	 * @return {SVGElement} The icon element.
	 */
	function buildSocialIcon( id ) {
		const ns = 'http://www.w3.org/2000/svg';
		const svg = document.createElementNS( ns, 'svg' );
		const use = document.createElementNS( ns, 'use' );
		svg.setAttribute( 'class', 'lib-social-icon' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );
		use.setAttribute( 'href', '#si-' + String( id ).replace( /[^a-z0-9_-]/g, '' ) );
		svg.appendChild( use );
		return svg;
	}

	/**
	 * Builds a social-link row (logo, name, URL, show toggle, drag handle).
	 *
	 * @param {string}  id      Platform ID.
	 * @param {string}  url     Profile URL.
	 * @param {boolean} enabled Whether the icon is shown.
	 * @return {jQuery} The constructed row element.
	 */
	function buildSocialRow( id, url, enabled ) {
		const platform = social.platforms[ id ];
		const $row = $( '<div>', {
			class: 'lib-link-row lib-social-row',
			role: 'listitem',
			'data-platform': id,
		} );

		const $handle = $( '<span>', {
			class: 'lib-drag-handle',
			'aria-hidden': 'true',
			title: i18n.dragHandle || 'Drag to reorder',
			html: '&#9776;',
		} );

		const $name = $( '<span>', { class: 'lib-social-name' } )
			.append( buildSocialIcon( id ) )
			.append( $( '<span>', { text: platform.name } ) );

		const $fields = $( '<div>', { class: 'lib-link-fields' } );
		const $urlInput = $( '<input>', {
			type: 'text',
			class: 'lib-social-url',
			placeholder: platform.placeholder,
			value: url || '',
			'aria-label': platform.name + ': ' + ( i18n.socialUrl || 'Profile URL' ),
		} );
		const $label = $( '<label>' );
		const $check = $( '<input>', {
			type: 'checkbox',
			class: 'lib-social-enabled-row',
		} ).prop( 'checked', false !== enabled );
		$label.append( $check ).append( ' ' + ( i18n.socialEnabled || 'Show' ) );
		$fields.append( $name, $urlInput, $label );

		const $remove = $( '<button>', {
			type: 'button',
			class: 'lib-social-remove button button-link-delete',
			text: i18n.remove || 'Remove',
			'aria-label': fill( i18n.socialRemove, platform.name ),
		} );

		const $move = $( '<span>', { class: 'lib-social-move' } ).append(
			$( '<button>', {
				type: 'button',
				class: 'lib-social-up button',
				html: '&#8593;',
				'aria-label': fill( i18n.socialMoveUp, platform.name ),
			} ),
			$( '<button>', {
				type: 'button',
				class: 'lib-social-down button',
				html: '&#8595;',
				'aria-label': fill( i18n.socialMoveDown, platform.name ),
			} )
		);

		return $row.append( $handle, $fields, $move, $remove );
	}

	/** Disables picker buttons of platforms already in the list; toggles the empty hint. */
	function refreshSocialState() {
		const used = {};
		$socialList.children( '.lib-social-row' ).each( function() {
			used[ $( this ).attr( 'data-platform' ) ] = true;
		} );
		$( '.lib-social-add' ).each( function() {
			const taken = !! used[ $( this ).attr( 'data-platform' ) ];
			$( this ).prop( 'disabled', taken );
		} );
		$socialEmpty.toggleClass( 'hidden', $socialList.children().length > 0 );
	}

	$.each( social.links || [], function( i, link ) {
		if ( social.platforms[ link.platform ] ) {
			$socialList.append(
				buildSocialRow( link.platform, link.url, link.enabled )
			);
		}
	} );
	refreshSocialState();

	$( '.lib-social-add' ).on( 'click', function() {
		const id = $( this ).attr( 'data-platform' );
		if ( $socialList.children( '[data-platform="' + id + '"]' ).length ) {
			return;
		}
		const $row = buildSocialRow( id, '', true );
		$socialList.append( $row );
		refreshSocialState();
		announce( fill( i18n.socialAdded, social.platforms[ id ].name ) );
		$row.find( '.lib-social-url' ).trigger( 'focus' );
	} );

	$socialList.on( 'click', '.lib-social-remove', function() {
		const $row = $( this ).closest( '.lib-social-row' );
		const name = social.platforms[ $row.attr( 'data-platform' ) ].name;
		$row.remove();
		refreshSocialState();
		announce( fill( i18n.socialRemoved, name ) );
	} );

	// Non-drag alternative for reordering (WCAG 2.5.7): move buttons keep focus.
	$socialList.on( 'click', '.lib-social-up, .lib-social-down', function() {
		const $btn = $( this );
		const $row = $btn.closest( '.lib-social-row' );
		const up = $btn.hasClass( 'lib-social-up' );
		const $other = up ? $row.prev() : $row.next();
		if ( ! $other.length ) {
			return;
		}
		if ( up ) {
			$row.insertBefore( $other );
		} else {
			$row.insertAfter( $other );
		}
		$btn.trigger( 'focus' );
		announce(
			( i18n.socialMoved || '%1$s: %2$d' )
				.replace( '%1$s', social.platforms[ $row.attr( 'data-platform' ) ].name )
				.replace( '%2$d', $row.index() + 1 )
		);
	} );

	$socialList.sortable( {
		handle: '.lib-drag-handle',
		placeholder: 'lib-link-row ui-sortable-placeholder',
		tolerance: 'pointer',
		axis: 'y',
	} );

	/** Shows the options only while the master toggle is on; the color picker only for "custom". */
	function updateSocialVisibility() {
		$socialOptions.toggleClass( 'hidden', ! $socialEnabled.is( ':checked' ) );
		$socialCustom.toggleClass(
			'hidden',
			'custom' !== $socialStyle.filter( ':checked' ).val()
		);
	}

	$socialEnabled.on( 'change', updateSocialVisibility );
	$socialStyle.on( 'change', updateSocialVisibility );
	updateSocialVisibility();

	$socialList.closest( 'form' ).on( 'submit', function() {
		const links = [];
		$socialList.children( '.lib-social-row' ).each( function() {
			const $r = $( this );
			const url = $r.find( '.lib-social-url' ).val().trim();
			if ( '' === url ) {
				return;
			}
			links.push( {
				platform: $r.attr( 'data-platform' ),
				url,
				enabled: $r.find( '.lib-social-enabled-row' ).is( ':checked' ),
			} );
		} );
		$socialJson.val( JSON.stringify( links ) );
	} );
}( jQuery ) );
