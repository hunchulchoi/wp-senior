<?php
/**
 * SeniorStay theme bootstrap.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SENIORSTAY_VERSION', '0.1.8' );
define( 'SENIORSTAY_DIR', get_template_directory() );
define( 'SENIORSTAY_URI', get_template_directory_uri() );

require_once SENIORSTAY_DIR . '/includes/product-presentation.php';
require_once SENIORSTAY_DIR . '/includes/demo-faq.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo' );

	register_nav_menus( array(
		'primary' => __( '주 메뉴 (GNB)', 'seniorstay' ),
		'footer'  => __( '푸터 메뉴', 'seniorstay' ),
	) );
} );

/* ── 상품 CPT + 국가 taxonomy ────────── */
add_action( 'init', function () {
	register_post_type( 'product', array(
		'label'         => '프로그램',
		'public'        => true,
		'has_archive'   => true,
		'rewrite'       => array( 'slug' => 'programs' ),
		'menu_icon'     => 'dashicons-palmtree',
		'menu_position' => 20,
		'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields' ),
		'show_in_rest'  => true,
	) );
	register_taxonomy( 'country', 'product', array(
		'label'        => '국가',
		'public'       => true,
		'hierarchical' => true,
		'show_in_rest' => true,
		'rewrite'      => array( 'slug' => 'country' ),
	) );
} );

/* ── 테마 공통 옵션 (관리자 전역 설정 → option명 ss_<key>) ────────── */
if ( ! function_exists( 'ss_opt' ) ) {
	function ss_opt( $key, $default = '' ) {
		$value = get_option( 'ss_' . $key, '' );
		return ( '' === $value || false === $value ) ? $default : $value;
	}
}

if ( ! function_exists( 'ss_kakao_url' ) ) {
	function ss_kakao_url() {
		return ss_opt( 'kakao_url', '#' );
	}
}

/* ── 상품 메타 (_ss_<key> 보호 meta) ────────── */
if ( ! function_exists( 'ss_meta' ) ) {
	function ss_meta( $key, $post_id = 0 ) {
		$post_id = $post_id ?: get_the_ID();
		return get_post_meta( $post_id, '_ss_' . $key, true );
	}
}

if ( ! function_exists( 'ss_list' ) ) {
	function ss_list( $key, $post_id = 0 ) {
		$value = ss_meta( $key, $post_id );
		return is_array( $value ) ? $value : array();
	}
}

if ( ! function_exists( 'ss_activity_label' ) ) {
	function ss_activity_label( $activity ) {
		$labels = array(
			'walk' => '산책형',
			'trek' => '탐방형',
		);
		return isset( $labels[ $activity ] ) ? $labels[ $activity ] : $activity;
	}
}

if ( ! function_exists( 'ss_page_faq_items' ) ) {
	function ss_page_faq_items( $post_id ) {
		if ( metadata_exists( 'post', $post_id, '_ss_page_faq' ) ) {
			$value = get_post_meta( $post_id, '_ss_page_faq', true );
			return is_array( $value ) ? $value : array();
		}
		return ss_list( 'faq', $post_id );
	}
}

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'pretendard',
		'https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css',
		array(),
		'1.3.9'
	);
	wp_enqueue_style(
		'fraunces',
		'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap',
		array(),
		null
	);
	wp_enqueue_style( 'seniorstay-tokens', SENIORSTAY_URI . '/assets/css/tokens.css', array( 'pretendard' ), SENIORSTAY_VERSION );
	wp_enqueue_style( 'seniorstay-base', SENIORSTAY_URI . '/assets/css/base.css', array( 'seniorstay-tokens' ), SENIORSTAY_VERSION );
	wp_enqueue_style( 'seniorstay-front', SENIORSTAY_URI . '/assets/css/front.css', array( 'seniorstay-base' ), SENIORSTAY_VERSION );

	wp_enqueue_script( 'seniorstay-main', SENIORSTAY_URI . '/assets/js/main.js', array(), SENIORSTAY_VERSION, true );
	wp_enqueue_script( 'seniorstay-search-layer', SENIORSTAY_URI . '/assets/js/search-layer.js', array( 'seniorstay-main' ), SENIORSTAY_VERSION, true );

} );

/* 메뉴 미지정 시 기본 링크 출력 */
function ss_fallback_menu( $args = array() ) {
	$class = isset( $args['menu_class'] ) ? $args['menu_class'] : 'gnb__menu';
	$items = array(
		'홈'            => home_url( '/' ),
		'브랜드 소개'    => home_url( '/about/' ),
		'프로그램'       => get_post_type_archive_link( 'product' ),
		'자주 묻는 질문' => home_url( '/faq/' ),
	);
	printf( '<ul class="%s">', esc_attr( $class ) );
	foreach ( $items as $label => $url ) {
		printf( '<li class="menu-item"><a href="%s">%s</a></li>', esc_url( $url ), esc_html( $label ) );
	}
	echo '</ul>';
}

/* ── 인라인 SVG 아이콘 (Solar 스타일 라인/듀오톤) ────────── */
function ss_icon( $name ) {
	$icons = array(
		'kakao'    => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3C6.98 3 3 6.24 3 10.29c0 2.58 1.7 4.85 4.27 6.16l-1.1 3.99c-.07.27.21.5.46.36l4.44-2.83c.3.02.61.04.93.04 5.02 0 9-3.24 9-7.29S17.02 3 12 3z"/></svg>',
		'arrow'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>',
		'heart'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20.5c-5.2-3.4-8-6.7-8-10.2C4 7 6.5 5 9.2 5c1.1 0 2.1.5 2.8 1.3C12.7 5.5 13.7 5 14.8 5 17.5 5 20 7 20 10.3c0 3.5-2.8 6.8-8 10.2z"/></svg>',
		'home'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v9h13v-9"/><path d="M9.5 19v-5h5v5"/></svg>',
		'walk'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21c-4-3-8-6.2-8-10a8 8 0 0 1 16 0c0 3.8-4 7-8 10z"/><circle cx="12" cy="11" r="2.6"/></svg>',
		'coffee'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9h12v6a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4V9z"/><path d="M16 10h2.5a2.5 2.5 0 0 1 0 5H16"/><path d="M7 5.5c0-1 .8-1 .8-2M11 5.5c0-1 .8-1 .8-2"/></svg>',
		'shield'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6l-7-3z"/><path d="m9.5 11.7 1.8 1.8 3.4-3.6"/></svg>',
		'check'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>',
		'x'        => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>',
		'phone'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l1.5 4.5L8 10.5c1.5 3 3.5 5 6.5 6.5l2-2.5L21 16v4a1.5 1.5 0 0 1-1.7 1.5C10.8 20.6 3.4 13.2 2.5 5.7A1.5 1.5 0 0 1 5 4z"/></svg>',
		'calendar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="5" width="16" height="16" rx="2.5"/><path d="M8 3v4M16 3v4M4 10h16"/></svg>',
		'bed'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 18v-7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v7"/><path d="M3 18h18M3 15h18"/><circle cx="7.5" cy="11.5" r="1.5"/></svg>',
		'users'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.4"/><path d="M3.5 20c.6-3.4 2.8-5 5.5-5s4.9 1.6 5.5 5"/><circle cx="17" cy="9" r="2.6"/><path d="M15.5 15.4c2.3.2 4.2 1.6 4.9 4.1"/></svg>',
		'quote'    => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9.5 6C6.5 7.2 5 9.4 5 12.4c0 2.3 1.5 4 3.6 4 1.9 0 3.3-1.4 3.3-3.2 0-1.7-1.2-3-2.9-3.1.3-1.4 1.3-2.4 2.7-3L9.5 6zm9 0c-3 1.2-4.5 3.4-4.5 6.4 0 2.3 1.5 4 3.6 4 1.9 0 3.3-1.4 3.3-3.2 0-1.7-1.2-3-2.9-3.1.3-1.4 1.3-2.4 2.7-3l-2.2-1.1z"/></svg>',
	);
	return $icons[ $name ] ?? '';
}

/* 관리자 사이트 아이콘을 우선하고, 미설정 시 번들 아이콘을 사용한다. */
add_action( 'wp_head', function () {
	if ( has_site_icon() ) {
		return;
	}
	?>
	<link rel="icon" type="image/svg+xml" href="<?php echo esc_url( SENIORSTAY_URI . '/assets/images/brand/favicon.svg' ); ?>">
	<link rel="alternate icon" href="<?php echo esc_url( SENIORSTAY_URI . '/assets/images/brand/favicon.ico' ); ?>">
	<link rel="apple-touch-icon" sizes="180x180" href="<?php echo esc_url( SENIORSTAY_URI . '/assets/images/brand/apple-touch-icon.png' ); ?>">
	<?php
} );
