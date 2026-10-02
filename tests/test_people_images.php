<?php
const SENIORSTAY_URI = 'https://example.test/theme';
const SENIORSTAY_VERSION = '0.1.5';
function get_header() {}
function wp_enqueue_style() {}
function get_queried_object_id() { return 4; }
function get_the_post_thumbnail_url( $id, $size ) { return $GLOBALS['photo']; }
function get_post_thumbnail_id( $id ) { return 24; }
function get_post_meta( $id, $key, $single ) { return $GLOBALS['demo']; }
function get_theme_mod( $key, $default ) { return $GLOBALS['founder']; }
function ss_product_country_options( $posts ) { return array(); }
class WP_Query { public $posts = array(); public function __construct( $args ) {} }
$source = file_get_contents('/var/www/html/wp-content/themes/seniorstay/front-page.php');
$bootstrap = substr(explode('?>', $source, 2)[0], 5);
foreach (array('missing','demo','admin') as $case) {
    $GLOBALS['photo'] = 'missing' === $case ? false : 'https://example.test/admin.jpg';
    $GLOBALS['demo'] = 'demo' === $case;
    $GLOBALS['founder'] = 'admin' === $case ? 'https://example.test/founder.jpg' : '';
    eval($bootstrap);
    $expected = 'admin' === $case ? $GLOBALS['photo'] : SENIORSTAY_URI . '/assets/images/demo/hero-v2.jpg';
    if ($hero_img !== $expected) { fwrite(STDERR, 'Hero source failed: ' . $case . "\n"); exit(1); }
    $expected_founder = $GLOBALS['founder'] ?: SENIORSTAY_URI . '/assets/images/demo/founder-v2.jpg';
    if ($founder_img !== $expected_founder) { fwrite(STDERR, 'Founder source failed: ' . $case . "\n"); exit(1); }
}
echo "PASS people image consumer branches\n";
