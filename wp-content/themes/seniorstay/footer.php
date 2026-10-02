<?php
/**
 * Site footer — 미니멀 에디토리얼 + Sticky 카카오 바
 */
?>

<footer class="footer">
	<div class="container footer__brand">
		<div>
			<div class="footer__logo">
				<?php if ( has_custom_logo() ) : ?>
					<?php the_custom_logo(); ?>
				<?php else : ?>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) . ' 홈' ); ?>"><img class="brand-logo" src="<?php echo esc_url( SENIORSTAY_URI . '/assets/images/brand/logo-light.svg' ); ?>" width="248" height="56" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></a>
				<?php endif; ?>
			</div>
			<p class="footer__tag"><?php echo nl2br( esc_html( ss_opt( 'tagline', '5060 액티브 시니어를 위한 유럽 롱스테이 · 문화 체험 프로그램' ) ) ); ?></p>
		</div>
		<nav aria-label="푸터 메뉴">
			<strong>바로가기</strong>
			<?php
			wp_nav_menu( array(
				'theme_location' => 'footer',
				'container'      => false,
				'menu_class'     => 'footer__menu',
				'fallback_cb'    => 'ss_fallback_menu',
				'depth'          => 1,
			) );
			?>
		</nav>
		<div class="footer__biz">
			<strong>사업자 정보</strong>
			<?php if ( ss_opt( 'company_name' ) ) : ?>
				<p><?php echo esc_html( ss_opt( 'company_name' ) ); ?> · 대표 <?php echo esc_html( ss_opt( 'ceo_name' ) ); ?></p>
			<?php endif; ?>
			<?php if ( ss_opt( 'biz_no' ) ) : ?><p>사업자등록번호 <?php echo esc_html( ss_opt( 'biz_no' ) ); ?></p><?php endif; ?>
			<?php if ( ss_opt( 'address' ) ) : ?><p><?php echo esc_html( ss_opt( 'address' ) ); ?></p><?php endif; ?>
			<?php if ( ss_opt( 'email' ) ) : ?><p><?php echo esc_html( ss_opt( 'email' ) ); ?></p><?php endif; ?>
			<?php if ( ss_opt( 'phone' ) ) : ?><p>전화 <?php echo esc_html( ss_opt( 'phone' ) ); ?></p><?php endif; ?>
			<p>카카오톡 상담 <?php echo esc_html( ss_opt( 'kakao_hours', '평일 09:00~18:00' ) ); ?></p>
		</div>
	</div>
	<div class="container footer__copy">
		<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. All rights reserved.</span>
		<span>Made for Active Seniors</span>
	</div>
</footer>

<!-- 모바일 Sticky 카카오 상담 바 -->
<a class="sticky-kakao" href="<?php echo esc_url( ss_kakao_url() ); ?>" data-kakao>
	<?php echo ss_icon( 'kakao' ); ?>카카오톡으로 편하게 문의하기
</a>

<div class="grain" aria-hidden="true"></div>

<?php wp_footer(); ?>
</body>
</html>
