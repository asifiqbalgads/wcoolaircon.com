<?php
/**
 * Custom menu walkers — reproduce the static site's mega-menu and mobile
 * accordion markup from native WordPress menu items.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Desktop nav: top-level items with children become hover/click dropdowns
 * with the same markup as the static header (button + .dropdown + mega grid).
 */
class Wcool_Dropdown_Walker extends Walker_Nav_Menu {

	/** @var int */
	private $parent_id = 0;

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$uid    = 'drop-' . $this->parent_id;
		$output .= '<div class="dropdown dropdown--wide" id="' . esc_attr( $uid ) . '" role="group">'
			. '<div class="mega-grid"><div class="mega-col"><ul class="link-columns-2" style="list-style:none;margin:0;padding:0">';
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul></div>'
			. '<div class="mega-note">Not sure what you need? Start with our <a href="'
			. esc_url( home_url( '/aircon-troubleshooting-singapore/' ) )
			. '">troubleshooting guide</a> or see the full <a href="'
			. esc_url( home_url( '/aircon-servicing-price/' ) )
			. '">rate card</a>. Every price is GST-inclusive and quoted in writing before work.</div>'
			. '</div></div>';
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes   = empty( $item->classes ) ? array() : (array) $item->classes;
		$has_kids  = in_array( 'menu-item-has-children', $classes, true );
		$classes[] = 'menu-item-' . $item->ID;
		if ( 0 === $depth ) {
			$classes[] = 'has-drop';
		}
		$output .= '<li class="' . esc_attr( implode( ' ', array_filter( $classes ) ) ) . '">';

		if ( $has_kids && 0 === $depth ) {
			$this->parent_id = $item->ID;
			$output         .= '<button class="nav-drop-toggle" aria-expanded="false" aria-controls="drop-' . esc_attr( $item->ID ) . '">'
				. esc_html( $item->title )
				. wcool_icon( 'chevron' )
				. '</button>';
		} else {
			$output .= '<a href="' . esc_url( $item->url ) . '">' . esc_html( $item->title ) . '</a>';
		}
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= '</li>';
	}
}

/**
 * Mobile nav: parents become accordion toggles, children sit in panels.
 */
class Wcool_Mobile_Walker extends Walker_Nav_Menu {

	/** @var int */
	private $parent_id = 0;

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$uid    = 'm-panel-' . $this->parent_id;
		$output .= '<div class="m-panel" id="' . esc_attr( $uid ) . '"><ul style="list-style:none;margin:0;padding:0">';
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</ul></div>';
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes   = empty( $item->classes ) ? array() : (array) $item->classes;
		$has_kids  = in_array( 'menu-item-has-children', $classes, true );
		$classes[] = 'menu-item-' . $item->ID;
		$output   .= '<li class="' . esc_attr( implode( ' ', array_filter( $classes ) ) ) . '">';

		if ( $has_kids && 0 === $depth ) {
			$this->parent_id = $item->ID;
			$output         .= '<button class="m-toggle" aria-expanded="false" aria-controls="m-panel-' . esc_attr( $item->ID ) . '">'
				. esc_html( $item->title )
				. wcool_icon( 'chevron' )
				. '</button>';
		} else {
			$output .= '<a href="' . esc_url( $item->url ) . '">' . esc_html( $item->title ) . '</a>';
		}
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= '</li>';
	}
}
