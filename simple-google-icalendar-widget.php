<?php
/*
 Plugin Name: Simple Google Calendar Outlook Events Widget
 Description: Widget that displays events from a public google calendar or iCal file
 Plugin URI: https://github.com/bramwaas/wordpress-plugin-wsa-simple-google-calendar-widget
 Author: Bram Waasdorp
 Version: 3.3.1
 License: GPLv2
 Requires at least: 5.9
 Requires PHP:  7.4
 Text Domain:  simple-google-icalendar-widget
 20261219
 *   bw 20240125 v2.3.0 v2 dir for older versions eg block.json version 2 for WP6.3 - Extra save instance/attributes in option 'simple_ical_block_attrs', like in standaard
 *      wp-widget in array with sibid as index so that the attributes are available for REST call.
 *   bw 20240509 v2.4.1 added defaults to all used keys of $args to solve issue 'PHP warnings' of johansam on support forum. Undefined array key “classname” in .../simple-google-icalendar-widget.php on line 170
 *   bw 20240727 v2.4.4 simplified defaulting args and improved code around that for the widget output
 *   bw 20241028 v2.5.0 Add support for categories    Tested with 6.7-RC and 5.9.5.
 *   bw 20250112 v2.6.0 plugin check, Using simple classloader and PSR-4 name conventions. Moved  SimpleicalWidget class to separate file.
 *   bw 20250219 v2.6.1 use bootstrap collapse script if desired
 *   bw 20250922 v2.7.1 Additional selection on Namespace in Classloader
 *   bw 20260701 v3.1.0 whitelist REST params to solve security vulnerability issue, small changes in response to PCP (plugincheck).
 *   bw 20260713 v3.1.1 replaced wp_remote_get by wp_safe_remote_get to further harden security after fixing a security issue
 *   bw 20260720 v3.1.2 Repaired error missing title introduced in version 3.1.0.
 *   bw 20260727 v3.1.3 Added optional legacy widget with no namespace.
 *   bw 20260820 v3.2.0 Working with overridable templates, similar to Joomla module. Requires WP5.9 (was 5.3)
 *   bw 20260910 v3.2.1 issue GLOB_BRACE not present on musl #59 by surkum on github, GLOB_BRACE not present in system not based on glibc, Surkum's suggestion adopted. 
 *   bw 20261219 v3.3.1 only use render_ph_block when necessary 
 */
namespace WaasdorpSoekhan\WP\Plugin\SimpleGoogleIcalendarWidget;
// no direct access
if ( ! defined( 'ABSPATH' ) ) exit;

//define('SIB_FILE', __FILE__); //an absolute path to this directory
define('SIB_DIR', trailingslashit( dirname( __FILE__))); //an absolute path to this plugin directory
define('SIB_TEMPLATES_DIR', SIB_DIR .'tmpl/'); //an absolute path to the plugin templates directory
//define('SIB_DIR_URI', trailingslashit(plugins_url('',__FILE__))); //an absolute path to this directory
define('SIB_SLUG', basename( __FILE__, '.php' )); // name of plugin (file without extension)


if (!class_exists('WaasdorpSoekhan\WP\Plugin\SimpleGoogleIcalendarWidget\Classloader')) {
    require_once( 'includes/Classloader.php' );
}
Classloader::register();

if ( is_wp_version_compatible( '6.3' ) )   { // block  v3
    // Static class method call with name of the class
    \add_action( 'init', array (__NAMESPACE__ .'\SimpleicalHelper', 'init_block') );
    
} // end wp-version > 6.3 block v3
else if ( is_wp_version_compatible( '5.9' ) )   { // block  v2
    \add_action( 'init', array (__NAMESPACE__ .'\SimpleicalHelper', 'init_block_v2') );
    \add_action('enqueue_block_editor_assets', __NAMESPACE__ . '\enqueue_editor_helper_script');
    
} // end wp-version > 5.9 block v2

\add_action('rest_api_init', array(
    __NAMESPACE__ .'\RestController',
    'init_and_register_routes'
));

add_action('wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_view_script');
create_admin_menu_pages();

/**
 * create admin menu pages in function in response to PCP warning about global variable prefix make those varables local.
 */
function create_admin_menu_pages()
{
    $sib_icaladmin = new SimpleicalWidgetAdmin();
    $sib_options = SimpleicalWidgetAdmin::get_plugin_options();
    if ($sib_options['simpleical_add_collapse_code']) {
        add_action('wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_bs_scripts');
    }
    if ($sib_options['simpleical_add_collapse_code_admin']) {
        add_action('enqueue_block_assets', __NAMESPACE__ . '\enqueue_bs_block_assets');
    }
    /**
     * Register our simple_ical_settings_init to the admin_init action hook.
     * Register our simple_ical_options_page and simple_ical_info_page to the admin_menu action hook.
     */
    add_action('admin_init', [
        $sib_icaladmin,
        'simple_ical_settings_init'
    ]);
    add_action('admin_menu', [
        $sib_icaladmin,
        'simple_ical_options_page'
    ]);
    add_action('admin_menu', array(
        $sib_icaladmin,
        'simple_ical_info_page'
    ));
}
    /**
     * enqueue scripts for use in client REST view
     * for v 6.3 up args array strategy = defer, else in_footer = that array is casted to boolean true.
     */
    function enqueue_view_script()
    {
        wp_enqueue_script('simplegoogleicalenderwidget-simple-ical-block-view-script', plugins_url('/js/simple-ical-block-view.js', __FILE__), [], '3.2.0-' . filemtime(plugin_dir_path(__FILE__) . 'js/simple-ical-block-view.js'),
            ['strategy' => 'defer' ]);
        wp_add_inline_script('simplegoogleicalenderwidget-simple-ical-block-view-script', '(window.simpleIcalBlock=window.simpleIcalBlock || {}).restRoot = "' . get_rest_url() . '"', 'before');
    }
    /**
     * enqueue bootstrap scripts and css for collapse (in footer to load it only when 'add_collapse_code' is true)
     * for v 6.3 up args array strategy = defer, else in_footer = that array is casted to boolean true.
     */
    function enqueue_bs_scripts()
    {
        wp_enqueue_script('simplegoogleicalenderwidget-collapse-bundle-script', plugins_url('/vendor/bs/js/collapse.bundle.js', __FILE__),
            [],
            '5.3.3-' . filemtime(plugin_dir_path(__FILE__) . 'vendor/bs/js/collapse.bundle.js'),
            ['strategy' => 'defer' ]);
        wp_enqueue_style('simplegoogleicalenderwidget-collapse-style', plugins_url('/vendor/bs/css/collapse.css', __FILE__),
            [],
            '5.3.3-' . filemtime(plugin_dir_path(__FILE__) . 'vendor/bs/css/collapse.css'),
            'all');
    }
    /**
     * enqueue scripts for use in admin v2
     * for v 6.3 up args array strategy = defer, else in_footer = that array is casted to boolean true.
     */
    function enqueue_editor_helper_script($hook_suffix = null)
    {
        wp_enqueue_script('simplegoogleicalenderwidget-helper', plugins_url('/js/simple-ical-block-helper.js', __FILE__), [], '3.2.0-' . filemtime(plugin_dir_path(__FILE__) . 'js/simple-ical-block-helper.js'),
            );
    }
    /**
     * Enqueue block content assets but only in the Editor.
     */
    function enqueue_bs_block_assets() {
        if ( is_admin() ) {
            enqueue_bs_scripts();
        }
    }
    add_action ('widgets_init', array (__NAMESPACE__ .'\SimpleicalHelper','simple_ical_widget')  );
   