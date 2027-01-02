<?php
/*
 * renderssv3.php
 *
 * @package Simple Google iCalendar Block
 * @subpackage Block
 * @author Bram Waasdorp <bram@waasdorpsoekhan.nl>
 * @copyright Copyright (c) 2024 - 2026, Bram Waasdorp
 * call server side render for block.json v3
 * available variables:
 * $attributes (array): The block attributes.
 * $content (string): The block default content.
 * $block (WP_Block): The block instance.
 * 
 * version 3.3.1
 * 3.3.2 Encode square brackets (of possible shortcodes) in the finished block output.
 * 3.3.1 only use render_ph_block when necessary.
 * 2.6.0 escape output, use namespace
  * 2.4.3 created to replace render_callback option in server side register_block_type    
 */
namespace WaasdorpSoekhan\WP\Plugin\SimpleGoogleIcalendarWidget;
// no direct access
defined('ABSPATH') or die ('Restricted access');

if ('rest_ph' == $attributes['wptype']){
    $secho = wp_kses(SimpleicalHelper::render_ph_block($attributes),'post');
}else {
    $secho = wp_kses(SimpleicalHelper::render_block($attributes),'post');
}
echo strtr( $secho, array( '[' => '&#091;', ']' => '&#093;' ) );

