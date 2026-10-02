<?php
/**
 * Site header — 플로팅 글래스 GNB + 모바일 드로어
 */
wp_enqueue_style( 'seniorstay-home', SENIORSTAY_URI . '/assets/css/home.css', array( 'seniorstay-front' ), SENIORSTAY_VERSION );
wp_enqueue_style( 'seniorstay-search', SENIORSTAY_URI . '/assets/css/search.css', array( 'seniorstay-front', 'seniorstay-home' ), SENIORSTAY_VERSION );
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

		<button class="gnb__search" type="button" data-search-open aria-label="검색" aria-haspopup="dialog" aria-controls="search-layer" aria-expanded="false">
			<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
		</button>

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
		<button class="drawer__search" type="button" data-search-open aria-haspopup="dialog" aria-controls="search-layer" aria-expanded="false">검색</button>
		<a class="btn btn--kakao" href="<?php echo esc_url( ss_kakao_url() ); ?>" data-kakao>카카오톡으로 편하게 문의하기<span class="btn__icon"><?php echo ss_icon( 'kakao' ); ?></span></a>
		<?php if ( ss_opt( 'phone' ) ) : ?>
			<p class="drawer__tel">전화 상담: <?php echo esc_html( ss_opt( 'phone' ) ); ?></p>
		<?php endif; ?>
	</div>
</div>

<dialog id="search-layer" class="search-layer" aria-labelledby="search-layer-title">
	<div class="search-layer__top">
		<h2 id="search-layer-title">검색</h2>
		<button type="button" class="search-layer__close" data-search-close aria-label="검색 닫기">×</button>
	</div>
	<p class="search-layer__intro">프로그램과 궁금한 내용을 찾아보세요.</p>
	<form role="search" method="get" class="search-layer__form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label for="search-layer-input" class="search-form__label">검색어</label>
		<div class="search-form__controls">
			<input id="search-layer-input" class="search-form__input" type="search" name="s" maxlength="100" placeholder="프로그램, 소개, 자주 묻는 질문 검색">
			<button class="btn btn--primary search-form__submit" type="submit">검색</button>
		</div>
	</form>
	<p class="search-layer__status" role="status" aria-live="polite" aria-atomic="true"></p>
	<div class="search-layer__results" aria-busy="false">
		<p class="search-page__notice">검색어를 입력해 주세요. 자주 묻는 질문의 답변도 검색할 수 있습니다.</p>
	</div>
</dialog>
