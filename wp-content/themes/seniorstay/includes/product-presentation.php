<?php
/** Display fallbacks for the six seeded demo products; administrator content wins. */
function ss_product_demo( $post_id ) {
	$demos = array(
		array( 'city' => '리스본', 'title' => '리스본 슬로우 라이프 30일', 'image' => 'lisbon', 'country' => '포르투갈', 'slug' => 'portugal' ),
		array( 'city' => '포르투', 'title' => '포르투 와인 & 아트 2주', 'image' => 'porto', 'country' => '포르투갈', 'slug' => 'portugal' ),
		array( 'city' => '라고스', 'title' => '알가르베 바닷가 힐링 3주', 'image' => 'algarve', 'country' => '포르투갈', 'slug' => 'portugal' ),
		array( 'city' => '세비야', 'title' => '세비야 플라멩코 & 미식 2주', 'image' => 'seville', 'country' => '스페인', 'slug' => 'spain' ),
		array( 'city' => '바르셀로나', 'title' => '바르셀로나 가우디 예술 3주', 'image' => 'barcelona', 'country' => '스페인', 'slug' => 'spain' ),
		array( 'city' => '팔마', 'title' => '마요르카 지중해 한 달 살기', 'image' => 'mallorca', 'country' => '스페인', 'slug' => 'spain' ),
	);
	$city = ss_meta( 'city', $post_id );
	$title = get_the_title( $post_id );
	foreach ( $demos as $demo ) {
		if ( ( '' !== $city && $city === $demo['city'] ) || ( '' === $city && $title === $demo['title'] ) ) {
			return $demo;
		}
	}
	return null;
}

function ss_product_countries( $post_id ) {
	$terms = wp_get_post_terms( $post_id, 'country' );
	if ( ! is_wp_error( $terms ) && is_array( $terms ) && $terms ) {
		return $terms;
	}
	$demo = ss_product_demo( $post_id );
	if ( ! $demo ) {
		return array();
	}
	$existing = get_term_by( 'name', $demo['country'], 'country' );
	if ( $existing && ! is_wp_error( $existing ) ) {
		return array( $existing );
	}
	return array( (object) array( 'name' => $demo['country'], 'slug' => $demo['slug'] ) );
}

function ss_product_country_options( $posts ) {
	$countries = array();
	foreach ( $posts as $post ) {
		$post_id = is_object( $post ) ? $post->ID : (int) $post;
		foreach ( ss_product_countries( $post_id ) as $country ) {
			$countries[ $country->slug ] = $country;
		}
	}
	return array_values( $countries );
}

function ss_product_image( $post_id, $size = 'medium_large' ) {
	$attachment_id = get_post_thumbnail_id( $post_id );
	$url = $attachment_id && wp_attachment_is_image( $attachment_id ) ? wp_get_attachment_image_url( $attachment_id, $size ) : false;
	if ( $url ) {
		return array( 'url' => $url, 'is_demo' => (bool) get_post_meta( $attachment_id, '_ss_demo_image', true ), 'alt' => get_the_title( $post_id ) . ' 대표 사진' );
	}
	$demo = ss_product_demo( $post_id );
	return array(
		'url' => SENIORSTAY_URI . '/assets/images/demo/' . ( $demo ? $demo['image'] : 'hero-v2' ) . '.jpg',
		'is_demo' => true,
		'alt' => $demo ? $demo['city'] . ' 도시 생활 예시' : '유럽에서 여유롭게 생활하는 예시 장면',
	);
}
