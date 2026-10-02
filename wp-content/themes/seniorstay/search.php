<?php
/** Search results from WordPress's main query. */
wp_enqueue_style( 'seniorstay-home', SENIORSTAY_URI . '/assets/css/home.css', array( 'seniorstay-front' ), SENIORSTAY_VERSION );
wp_enqueue_style( 'seniorstay-search', SENIORSTAY_URI . '/assets/css/search.css', array( 'seniorstay-front', 'seniorstay-home' ), SENIORSTAY_VERSION );
get_header();

$search_term = trim( get_search_query( false ) );
global $wp_query;
?>
<main id="main" class="search-page">
	<section class="section">
		<div class="container">
			<div class="search-page__intro">
				<h1>검색</h1>
				<p>프로그램과 궁금한 내용을 찾아보세요.</p>
				<?php get_search_form(); ?>
			</div>

			<div data-search-response>
			<?php if ( '' === $search_term ) : ?>
				<p class="search-page__notice">검색어를 입력해 주세요. 프로그램 이름이나 궁금한 내용을 검색할 수 있습니다.</p>
			<?php else : ?>
				<h2 class="search-page__heading">검색 결과</h2>
				<p class="search-page__summary">“<?php echo esc_html( $search_term ); ?>” 검색 결과 <?php echo esc_html( number_format_i18n( (int) $wp_query->found_posts ) ); ?>건</p>
				<?php if ( have_posts() ) : ?>
					<div class="search-page__results">
						<?php
						$i = 0;
						while ( have_posts() ) :
							the_post();
							if ( 'product' === get_post_type() ) :
								// The shared card uses the_title(); escape it only during this render.
								$escape_product_title = static function ( $title ) { return esc_html( $title ); };
								add_filter( 'the_title', $escape_product_title, PHP_INT_MAX );
								try {
									get_template_part( 'template-parts/product-card', null, array( 'i' => $i++ ) );
								} finally {
									remove_filter( 'the_title', $escape_product_title, PHP_INT_MAX );
								}
							else :
								?>
								<article class="card search-result-page">
									<h3><?php echo esc_html( get_the_title() ); ?></h3>
									<p><?php echo esc_html( get_the_excerpt() ); ?></p>
									<a class="search-result-page__link" href="<?php echo esc_url( get_permalink() ); ?>" aria-label="<?php echo esc_attr( get_the_title() . ' 상세 보기' ); ?>">상세 보기</a>
								</article>
								<?php
							endif;
						endwhile;
						?>
					</div>
					<?php echo wp_kses_post( get_the_posts_pagination( array( 'prev_text' => '이전 페이지', 'next_text' => '다음 페이지', 'screen_reader_text' => '검색 결과 페이지' ) ) ); ?>
				<?php else : ?>
					<p class="search-page__notice">검색 결과가 없습니다. 다른 검색어로 다시 검색해 주세요.</p>
				<?php endif; ?>
			<?php endif; ?>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
