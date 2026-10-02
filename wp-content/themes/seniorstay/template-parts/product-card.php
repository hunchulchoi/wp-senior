<?php
/**
 * 상품 카드 컴포넌트 v2
 */

$countries = wp_get_post_terms( get_the_ID(), 'country', array( 'fields' => 'names' ) );
$slugs     = wp_get_post_terms( get_the_ID(), 'country', array( 'fields' => 'slugs' ) );
$activity  = ss_meta( 'activity' );
$days      = ss_meta( 'days' );
$photo_is_demo = get_post_meta( get_post_thumbnail_id(), '_ss_demo_image', true );
?>
<a href="<?php the_permalink(); ?>" class="card product reveal" style="--i:<?php echo (int) ( $args['i'] ?? 0 ) % 3; ?>" data-country="<?php echo esc_attr( implode( ',', $slugs ) ); ?>">
	<div class="product__thumb">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
		<?php endif; ?>
		<?php if ( $days ) : ?>
			<span class="product__days"><?php echo esc_html( $days ); ?>일 코스</span>
		<?php endif; ?>
	</div>
	<div class="product__body">
		<?php if ( $photo_is_demo ) : ?><p class="demo-image-caption">AI 생성 이미지 · 도시 예시</p><?php endif; ?>
		<div class="product__meta">
			<?php foreach ( $countries as $c ) : ?>
				<span class="badge badge--country"><?php echo esc_html( $c ); ?></span>
			<?php endforeach; ?>
			<span class="badge badge--<?php echo esc_attr( 'trek' === $activity ? 'trek' : 'walk' ); ?>">
				<?php echo esc_html( ss_activity_label( $activity ) ); ?>
			</span>
		</div>
		<h3 class="product__title"><?php the_title(); ?></h3>
		<ul class="product__specs">
			<li><?php echo esc_html( ss_meta( 'city' ) . ' · ' . ss_meta( 'accommodation' ) ); ?></li>
		</ul>
		<div class="product__foot">
			<span class="product__price"><?php echo esc_html( ss_meta( 'price' ) ?: '상담 후 확정' ); ?></span>
			<span class="product__more">상세 보기 <?php echo ss_icon( 'arrow' ); ?></span>
		</div>
	</div>
</a>
