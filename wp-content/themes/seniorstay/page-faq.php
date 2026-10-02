<?php
/**
 * Template Name: 자주 묻는 질문 (FAQ) v2
 */

get_header();
wp_enqueue_style( 'seniorstay-pages', SENIORSTAY_URI . '/assets/css/pages.css', array( 'seniorstay-front' ), SENIORSTAY_VERSION );

while ( have_posts() ) : the_post();

$items = function_exists( 'ss_page_faq_items' ) ? ss_page_faq_items( get_the_ID() ) : array();
$cats  = array();
foreach ( $items as $f ) {
	$cats[ $f['cat'] ][] = $f;
}
?>
<main id="main">

<section class="page-hero page-hero--center">
	<div class="container">
		<span class="eyebrow eyebrow--center">Help Center</span>
		<h1>자주 묻는 질문</h1>
		<p>비자부터 건강까지, 궁금하신 점을 미리 정리했습니다.</p>
		<p class="demo-content-note">질문과 답변은 시연용 예시입니다. 실제 일정·지원·비용·환불 조건은 운영 전 확인이 필요합니다.</p>
	</div>
</section>

<section class="section faq">
	<div class="container container--narrow">
		<?php if ( count( $cats ) > 1 ) : ?>
		<nav class="faq-cats reveal" aria-label="질문 카테고리">
			<?php foreach ( array_keys( $cats ) as $i => $cat ) : ?>
				<a href="#cat-<?php echo (int) $i; ?>" <?php echo 0 === $i ? 'class="active"' : ''; ?>><?php echo esc_html( $cat ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php endif; ?>

		<?php $i = 0; foreach ( $cats as $cat => $faqs ) : ?>
			<div class="faq-cat reveal" id="cat-<?php echo (int) $i; ?>">
				<h2><?php echo esc_html( $cat ); ?></h2>
				<?php foreach ( $faqs as $f ) : ?>
					<details>
						<summary><?php echo esc_html( $f['q'] ); ?></summary>
						<p class="a"><?php echo esc_html( $f['a'] ); ?></p>
					</details>
				<?php endforeach; ?>
			</div>
			<?php $i++; ?>
		<?php endforeach; ?>

		<?php if ( ! $items ) : ?>
			<p style="text-align:center;color:var(--c-text-2)">관리자 화면에서 자주 묻는 질문을 등록해 주세요.</p>
		<?php endif; ?>

		<div class="faq-cta reveal">
			<h2>더 궁금하신 점이 있으신가요?</h2>
			<p style="color:var(--c-text-2)">카카오톡으로 물어보시면 매니저가 직접 답변드립니다.</p>
			<a href="<?php echo esc_url( ss_kakao_url() ); ?>" class="btn btn--kakao" data-kakao>카카오톡 1:1 상담 바로가기<span class="btn__icon"><?php echo ss_icon( 'kakao' ); ?></span></a>
		</div>
	</div>
</section>

</main>
<?php
endwhile;
get_footer();
