<?php
/**
 * Site header — 플로팅 글래스 GNB + 모바일 드로어
 */
wp_enqueue_style( 'seniorstay-search', SENIORSTAY_URI . '/assets/css/search.css', array( 'seniorstay-front' ), SENIORSTAY_VERSION );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#main"><?php esc_html_e( '본문 바로가기', 'seniorstay' ); ?></a>

<aside class="demo-notice" aria-label="시연용 데모 안내">
	<strong>시연용 데모 페이지</strong>
	<span>상품·사진·가격은 예시입니다.</span>
</aside>

<header class="gnb">
	<div class="gnb__in">
		<div class="gnb__logo">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) . ' 홈' ); ?>">
					<img class="brand-logo" src="<?php echo esc_url( SENIORSTAY_URI . '/assets/images/brand/logo.svg' ); ?>" width="212" height="48" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
				</a>
			<?php endif; ?>
		</div>

		<?php
		wp_nav_menu( array(
			'theme_location' => 'primary',
			'container'      => 'nav',
			'menu_class'     => 'gnb__menu',
			'menu_id'        => 'gnb-menu',
			'fallback_cb'    => 'ss_fallback_menu',
			'depth'          => 1,
		) );
		?>

		<a class="gnb__search" href="<?php echo esc_url( home_url( '/?s=' ) ); ?>" aria-label="검색">
			<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
		</a>

		<a class="btn btn--kakao gnb__cta" href="<?php echo esc_url( ss_kakao_url() ); ?>" data-kakao>
			카카오톡 상담<span class="btn__icon"><?php echo ss_icon( 'kakao' ); ?></span>
		</a>

		<button class="gnb__burger" aria-expanded="false" aria-controls="drawer" aria-label="메뉴 열기">
			<span></span><span></span><span></span>
		</button>
	</div>
</header>

<div class="drawer" id="drawer" role="dialog" aria-modal="true" aria-label="전체 메뉴">
	<div class="drawer__dim" data-drawer-close></div>
	<div class="drawer__panel">
		<button class="drawer__close" data-drawer-close aria-label="메뉴 닫기">×</button>
		<?php
		wp_nav_menu( array(
			'theme_location' => 'primary',
			'container'      => false,
			'menu_class'     => 'drawer__menu',
			'fallback_cb'    => 'ss_fallback_menu',
			'depth'          => 1,
		) );
		?>
		<a class="drawer__search" href="<?php echo esc_url( home_url( '/?s=' ) ); ?>">검색</a>
		<a class="btn btn--kakao" href="<?php echo esc_url( ss_kakao_url() ); ?>" data-kakao>카카오톡으로 편하게 문의하기<span class="btn__icon"><?php echo ss_icon( 'kakao' ); ?></span></a>
		<?php if ( ss_opt( 'phone' ) ) : ?>
			<p class="drawer__tel">전화 상담: <?php echo esc_html( ss_opt( 'phone' ) ); ?></p>
		<?php endif; ?>
	</div>
</div>
