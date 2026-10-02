<?php
/**
 * 상품 카드 컴포넌트 v2
 */

$country_terms = ss_product_countries( get_the_ID() );
$countries = array_map( function ( $country ) { return $country->name; }, $country_terms );
$slugs = array_map( function ( $country ) { return $country->slug; }, $country_terms );
$activity  = ss_meta( 'activity' );
$days      = ss_meta( 'days' );
$photo = ss_product_image( get_the_ID() );
$photo_is_demo = $photo['is_demo'];
?>
<a href="<?php the_permalink(); ?>" class="card product reveal" style="--i:<?php echo (int) ( $args['i'] ?? 0 ) % 3; ?>" data-country="<?php echo esc_attr( implode( ',', $slugs ) ); ?>">
	<div class="product__thumb">
		<img src="<?php echo esc_url( $photo['url'] ); ?>" alt="<?php echo esc_attr( $photo['alt'] ); ?>" width="1200" height="900" loading="lazy" decoding="async">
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
