<?php
/**
 * Global header — mirrors the static site header 1:1.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <div class="header-inner">
    <a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'W COOL AIRCON — home', 'wcool-aircon' ); ?>">
      <img src="<?php echo esc_url( WCOOL_URI . '/assets/images/logo.png' ); ?>" width="960" height="336" alt="<?php esc_attr_e( 'W COOL AIRCON — aircon servicing, repair and installation in Singapore', 'wcool-aircon' ); ?>">
    </a>
    <ul class="main-nav">
    <?php
    wp_nav_menu(
      array(
        'theme_location' => 'primary',
        'container'      => false,
        'items_wrap'     => '%3$s',
        'depth'          => 2,
        'walker'         => class_exists( 'Wcool_Dropdown_Walker' ) ? new Wcool_Dropdown_Walker() : null,
        'fallback_cb'    => 'wcool_nav_fallback',
      )
    );
    ?>
    </ul>
    <div class="header-actions">
      <a class="header-phone" href="tel:<?php echo esc_attr( WCOOL_PHONE_TEL ); ?>"><?php echo wcool_icon( 'phone' ); ?> <?php echo esc_html( WCOOL_PHONE ); ?></a>
      <a class="btn btn--outline" href="<?php echo esc_url( WCOOL_WA ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Chat on WhatsApp', 'wcool-aircon' ); ?>"><?php echo wcool_icon( 'whatsapp' ); ?><span class="sr-only">WhatsApp</span></a>
      <a class="btn btn--primary header-book" href="<?php echo esc_url( home_url( '/booking/' ) ); ?>"><?php esc_html_e( 'Book Now', 'wcool-aircon' ); ?></a>
      <a class="btn btn--primary header-call" href="tel:<?php echo esc_attr( WCOOL_PHONE_TEL ); ?>"><?php echo wcool_icon( 'phone' ); ?> <?php esc_html_e( 'Call Now', 'wcool-aircon' ); ?></a>
      <button class="nav-toggle" aria-expanded="false" aria-controls="mobile-nav" aria-label="<?php esc_attr_e( 'Toggle navigation', 'wcool-aircon' ); ?>">
        <?php echo wcool_icon( 'menu' ); ?>
      </button>
    </div>
  </div>
  <nav class="mobile-nav" id="mobile-nav" aria-label="<?php esc_attr_e( 'Mobile', 'wcool-aircon' ); ?>">
    <ul>
    <?php
    wp_nav_menu(
      array(
        'theme_location' => 'primary',
        'container'      => false,
        'items_wrap'     => '%3$s',
        'depth'          => 2,
        'walker'         => class_exists( 'Wcool_Mobile_Walker' ) ? new Wcool_Mobile_Walker() : null,
        'fallback_cb'    => 'wcool_nav_fallback',
      )
    );
    ?>
      <li><a href="<?php echo esc_url( home_url( '/about-us/' ) ); ?>"><?php esc_html_e( 'About Us', 'wcool-aircon' ); ?></a></li>
      <li><a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'Contact Us', 'wcool-aircon' ); ?></a></li>
      <li class="m-cta">
        <a class="btn btn--primary btn--block" href="<?php echo esc_url( home_url( '/booking/' ) ); ?>"><?php echo wcool_icon( 'calendar' ); ?> <?php esc_html_e( 'Book Now', 'wcool-aircon' ); ?></a>
        <a class="btn btn--outline btn--block" href="<?php echo esc_url( WCOOL_WA ); ?>" target="_blank" rel="noopener"><?php echo wcool_icon( 'whatsapp' ); ?> <?php echo esc_html( WCOOL_PHONE ); ?></a>
        <a class="btn btn--outline btn--block" href="tel:<?php echo esc_attr( WCOOL_PHONE_TEL ); ?>"><?php echo wcool_icon( 'phone' ); ?> <?php echo esc_html( WCOOL_PHONE ); ?></a>
      </li>
    </ul>
  </nav>
</header>
