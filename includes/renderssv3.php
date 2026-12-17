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
 * 3.3.1 only use render_ph_block when necessary.
 * 2.6.0 escape output, use namespace
  * 2.4.3 created to replace render_callback option in server side register_block_type    
 */
namespace WaasdorpSoekhan\WP\Plugin\SimpleGoogleIcalendarWidget;
// no direct access
defined('ABSPATH') or die ('Restricted access');

//echo '<h2> wptype = ' .$attributes['wptype']. '</h2>';
if ('rest_ph' == $attributes['wptype']){
    echo wp_kses(SimpleicalHelper::render_ph_block($attributes),'post');
}else {
    echo wp_kses(SimpleicalHelper::render_block($attributes),'post');
}
