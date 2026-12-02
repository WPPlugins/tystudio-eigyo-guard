<?php
/**
 * Plugin Name:       TYStudio Eigyo Guard – Sales Message Filter for Contact Form 7
 * Description:       Marks unsolicited sales messages sent through Contact Form 7 and stops the auto-reply from being abused. Everything is checked on your own site; nothing is sent to other services.
 * Version:           0.2.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Requires Plugins:  contact-form-7
 * Author:            TYStudio
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tystudio-eigyo-guard
 * Domain Path:       /languages
 *
 * @package EigyoGuard
 */

defined( 'ABSPATH' ) || exit;

define( 'EGUARD_VERSION', '0.2.0' );
define( 'EGUARD_FILE', __FILE__ );
define( 'EGUARD_DIR', plugin_dir_path( __FILE__ ) );
define( 'EGUARD_URL', plugin_dir_url( __FILE__ ) );

require_once EGUARD_DIR . 'includes/class-dictionary.php';
require_once EGUARD_DIR . 'includes/class-model.php';
require_once EGUARD_DIR . 'includes/class-detector.php';
require_once EGUARD_DIR . 'includes/class-rate-limiter.php';
require_once EGUARD_DIR . 'includes/class-stats.php';
require_once EGUARD_DIR . 'includes/class-kinds.php';
require_once EGUARD_DIR . 'includes/class-log.php';
require_once EGUARD_DIR . 'includes/class-settings.php';
require_once EGUARD_DIR . 'includes/class-admin.php';
require_once EGUARD_DIR . 'includes/class-cf7.php';
require_once EGUARD_DIR . 'includes/class-plugin.php';

TYStudio\EigyoGuard\Plugin::init();
