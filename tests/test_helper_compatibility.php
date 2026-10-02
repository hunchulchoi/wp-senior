<?php
/** Run both cases in separate PHP processes: SS_HELPER_TEST_CASE=existing|absent. */
define( 'ABSPATH', '/var/www/html/' );
function get_template_directory() { return '/var/www/html/wp-content/themes/seniorstay'; }
function get_template_directory_uri() { return 'https://example.test/theme'; }
function add_action( $name, $callback ) { /* Registration only; WordPress executes later. */ }
function get_option( $key, $default = false ) {
    return array( 'ss_phone' => '02-1234', 'ss_kakao_url' => 'https://open.kakao.com/test' )[ $key ] ?? $default;
}
function get_the_ID() { return 42; }
function metadata_exists( $type, $id, $key ) {
    return '_ss_page_faq' === $key && in_array( $id, array( 43, 44 ), true );
}
function get_post_meta( $id, $key, $single ) {
    if ( '_ss_page_faq' === $key ) return 43 === $id ? array( array( 'q' => 'Canonical', 'a' => 'Answer' ) ) : array();
    if ( '_ss_faq' === $key && in_array( $id, array( 43, 44, 45 ), true ) ) return array( array( 'q' => 'Legacy', 'a' => 'Answer' ) );
    if ( '_ss_housing' === $key ) return array( array( 'title' => 'Kitchen' ) );
    if ( '_ss_city' === $key ) return 'City-' . $id;
    return '';
}
function expect_equal( $actual, $expected, $message ) {
    if ( $actual !== $expected ) { fwrite( STDERR, $message . "\n" ); exit( 1 ); }
}
$case = getenv( 'SS_HELPER_TEST_CASE' ) ?: 'absent';
if ( 'existing' === $case ) {
    function ss_opt( $key, $default = '' ) { return 'plugin-option'; }
    function ss_kakao_url() { return 'plugin-kakao'; }
    function ss_meta( $key, $post_id = 0 ) { return 'plugin-meta'; }
    function ss_list( $key, $post_id = 0 ) { return array( 'plugin-list' ); }
    function ss_activity_label( $activity ) { return 'plugin-activity'; }
    function ss_page_faq_items( $post_id ) { return array( 'plugin-faq' ); }
}
require ( getenv( 'SS_THEME_FUNCTIONS' ) ?: get_template_directory() . '/functions.php' );
if ( 'existing' === $case ) {
    expect_equal( ss_opt( 'phone' ), 'plugin-option', 'Preserve option provider' );
    expect_equal( ss_kakao_url(), 'plugin-kakao', 'Preserve consultation provider' );
    expect_equal( ss_meta( 'city' ), 'plugin-meta', 'Preserve metadata provider' );
    expect_equal( ss_list( 'housing' ), array( 'plugin-list' ), 'Preserve list provider' );
    expect_equal( ss_activity_label( 'walk' ), 'plugin-activity', 'Preserve activity provider' );
    expect_equal( ss_page_faq_items( 42 ), array( 'plugin-faq' ), 'Preserve page FAQ provider' );
} else {
    expect_equal( ss_opt( 'phone' ), '02-1234', 'Read fallback option' );
    expect_equal( ss_opt( 'missing', 'default' ), 'default', 'Missing option uses default' );
    expect_equal( ss_kakao_url(), 'https://open.kakao.com/test', 'Read consultation option' );
    expect_equal( ss_meta( 'city' ), 'City-42', 'Metadata uses current post' );
    expect_equal( ss_meta( 'city', 7 ), 'City-7', 'Explicit post overrides current post' );
    expect_equal( ss_list( 'housing' ), array( array( 'title' => 'Kitchen' ) ), 'Array list retained' );
    expect_equal( ss_list( 'city' ), array(), 'Scalar metadata does not become list' );
    expect_equal( ss_activity_label( 'walk' ), '산책형', 'Walking label' );
    expect_equal( ss_activity_label( 'trek' ), '탐방형', 'Trekking label' );
    expect_equal( ss_activity_label( 'unknown' ), 'unknown', 'Unknown label retained' );
    expect_equal( ss_page_faq_items( 42 ), array(), 'FAQ fallback returns empty list' );
    expect_equal( ss_page_faq_items( 43 ), array( array( 'q' => 'Canonical', 'a' => 'Answer' ) ), 'Canonical FAQ takes precedence' );
    expect_equal( ss_page_faq_items( 44 ), array(), 'Cleared canonical FAQ stays empty' );
    expect_equal( ss_page_faq_items( 45 ), array( array( 'q' => 'Legacy', 'a' => 'Answer' ) ), 'Legacy FAQ works before migration' );
}
echo 'PASS ' . $case . "\n";
