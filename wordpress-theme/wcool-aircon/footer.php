<?php
/**
 * Global footer — mirrors the static site footer 1:1 (NAP block, six link
 * columns, GST note, legal row).
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-top">
      <div class="footer-col footer-brand">
        <a class="brand brand--footer brand-chip" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'W COOL AIRCON — home', 'wcool-aircon' ); ?>">
          <img src="<?php echo esc_url( WCOOL_URI . '/assets/images/logo.png' ); ?>" width="960" height="336" alt="<?php esc_attr_e( 'W COOL AIRCON logo', 'wcool-aircon' ); ?>">
        </a>
        <p><?php esc_html_e( 'Professional aircon installation, servicing, repair & maintenance in Singapore — transparent GST-inclusive pricing, honest diagnosis and island-wide coverage.', 'wcool-aircon' ); ?></p>
        <div class="btn-row">
          <a class="btn btn--primary" href="<?php echo esc_url( home_url( '/booking/' ) ); ?>"><?php esc_html_e( 'Book Now', 'wcool-aircon' ); ?></a>
          <a class="btn btn--ghost-light" href="<?php echo esc_url( WCOOL_WA ); ?>" target="_blank" rel="noopener"><?php echo wcool_icon( 'whatsapp' ); ?> WhatsApp</a>
        </div>
      </div>
      <?php foreach ( wcool_footer_groups() as $title => $ids ) : ?>
      <div class="footer-col">
        <h4><?php echo esc_html( $title ); ?></h4>
        <?php if ( 'Legal' === $title && has_nav_menu( 'footer' ) ) : ?>
          <?php
          wp_nav_menu(
            array(
              'theme_location' => 'footer',
              'container'      => false,
              'items_wrap'     => '<ul>%3$s</ul>',
              'depth'          => 1,
            )
          );
          ?>
        <?php else : ?>
          <ul>
            <?php foreach ( $ids as $pid ) : ?>
              <?php $link = wcool_by_id( $pid ); ?>
              <?php if ( $link ) : ?>
              <li><a href="<?php echo esc_url( wcool_url( $link['path'] ) ); ?>"><?php echo esc_html( $link['label'] ); ?></a></li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="footer-bottom">
      <div class="footer-nap">
        <span><strong><?php esc_html_e( 'W COOL AIRCON ENGINEERING PTE. LTD.', 'wcool-aircon' ); ?></strong> · UEN 202655024M</span>
        <span>50 Chin Swee Road, #05-05, Thong Chai Building, Singapore 169874</span>
        <span><a href="tel:<?php echo esc_attr( WCOOL_PHONE_TEL ); ?>"><?php echo esc_html( WCOOL_PHONE ); ?></a> · <a href="mailto:<?php echo esc_attr( WCOOL_EMAIL ); ?>"><?php echo esc_html( WCOOL_EMAIL ); ?></a></span>
        <span><?php esc_html_e( 'ACRA-registered company (registration only — no technical certifications claimed)', 'wcool-aircon' ); ?></span>
      </div>
      <div class="footer-legal">
        <p>© <span data-year><?php echo esc_html( gmdate( 'Y' ) ); ?></span> <?php esc_html_e( 'W COOL AIRCON ENGINEERING PTE. LTD. All rights reserved.', 'wcool-aircon' ); ?> <span class="gst-note"><?php esc_html_e( 'All prices quoted are inclusive of 9% GST.', 'wcool-aircon' ); ?></span></p>
        <p class="links">
          <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'Privacy Policy', 'wcool-aircon' ); ?></a>
          <a href="<?php echo esc_url( home_url( '/terms-conditions/' ) ); ?>"><?php esc_html_e( 'Terms & Conditions', 'wcool-aircon' ); ?></a>
          <a href="<?php echo esc_url( home_url( '/sitemap/' ) ); ?>"><?php esc_html_e( 'HTML Sitemap', 'wcool-aircon' ); ?></a>
          <a href="<?php echo esc_url( home_url( '/404/' ) ); ?>">404</a>
        </p>
      </div>
    </div>
  </div>
</footer>
<a class="float-wa" href="<?php echo esc_url( WCOOL_WA ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: phone number */ __( 'WhatsApp us on %s', 'wcool-aircon' ), WCOOL_PHONE ) ); ?>"><?php echo wcool_icon( 'whatsapp' ); ?></a>
</body>
</html>
