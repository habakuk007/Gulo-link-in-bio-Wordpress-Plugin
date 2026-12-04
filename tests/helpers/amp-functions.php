<?php
/**
 * AMP plugin stand-in for integration tests.
 *
 * @package GuloLinkInBio
 */

if ( ! function_exists( 'amp_is_request' ) ) {
	/**
	 * Stand-in for the AMP plugin's helper; it cannot be undefined again, so it stays
	 * defined and is switched through Test_GULOLI_AMP_Integration::$guloli_amp_request.
	 *
	 * @return bool
	 */
	function amp_is_request() { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Mimics the AMP plugin's public API.
		return Test_GULOLI_AMP_Integration::$guloli_amp_request; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,Squiz.Classes.SelfMemberReference.NotUsed
	}
}
