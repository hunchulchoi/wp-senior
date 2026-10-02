<?php
/** Standalone WP fixtures: render the actual templates, without loading WordPress. */
// CLI does not define STDERR when PHP source is supplied on standard input.
if ( ! defined( 'STDERR' ) ) { define( 'STDERR', fopen( 'php://stderr', 'w' ) ); }
$theme = is_dir( '/var/www/html/wp-content/themes/seniorstay' )
	? '/var/www/html/wp-content/themes/seniorstay'
	: dirname( __DIR__ ) . '/wp-content/themes/seniorstay';
define( 'SENIORSTAY_URI', 'https://example.test/theme' );
define( 'SENIORSTAY_VERSION', 'test' );
$failures = 0;
$filters = array();
$query = '';
$posts = array();
$index = 0;
$enqueued = array();
$parts = array();
$pagination_calls = 0;
$custom_logo = false;
function check( $condition, $message ) {
	global $failures;
	if ( ! $condition ) { ++$failures; fwrite( STDERR, "FAIL: $message\n" ); }
}
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false ); }
function esc_attr( $s ) { return esc_html( $s ); }
function esc_url( $s ) { return preg_match( '/^https?:\/\//', $s ) ? esc_attr( $s ) : ''; }
function esc_html_e( $s, $domain = '' ) { echo esc_html( $s ); }
function home_url( $path ) { return 'https://example.test/subsite' . $path; }
function get_search_query( $escaped = true ) { return $escaped ? esc_attr( $GLOBALS['query'] ) : $GLOBALS['query']; }
function language_attributes() { echo 'lang="ko-KR"'; }
function bloginfo( $key ) { echo 'UTF-8'; }
function get_bloginfo( $key ) { return '시니어 <스테이>'; }
function wp_head() { $GLOBALS['head_styles'] = $GLOBALS['enqueued']; }
function wp_body_open() {}
function body_class() { echo 'class="search"'; }
function has_custom_logo() { return $GLOBALS['custom_logo']; }
function the_custom_logo() { echo '<a class="custom-logo-link" href="https://example.test/subsite/"><img class="custom-logo" src="https://example.test/logo.svg" alt="로고"></a>'; }
function ss_kakao_url() { return 'https://example.test/chat'; }
function ss_icon( $key ) { return '<svg aria-hidden="true"></svg>'; }
function ss_opt( $key ) { return ''; }
function wp_nav_menu( $args ) { echo '<ul class="' . esc_attr( $args['menu_class'] ) . '"><li><a href="https://example.test/about/">브랜드 소개</a></li></ul>'; }
function wp_enqueue_style( $handle, $url, $deps, $version ) {
	// Like WP_Dependencies::add, preserve the first registration for a handle.
	if ( ! isset( $GLOBALS['enqueued'][$handle] ) ) { $GLOBALS['enqueued'][$handle] = array( $url, $deps ); }
}
function get_header() { global $theme; require $theme . '/header.php'; }
function get_footer() { echo '</body></html>'; }
function get_search_form() { global $theme; require $theme . '/searchform.php'; }
function have_posts() { return $GLOBALS['index'] < count( $GLOBALS['posts'] ); }
function the_post() { $GLOBALS['post'] = $GLOBALS['posts'][$GLOBALS['index']++]; }
function get_the_ID() { return $GLOBALS['post']['id']; }
function get_post_type() { return $GLOBALS['post']['type']; }
function get_the_title() { return apply_filters( 'the_title', $GLOBALS['post']['title'] ); }
function the_title() { echo get_the_title(); }
function get_the_excerpt() { return $GLOBALS['post']['excerpt']; }
function get_permalink() { return $GLOBALS['post']['url']; }
function the_permalink() { echo esc_url( get_permalink() ); }
function number_format_i18n( $n ) { return number_format( $n ); }
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) { $GLOBALS['filters'][$hook][$priority][] = $callback; }
function remove_filter( $hook, $callback, $priority = 10 ) {
	foreach ( $GLOBALS['filters'][$hook][$priority] ?? array() as $i => $existing ) {
		if ( $existing === $callback ) { unset( $GLOBALS['filters'][$hook][$priority][$i] ); }
	}
}
function apply_filters( $hook, $value ) {
	$callbacks = $GLOBALS['filters'][$hook] ?? array(); ksort( $callbacks );
	foreach ( $callbacks as $group ) { foreach ( $group as $callback ) { $value = $callback( $value ); } }
	return $value;
}
function get_the_posts_pagination( $args = array() ) {
	++$GLOBALS['pagination_calls'];
	return '<nav class="navigation pagination" aria-label="검색 결과 페이지"><a href="https://example.test/subsite/?s=test&amp;paged=2">다음 페이지</a></nav>';
}
function wp_kses_post( $html ) { return $html; } // Pagination fixture is trusted core markup.
function ss_product_countries( $id ) { return array( (object) array( 'name' => '포르투갈 <script>', 'slug' => 'pt" onclick="bad' ) ); }
function ss_meta( $key ) { return '예시 <script>'; }
function ss_activity_label( $activity ) { return '산책 <script>'; }
function ss_product_image( $id ) { return array( 'url' => 'https://example.test/photo.jpg?x="bad', 'alt' => '사진 " <script>', 'is_demo' => false ); }
function get_template_part( $slug, $name = null, $args = array() ) {
	global $theme;
	$GLOBALS['parts'][] = array( $slug, get_the_ID() );
	require $theme . '/' . $slug . '.php';
}
class WP_Query { public function __construct() { throw new RuntimeException( 'Search must use the main query' ); } }
function render( $file ) {
	global $theme;
	if ( ! is_file( $theme . '/' . $file ) ) { check( false, "$file exists" ); return ''; }
	ob_start(); require $theme . '/' . $file; return ob_get_clean();
}
function xpath( $html ) {
	$doc = new DOMDocument();
	libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="UTF-8">' . $html );
	return new DOMXPath( $doc );
}
function scenario( $term, $items, $total = 0 ) {
	$GLOBALS['query'] = $term; $GLOBALS['posts'] = $items; $GLOBALS['index'] = 0;
	$GLOBALS['wp_query'] = (object) array( 'found_posts' => $total );
	$GLOBALS['parts'] = array(); $GLOBALS['pagination_calls'] = 0; $GLOBALS['enqueued'] = array();
	return render( 'search.php' );
}

foreach ( array( false, true ) as $logo ) {
	$custom_logo = $logo; $header = render( 'header.php' ); $dom = xpath( $header );
	check( $dom->query( '//header//button[@aria-label="검색" and @data-search-open and @aria-controls="search-layer" and @aria-expanded="false"]/*[local-name()="svg"]' )->length === 1, 'Header opens the search layer instead of navigating' );
	check( $dom->query( '//div[@id="drawer"]//button[@data-search-open and @aria-controls="search-layer"]' )->length === 1, 'Drawer opens the same search layer' );
	check( $dom->query( '//dialog[@id="search-layer" and @aria-labelledby="search-layer-title"]' )->length === 1, 'Named native dialog is present and initially closed' );
	check( $dom->query( '//dialog[@open]' )->length === 0, 'Search layer does not cover the initial page' );
	check( $dom->query( '//dialog//label[@for="search-layer-input"]' )->length === 1 && $dom->query( '//dialog//input[@id="search-layer-input" and @name="s"]' )->length === 1, 'Layer has its own labeled input' );
	check( $dom->query( '//dialog//button[@data-search-close and @aria-label="검색 닫기"]' )->length === 1, 'Layer has a named close button' );
	check( $dom->query( '//dialog//p[@role="status" and @aria-live="polite"]' )->length === 1 && $dom->query( '//dialog//div[@aria-busy="false"]' )->length === 1, 'Layer provides loading/error announcements and result region' );
	check( $dom->query( '//button[@class="gnb__burger" and @aria-controls="drawer" and @aria-expanded="false"]' )->length === 1, 'Existing drawer trigger retained' );
	check( isset( $GLOBALS['head_styles']['seniorstay-search'] ), 'Header search CSS is enqueued before wp_head on all pages' );
}
$custom_logo = false;
$query = '"><script>alert(1)</script>& 소개';
$form = render( 'searchform.php' ); $dom = xpath( $form );
check( $dom->query( '//form[@method="get" and @action="https://example.test/subsite/"]' )->length === 1, 'Search form uses standard GET action' );
check( $dom->query( '//input[@type="search" and @name="s" and @placeholder]' )->length === 1, 'Search input and placeholder present' );
$input = $dom->query( '//input[@name="s"]' )->item( 0 );
check( $input && $input->getAttribute( 'value' ) === $query, 'Search value roundtrips hostile characters safely' );
check( $input && $dom->query( '//label[@for="' . $input->getAttribute( 'id' ) . '"]' )->length === 1, 'Search input has an associated Korean label' );
check( $dom->query( '//button[@type="submit"]' )->length === 1, 'Search form has submit button' );
check( ! str_contains( $form, 'autofocus' ) && ! str_contains( $form, '<script>' ), 'No autofocus or unescaped input' );

$empty = scenario( '', array() ); $dom = xpath( $empty );
check( $dom->query( '//main[@id="main"]//h1' )->length === 1 && $dom->evaluate( 'string(//main//h1)' ) === '검색', 'Search page main and single Korean H1' );
check( str_contains( $empty, '검색어를 입력' ), 'Empty query gets guidance' );
check( $dom->query( '//main//div[@data-search-response]' )->length === 1, 'Search response exposes one reusable results fragment' );
check( ! str_contains( $empty, '검색 결과가 없습니다' ), 'Empty query is distinct from zero results' );
check( isset( $enqueued['seniorstay-search'] ) && str_ends_with( $enqueued['seniorstay-search'][0], '/assets/css/search.css' ), 'Search stylesheet enqueued' );
check( $pagination_calls === 0, 'Empty query does not paginate' );
$blank = scenario( '   ', array() );
check( str_contains( $blank, '검색어를 입력' ), 'Whitespace query is empty' );
$zero = scenario( '"><script>alert(1)</script>&', array() );
check( str_contains( $zero, '검색 결과가 없습니다' ), 'Zero result guidance' );
check( ! str_contains( $zero, '<script>' ) && str_contains( $zero, '&lt;script&gt;' ), 'Displayed search query is escaped' );
check( $pagination_calls === 0, 'Zero results do not paginate' );

$items = array(
	array( 'id' => 1, 'type' => 'product', 'title' => '상품 <script>alert(1)</script>', 'excerpt' => '', 'url' => 'https://example.test/program/?x="bad' ),
	array( 'id' => 2, 'type' => 'page', 'title' => '소개 <script>alert(2)</script>', 'excerpt' => '소개 발췌 <img src=x onerror=bad>', 'url' => 'https://example.test/about/?x="bad' ),
	array( 'id' => 3, 'type' => 'page', 'title' => 'FAQ & 도움말', 'excerpt' => 'FAQ 발췌 <script>', 'url' => 'https://example.test/faq/' ),
);
$result = scenario( '소개', $items, 1234 ); $dom = xpath( $result );
check( $parts === array( array( 'template-parts/product-card', 1 ) ), 'Actual shared product card renders exactly once for product' );
check( $dom->query( '//div[@data-search-response]//div[contains(@class,"search-page__results")]/*' )->length === 3, 'Layer fragment includes all product and page results' );
check( $dom->query( '//div[@data-search-response]//nav[contains(@class,"pagination")]' )->length === 1, 'Layer fragment includes pagination' );
check( $dom->query( '//div[@data-search-response]//form' )->length === 0, 'Fragment excludes page search form to avoid duplicate IDs' );
check( $index === 3, 'Main query consumed once, including page results' );
check( str_contains( $result, '1,234' ), 'Total count uses found_posts, not current page length' );
check( str_contains( $result, '소개 발췌' ) && str_contains( $result, 'FAQ 발췌' ), 'Pages show excerpts' );
check( $dom->query( '//main//a[contains(@href,"/about/")]' )->length === 1 && $dom->query( '//main//a[contains(@href,"/faq/")]' )->length === 1, 'Both informational results have detail links' );
check( ! str_contains( $result, '<script>' ) && ! str_contains( $result, '<img src=x' ) && ! str_contains( $result, 'onclick="bad' ), 'All result titles, excerpts and attributes are escaped, including shared product card' );
check( $pagination_calls === 1 && $dom->query( '//main//nav[contains(@class,"pagination")]' )->length === 1, 'Core main query pagination rendered' );
check( isset( $GLOBALS['head_styles']['seniorstay-home'] ) && in_array( 'seniorstay-home', $GLOBALS['head_styles']['seniorstay-search'][1] ?? array(), true ), 'Product card styles registered before head and before result styles' );
check( get_the_title() === 'FAQ & 도움말', 'Product title escaping filter does not leak into later results' );
check( ! preg_match( '/Relevanssi|Nori/i', $result ), 'No search implementation details shown to users' );
check( is_file( $theme . '/assets/css/search.css' ), 'Search CSS exists' );
if ( $failures ) { fwrite( STDERR, "$failures failure(s)\n" ); exit( 1 ); }
echo "PASS search templates: header, form, empty/zero/mixed results, escaping and pagination\n";
