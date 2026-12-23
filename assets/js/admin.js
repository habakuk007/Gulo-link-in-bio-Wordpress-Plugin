/**
 * Gulo Link-in-Bio — Admin JavaScript
 *
 * Manages:
 *  - Dynamic links repeater (add / remove / reorder via sortable)
 *  - WordPress media uploader for profile image and background image
 *  - Background-type radio toggle (gradient, solid or image)
 *  - Style presets (fill the design fields on click, without saving)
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
	const $bgImage = $( '#lib-bg-image' );
	const $bgImageId = $( '#lib-bg-image-id' );
	const $bgImagePreview = $( '#lib-bg-image-preview' );
	const $bgUploadBtn = $( '#lib-upload-bg-image' );
	const $bgRemoveBtn = $( '#lib-remove-bg-image' );

	// ── Color pickers ───────────────────────────────────────────────

	// Design fields are only rendered for users with the design capability.
	if ( guloAdmin.canDesign ) {
		$( '.lib-color-picker' ).wpColorPicker();
	}

	// ── Background type toggle ──────────────────────────────────────

	function updateBgVisibility() {
		const type = $bgTypeRadios.filter( ':checked' ).val();
		$bgGradient.toggleClass( 'hidden', 'gradient' !== type );
		// The background color is also the fallback under an image.
		$bgSolid.toggleClass( 'hidden', 'solid' !== type && 'image' !== type );
		$bgImage.toggleClass( 'hidden', 'image' !== type );
	}

	$bgTypeRadios.on( 'change', updateBgVisibility );
	updateBgVisibility();

	// ── Style presets ───────────────────────────────────────────────

	// Maps preset keys to their form fields; colors use the color picker widget.
	const presetColorFields = {
		gradient_start: '#lib-gradient-start',
		gradient_end: '#lib-gradient-end',
		background_color: '#lib-bg-color',
		profile_text_color: '#lib-text-color',
		button_bg_color: '#lib-btn-bg',
		button_text_color: '#lib-btn-text',
	};

	/**
	 * Fills the design fields from a preset. Nothing is saved; the user can still
	 * change every value and must click "Save Settings".
	 *
	 * @param {Object} preset Preset with a label and a values map.
	 */
	function applyPreset( preset ) {
		const values = preset.values || {};

		$.each( presetColorFields, function( key, selector ) {
			if ( values[ key ] ) {
				$( selector ).wpColorPicker( 'color', values[ key ] );
			}
		} );

		if ( values.background_type ) {
			$bgTypeRadios
				.filter( function() {
					return this.value === values.background_type;
				} )
				.prop( 'checked', true )
				.trigger( 'change' );
		}

		if ( values.button_style ) {
			$( 'input[name$="[button_style]"]' )
				.filter( function() {
					return this.value === values.button_style;
				} )
				.prop( 'checked', true );
		}

		const message = fill( i18n.presetApplied, preset.label );
		$( '#lib-preset-status' ).text( message );
		if ( window.wp && wp.a11y && wp.a11y.speak ) {
			wp.a11y.speak( message );
		}
	}

	// The presets are only localized (and rendered) for users with the design capability.
	if ( guloAdmin.canDesign && guloAdmin.presets ) {
		$( '#lib-presets' ).on( 'click', '.lib-preset-btn', function() {
			const preset = guloAdmin.presets[ $( this ).attr( 'data-preset' ) ];
			if ( preset ) {
				applyPreset( preset );
			}
		} );
	}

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

	// ── Logo link: the URL field only for "Custom URL" ──────────────

	const $imageLinkRadios = $( '.lib-image-link-radio' );

	function updateImageLinkVisibility() {
		const custom = 'custom' === $imageLinkRadios.filter( ':checked' ).val();
		$( '#lib-image-link-custom' ).toggleClass( 'hidden', ! custom );
		// Read-only (not disabled) keeps the value submitted, but a hidden
		// invalid URL cannot block saving.
		$( '#lib-image-link-url' ).prop( 'readonly', ! custom );
	}

	$imageLinkRadios.on( 'change', updateImageLinkVisibility );
	updateImageLinkVisibility();

	// ── Background image picker (stores the attachment ID) ──────────

	let bgFrame;

	$bgUploadBtn.on( 'click', function( e ) {
		e.preventDefault();

		if ( bgFrame ) {
			bgFrame.open();
			return;
		}

		bgFrame = wp.media( {
			title: guloAdmin.mediaTitle,
			button: { text: guloAdmin.mediaButton },
			multiple: false,
			library: { type: 'image' },
		} );

		bgFrame.on( 'select', function() {
			const attachment = bgFrame
				.state()
				.get( 'selection' )
				.first()
				.toJSON();
			const sizes = attachment.sizes || {};
			const previewUrl = ( sizes.medium || attachment ).url;
			$bgImageId.val( attachment.id );
			$bgImagePreview.attr( 'src', previewUrl );
			$bgImagePreview.closest( '.lib-image-preview-wrap' ).removeClass( 'hidden' );
			$bgRemoveBtn.removeClass( 'hidden' );
		} );

		bgFrame.open();
	} );

	$bgRemoveBtn.on( 'click', function( e ) {
		e.preventDefault();
		$bgImageId.val( '0' );
		$bgImagePreview.attr( 'src', '' );
		$bgImagePreview.closest( '.lib-image-preview-wrap' ).addClass( 'hidden' );
		$( this ).addClass( 'hidden' );
	} );

	// ── Move up / down (non-drag alternative, WCAG 2.5.7) ───────────

	const $linksStatus = $( '#lib-links-status' );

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
	 * Announces a message to screen readers via a live region.
	 *
	 * @param {jQuery} $region Live region element.
	 * @param {string} message Text to announce.
	 */
	function announceIn( $region, message ) {
		$region.text( '' );
		window.setTimeout( function() {
			$region.text( message );
		}, 50 );
	}

	/**
	 * Builds the move up / move down button pair shared by both lists.
	 * Labels are filled in by refreshMoveButtons().
	 *
	 * @return {jQuery} The wrapper holding both buttons.
	 */
	function buildMoveButtons() {
		return $( '<span>', { class: 'lib-move' } ).append(
			$( '<button>', {
				type: 'button',
				class: 'lib-move-up button',
				html: '&#8593;',
			} ),
			$( '<button>', {
				type: 'button',
				class: 'lib-move-down button',
				html: '&#8595;',
			} )
		);
	}

	/**
	 * Refreshes the accessible names and the end-of-list state of one row's
	 * move buttons. Uses aria-disabled so a pressed button keeps focus.
	 *
	 * @param {jQuery} $row The row.
	 * @param {string} name Name of the item, used in the button labels.
	 */
	function refreshMoveButtons( $row, name ) {
		const $up = $row.find( '.lib-move-up' );
		const $down = $row.find( '.lib-move-down' );
		$up.attr( 'aria-label', fill( i18n.socialMoveUp, name ) );
		$down.attr( 'aria-label', fill( i18n.socialMoveDown, name ) );
		$up.attr( 'aria-disabled', $row.is( ':first-child' ) ? 'true' : 'false' );
		$down.attr( 'aria-disabled', $row.is( ':last-child' ) ? 'true' : 'false' );
	}

	/**
	 * Wires move buttons, state refreshing and sortable updates for a list.
	 *
	 * @param {jQuery}   $list    The list container.
	 * @param {string}   rowClass Row selector, e.g. '.lib-link-row'.
	 * @param {Function} getName  Returns the display name of a row.
	 * @param {jQuery}   $region  Live region for announcements.
	 * @return {Function} Refresh function for all rows of the list.
	 */
	function initMovable( $list, rowClass, getName, $region ) {
		function refreshAll() {
			$list.children( rowClass ).each( function() {
				refreshMoveButtons( $( this ), getName( $( this ) ) );
			} );
		}

		$list.on( 'click', '.lib-move-up, .lib-move-down', function() {
			const $btn = $( this );
			if ( 'true' === $btn.attr( 'aria-disabled' ) ) {
				return;
			}
			const $row = $btn.closest( rowClass );
			const up = $btn.hasClass( 'lib-move-up' );
			const $other = up ? $row.prev() : $row.next();
			if ( ! $other.length ) {
				return;
			}
			if ( up ) {
				$row.insertBefore( $other );
			} else {
				$row.insertAfter( $other );
			}
			refreshAll();
			$btn.trigger( 'focus' );
			announceIn(
				$region,
				( i18n.socialMoved || '%1$s: %2$d' )
					.replace( '%1$s', getName( $row ) )
					.replace( '%2$d', $row.index() + 1 )
			);
		} );

		$list.on( 'sortupdate', refreshAll );
		return refreshAll;
	}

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

		$row.append( $handle, $fields, buildMoveButtons(), $removeBtn );
		return $row;
	}

	/**
	 * Builds a heading-row jQuery element (title and optional description, no URL).
	 *
	 * @param {string}  title       Heading text.
	 * @param {boolean} active      Whether the heading is shown.
	 * @param {string}  description Optional text under the heading.
	 * @return {jQuery} The constructed row element.
	 */
	function buildHeadingRow( title, active, description ) {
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
		const $description = $( '<textarea>', {
			class: 'lib-heading-description-field',
			rows: 2,
		} ).val( description || '' );
		$fields.find( '.lib-link-title' ).after(
			$( '<label>', { class: 'lib-heading-description-label' } ).append(
				$( '<span>', { text: i18n.headingDescription || 'Description (optional)' } ),
				$description
			)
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
			return buildHeadingRow( item.title, item.active, item.description );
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
		refreshLinkMoves();
		$row.find( '.lib-link-title' ).trigger( 'focus' );
	} );

	// ── Add heading ─────────────────────────────────────────────────

	$addHeadingBtn.on( 'click', function() {
		const $row = buildHeadingRow( '', true, '' );
		$linksList.append( $row );
		refreshLinkMoves();
		$row.find( '.lib-link-title' ).trigger( 'focus' );
	} );

	// ── Remove link (event delegation) ─────────────────────────────

	$linksList.on( 'click', '.lib-remove-link', function() {
		$( this ).closest( '.lib-link-row' ).remove();
		refreshLinkMoves();
	} );

	// ── Drag-to-sort ────────────────────────────────────────────────

	$linksList.sortable( {
		handle: '.lib-drag-handle',
		placeholder: 'lib-link-row ui-sortable-placeholder',
		tolerance: 'pointer',
		axis: 'y',
	} );

	/**
	 * Display name of a links-list row: its title, or a generic name.
	 *
	 * @param {jQuery} $row The row.
	 * @return {string} Name for labels and announcements.
	 */
	function getLinkName( $row ) {
		const title = ( $row.find( '.lib-link-title' ).val() || '' ).trim();
		if ( title ) {
			return title;
		}
		if ( 'heading' !== $row.attr( 'data-type' ) ) {
			return i18n.untitledLink || 'Untitled link';
		}
		const description = ( $row.find( '.lib-heading-description-field' ).val() || '' ).replace( /\s+/g, ' ' ).trim();
		if ( description ) {
			return description.length > 30 ? Array.from( description ).slice( 0, 30 ).join( '' ) + '…' : description;
		}
		return i18n.untitledHeading || 'Untitled heading';
	}

	const refreshLinkMoves = initMovable(
		$linksList,
		'.lib-link-row',
		getLinkName,
		$linksStatus
	);
	$linksList.on( 'input', '.lib-link-title, .lib-heading-description-field', function() {
		const $row = $( this ).closest( '.lib-link-row' );
		refreshMoveButtons( $row, getLinkName( $row ) );
	} );
	refreshLinkMoves();

	// ── Serialize links to JSON before submit ───────────────────────

	$linksList.closest( 'form' ).on( 'submit', function() {
		const links = [];

		$linksList.find( '.lib-link-row' ).each( function() {
			const $r = $( this );
			if ( 'heading' === $r.attr( 'data-type' ) ) {
				links.push( {
					type: 'heading',
					title: $r.find( '.lib-link-title' ).val().trim(),
					description: $r.find( '.lib-heading-description-field' ).val().trim(),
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

	// ── Blog posts ──────────────────────────────────────────────────

	const $blogEnabled = $( '#lib-blog-enabled' );
	const $blogOptions = $( '#lib-blog-options' );

	/** Shows the blog options only while the master toggle is on. */
	function updateBlogVisibility() {
		$blogOptions.toggleClass( 'hidden', ! $blogEnabled.is( ':checked' ) );
	}

	$blogEnabled.on( 'change', updateBlogVisibility );
	updateBlogVisibility();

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
	 * Announces a message in the social list's live region.
	 *
	 * @param {string} message Text to announce.
	 */
	function announce( message ) {
		announceIn( $socialStatus, message );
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

		$row.append( $handle, $fields, buildMoveButtons(), $remove );
		return $row;
	}

	// Non-drag alternative for reordering (WCAG 2.5.7): shared with the links list.
	const refreshSocialMoves = initMovable(
		$socialList,
		'.lib-social-row',
		function( $row ) {
			return social.platforms[ $row.attr( 'data-platform' ) ].name;
		},
		$socialStatus
	);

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
		refreshSocialMoves();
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
