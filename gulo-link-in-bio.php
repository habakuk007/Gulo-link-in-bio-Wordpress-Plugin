<?php
/**
 * Plugin Name:       Gulo Link-in-Bio
 * Plugin URI:        https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin
 * Description:       Create a dedicated social landing page inside WordPress without changing your theme. Fully free and GPL licensed, with no Pro version or upsells.
 * Version:           0.5.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Stefan Wagner
 * Author URI:        https://trumpkin.de/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gulo-link-in-bio
 * Domain Path:       /languages
 *
 * @package GuloLinkInBio
 */

defined( 'ABSPATH' ) || exit;

define( 'GULOLI_VERSION', '0.5.0' );
define( 'GULOLI_PLUGIN_FILE', __FILE__ );
define( 'GULOLI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GULOLI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GULOLI_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once GULOLI_PLUGIN_DIR . 'includes/class-guloli-settings.php';
require_once GULOLI_PLUGIN_DIR . 'includes/class-guloli-social.php';
require_once GULOLI_PLUGIN_DIR . 'includes/class-guloli-blog.php';
require_once GULOLI_PLUGIN_DIR . 'includes/class-guloli-presets.php';
require_once GULOLI_PLUGIN_DIR . 'includes/class-guloli-social-meta.php';
require_once GULOLI_PLUGIN_DIR . 'includes/class-guloli-seo-compat.php';
require_once GULOLI_PLUGIN_DIR . 'includes/class-guloli-frontend.php';
require_once GULOLI_PLUGIN_DIR . 'includes/class-guloli-admin.php';
require_once GULOLI_PLUGIN_DIR . 'includes/class-guloli-plugin.php';

register_activation_hook( __FILE__, array( 'GULOLI_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'GULOLI_Plugin', 'deactivate' ) );

GULOLI_Plugin::get_instance();
