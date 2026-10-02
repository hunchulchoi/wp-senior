<?php
/**
 * 상품 상세 v2 — Warm Editorial
 */

get_header();

wp_enqueue_style( 'seniorstay-detail', SENIORSTAY_URI . '/assets/css/detail.css', array( 'seniorstay-front' ), SENIORSTAY_VERSION );

while ( have_posts() ) :
	the_post();

	$countries = array_map( function ( $country ) { return $country->name; }, ss_product_countries( get_the_ID() ) );
	$weeks     = ss_list( 'weeks' );
	$housing   = ss_list( 'housing' );
	$included  = ss_list( 'included' );
	$excluded  = ss_list( 'excluded' );
	$faqs      = ss_list( 'faq' );
	$product_photo = ss_product_image( get_the_ID(), 'full' );
	$hero_img = $product_photo['url'];
	$hero_is_demo = $product_photo['is_demo'];
	$housing_image_id = absint( ss_meta( 'housing_image' ) );
	$housing_image = $housing_image_id ? wp_get_attachment_image( $housing_image_id, 'large', false, array( 'alt' => '프로그램 숙소 사진', 'loading' => 'lazy', 'decoding' => 'async' ) ) : '';
	?>
	<main id="main">

	<section class="d-hero" <?php if ( $hero_img ) printf( 'style="--d-img:url(%s)"', esc_attr( $hero_img ) ); ?>>
		<div class="container d-hero__in">
			<span class="eyebrow">Slow Stay Program</span>
			<div class="d-hero__badges" style="margin-top:16px">
				<?php foreach ( $countries as $c ) : ?>
					<span class="badge badge--glass"><?php echo esc_html( $c ); ?></span>
				<?php endforeach; ?>
				<span class="badge badge--glass"><?php echo esc_html( ss_activity_label( ss_meta( 'activity' ) ) ); ?> · 체력 부담 <?php echo 'trek' === ss_meta( 'activity' ) ? '보통' : '낮음'; ?></span>
			</div>
			<h1><?php the_title(); ?></h1>
			<?php if ( $hero_is_demo ) : ?><p class="demo-image-caption">AI 생성 이미지 · 도시 생활 예시</p><?php endif; ?>
			<?php if ( ss_meta( 'subtitle' ) ) : ?><p><?php echo esc_html( ss_meta( 'subtitle' ) ); ?></p><?php endif; ?>
		</div>
	</section>

	<div class="container specbar">
		<div class="bezel reveal in">
		<dl class="specbar__in">
			<div class="specbar__item"><dt>Duration</dt><dd><?php echo esc_html( ss_meta( 'nights' ) . '박 ' . ss_meta( 'days' ) . '일' ); ?></dd></div>
			<div class="specbar__item"><dt>Location</dt><dd><?php echo esc_html( implode( ' ', $countries ) . ' · ' . ss_meta( 'city' ) ); ?></dd></div>
			<div class="specbar__item"><dt>Activity</dt><dd><?php echo esc_html( ss_activity_label( ss_meta( 'activity' ) ) ); ?></dd></div>
			<div class="specbar__item"><dt>Stay</dt><dd><?php echo esc_html( ss_meta( 'accommodation' ) ); ?></dd></div>
			<div class="specbar__item"><dt>Group</dt><dd><?php echo esc_html( ss_meta( 'group_size' ) ); ?></dd></div>
		</dl>
		</div>
	</div>

	<nav class="dnav" aria-label="상세 섹션">
		<div class="container dnav__in">
			<a href="#s1" class="active">프로그램 개요</a>
			<a href="#s2">주차별 일정</a>
			<a href="#s3">숙소 안내</a>
			<a href="#s4">포함 / 불포함</a>
			<a href="#s5">자주 묻는 질문</a>
		</div>
	</nav>

	<section class="section" id="s1">
		<div class="container">
			<div class="reveal" style="margin-bottom:44px">
				<span class="eyebrow">Overview</span>
				<h2 style="margin-top:14px">단순 관광이 아닌,<br>'살아보는' 여행입니다</h2>
				<p class="demo-content-note">케어·숙소·일정 안내는 시연용 예시입니다. 실제 지원 시간·범위와 숙소 조건은 운영 전 확인이 필요합니다.</p>
				<?php if ( get_the_content() ) : ?>
					<p style="max-width:44em;color:var(--c-text-2);font-size:var(--fs-body-lg)"><?php echo esc_html( get_the_content() ); ?></p>
				<?php endif; ?>
			</div>
			<div class="hl">
				<div class="card hl__item reveal"><span class="hl__num">01</span><div><h3>현지인처럼 사는 일상</h3><p>호텔이 아닌 내 집 같은 숙소에서 단골 카페, 단골 마트가 생기는 일상을 경험합니다.</p></div></div>
				<div class="card hl__item reveal" style="--i:1"><span class="hl__num">02</span><div><h3>한국인 매니저 상주</h3><p>현지 거주 전담 매니저가 오리엔테이션부터 24시간 긴급 대응까지 함께합니다.</p></div></div>
				<div class="card hl__item reveal" style="--i:2"><span class="hl__num">03</span><div><h3>부담 없는 생활 회화</h3><p>시험용이 아닌, 카페 주문·장보기가 되는 실용 생활 회화 중심입니다.</p></div></div>
				<div class="card hl__item reveal" style="--i:3"><span class="hl__num">04</span><div><h3>동년배 소규모 그룹</h3><p><?php echo esc_html( ss_meta( 'group_size' ) ); ?>의 또래 그룹. 웰컴 디너부터 페어웰까지 함께합니다.</p></div></div>
			</div>
		</div>
	</section>

	<?php if ( $weeks ) : ?>
	<section class="section" id="s2" style="background:var(--c-bg-warm)">
		<div class="container container--narrow">
			<div class="reveal" style="margin-bottom:44px">
				<span class="eyebrow">Weekly Rhythm</span>
				<h2 style="margin-top:14px">주차별 슬로우 타임라인</h2>
			</div>
			<div class="tl">
				<?php foreach ( $weeks as $i => $w ) : ?>
					<div class="card tl__item reveal" data-open="<?php echo 0 === $i ? 'true' : 'false'; ?>" style="--i:<?php echo (int) $i; ?>">
						<button type="button" class="tl__head" data-accordion aria-expanded="<?php echo 0 === $i ? 'true' : 'false'; ?>">
							<span class="tl__week"><?php echo esc_html( ( $i + 1 ) . '주차' ); ?></span>
							<?php echo esc_html( preg_replace( '/^\d+주차\s*[—\-]?\s*/', '', $w['title'] ) ); ?>
							<span class="arrow">⌄</span>
						</button>
						<div class="tl__body">
							<ul>
								<?php foreach ( (array) $w['items'] as $item ) : ?>
									<li><?php echo esc_html( $item ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $housing ) : ?>
	<section class="section" id="s3">
		<div class="container">
			<div class="reveal" style="margin-bottom:44px">
				<span class="eyebrow">Your Home</span>
				<h2 style="margin-top:14px"><?php echo $housing_image ? '실제로 머무는 숙소' : '머무는 공간'; ?></h2>
			</div>
			<div class="house__grid">
				<div class="demo-photo-group reveal">
				<div class="house__photo">
					<?php if ( $housing_image ) : ?>
						<?php echo $housing_image; ?>
					<?php else : ?>
						<img src="<?php echo esc_url( SENIORSTAY_URI . '/assets/images/demo/apartment.jpg' ); ?>" alt="주방과 휴식 공간을 갖춘 가상 아파트" loading="lazy" decoding="async">
					<?php endif; ?>
				</div>
					<?php if ( ! $housing_image ) : ?><p class="demo-image-caption">AI 생성 숙소 예시 · 실제 배정 숙소와 다릅니다</p><?php endif; ?>
				</div>
				<div class="card house__specs reveal" style="--i:1">
					<ul>
						<?php foreach ( $housing as $h ) : ?>
							<li>
								<span class="ico"><?php echo esc_html( $h['icon'] ); ?></span>
								<div><strong><?php echo esc_html( $h['title'] ); ?></strong><?php echo esc_html( $h['desc'] ); ?></div>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $included || $excluded ) : ?>
	<section class="section" id="s4" style="background:var(--c-bg-warm)">
		<div class="container">
			<div class="reveal" style="margin-bottom:44px;text-align:center">
				<span class="eyebrow eyebrow--center">All Inclusive</span>
				<h2 style="margin-top:14px">포함 / 불포함 — 숨김없이 공개합니다</h2>
			</div>
			<div class="inc">
				<div class="card inc__card inc__card--yes reveal">
					<h3><span class="mark"><?php echo ss_icon( 'check' ); ?></span>포함 내역</h3>
					<ul>
						<?php foreach ( $included as $item ) : ?><li><?php echo esc_html( $item ); ?></li><?php endforeach; ?>
					</ul>
				</div>
				<div class="card inc__card inc__card--no reveal" style="--i:1">
					<h3><span class="mark"><?php echo ss_icon( 'x' ); ?></span>불포함 내역</h3>
					<ul>
						<?php foreach ( $excluded as $item ) : ?><li><?php echo esc_html( $item ); ?></li><?php endforeach; ?>
					</ul>
					<p class="inc__note">현지에서 추가로 요구되는 강제 옵션·팁은 일절 없습니다.</p>
				</div>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $faqs ) : ?>
	<section class="section faq" id="s5">
		<div class="container container--narrow">
			<div class="reveal" style="margin-bottom:44px">
				<span class="eyebrow">Questions</span>
				<h2 style="margin-top:14px">자주 묻는 질문</h2>
			</div>
			<?php foreach ( $faqs as $i => $f ) : ?>
				<details class="reveal" <?php echo 0 === $i ? 'open' : ''; ?> style="--i:<?php echo (int) $i; ?>">
					<summary><?php echo esc_html( $f['q'] ); ?></summary>
					<p class="a"><?php echo esc_html( $f['a'] ); ?></p>
				</details>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>

	<!-- 가격 & CTA 밴드 -->
	<section class="section price-band">
		<div class="container price-band__in reveal">
			<div>
				<p class="price-band__label">프로그램 참가비</p>
				<p class="price-band__price"><?php echo esc_html( ss_meta( 'price' ) ?: '상담 후 확정' ); ?></p>
			</div>
			<a href="<?php echo esc_url( ss_kakao_url() ); ?>" class="btn btn--kakao" data-kakao data-kakao-product="<?php echo esc_attr( get_the_title() ); ?>">카카오톡으로 상담하기<span class="btn__icon"><?php echo ss_icon( 'kakao' ); ?></span></a>
		</div>
	</section>

	<!-- Sticky 상담 CTA -->
	<aside class="sticky-cta" aria-label="상담 문의">
		<p class="sticky-cta__txt"><?php echo esc_html( get_the_title() ); ?> · <?php echo esc_html( ss_meta( 'price' ) ); ?></p>
		<a href="<?php echo esc_url( ss_kakao_url() ); ?>" class="btn btn--kakao" data-kakao data-kakao-product="<?php echo esc_attr( get_the_title() ); ?>"><?php echo ss_icon( 'kakao' ); ?>카카오톡 1:1 상담</a>
	</aside>

	</main>
	<?php
endwhile;

get_footer();
