<?php
/**
 * 프로그램 목록 (archive-product) v2
 */

get_header();
wp_enqueue_style( 'seniorstay-home', SENIORSTAY_URI . '/assets/css/home.css', array( 'seniorstay-front' ), SENIORSTAY_VERSION );
wp_enqueue_style( 'seniorstay-pages', SENIORSTAY_URI . '/assets/css/pages.css', array( 'seniorstay-front' ), SENIORSTAY_VERSION );

$products = new WP_Query( array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
$countries = ss_product_country_options( $products->posts );
?>
<main id="main">

<section class="section archive-head">
	<div class="container">
		<div class="section-head section-head--center reveal in">
			<span class="eyebrow eyebrow--center">All Programs</span>
			<h1 style="font-size:var(--fs-h2);margin-top:14px">전체 프로그램 둘러보기</h1>
			<p>엄선한 <?php echo count( $countries ); ?>개국 <?php echo (int) $products->found_posts; ?>개 프로그램</p>
		</div>

		<?php if ( $countries ) : ?>
		<div class="tabs reveal in" role="tablist" aria-label="국가 선택" data-tab-group>
			<button class="tab" role="tab" aria-selected="true" data-filter="all">전체보기</button>
			<?php foreach ( $countries as $c ) : ?>
				<button class="tab" role="tab" aria-selected="false" data-filter="<?php echo esc_attr( $c->slug ); ?>"><?php echo esc_html( $c->name ); ?></button>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>

		<div class="products">
			<?php
			$i = 0;
			if ( $products->have_posts() ) :
				while ( $products->have_posts() ) :
					$products->the_post();
					get_template_part( 'template-parts/product-card', null, array( 'i' => $i++ ) );
				endwhile;
			else :
				echo '<p style="text-align:center;color:var(--c-text-2)">등록된 프로그램이 없습니다.</p>';
			endif;
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>

</main>
<?php
get_footer();
