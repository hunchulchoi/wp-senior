<?php
/**
 * 메인 랜딩 v2 — Warm Editorial
 */

get_header();

wp_enqueue_style( 'seniorstay-home', SENIORSTAY_URI . '/assets/css/home.css', array( 'seniorstay-front' ), SENIORSTAY_VERSION );

$hero_img  = get_the_post_thumbnail_url( get_queried_object_id(), 'full' );
$hero_is_demo = ! $hero_img || get_post_meta( get_post_thumbnail_id( get_queried_object_id() ), '_ss_demo_image', true );
$hero_img = $hero_is_demo ? SENIORSTAY_URI . '/assets/images/demo/hero-v2.jpg' : $hero_img;
$founder_img = get_theme_mod( 'ss_founder_image', '' );
$founder_is_demo = ! $founder_img;
$founder_img = $founder_img ?: SENIORSTAY_URI . '/assets/images/demo/founder-v2.jpg';
$products  = new WP_Query( array( 'post_type' => 'product', 'posts_per_page' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
$countries = ss_product_country_options( $products->posts );
$first     = $products->posts[0] ?? null;
?>
<main id="main">

<!-- [1. Hero: 에디토리얼 스플릿] -->
<section class="hero">
	<div class="container hero__grid">
		<div class="reveal in">
			<span class="eyebrow">For Active Seniors · Est. 2026</span>
			<h1>인생 2막,<br><em>유럽에서 한 달</em>을<br>살아보세요</h1>
			<p class="hero__sub">젊은이들과 경쟁하는 어학연수가 아닙니다. 또래 친구들과 여유롭게 골목을 산책하고, 와인과 미술을 즐기는 '살아보는 여행'입니다.</p>
			<div class="hero__actions">
				<a href="#programs" class="btn btn--kakao">추천 프로그램 둘러보기<span class="btn__icon"><?php echo ss_icon( 'arrow' ); ?></span></a>
				<a href="<?php echo esc_url( ss_kakao_url() ); ?>" class="btn btn--ghost" data-kakao>카카오톡 상담</a>
			</div>
			<div class="hero__meta" aria-describedby="demo-metrics-note">
				<div><b>247</b><span>누적 참가자</span></div>
				<div><b>12</b><span>검증 도시</span></div>
				<div><b>4.9</b><span>참가 만족도</span></div>
				<div><b>87%</b><span>재신청·추천율</span></div>
			</div>
			<p class="demo-content-note" id="demo-metrics-note">참가자 수·도시 수·만족도·추천율은 시연용 임의 데이터이며, 실제 운영 실적이 아닙니다.</p>
		</div>
		<div class="hero__media reveal in">
		<div class="hero__visual">
			<div class="hero__photo hero__photo--main">
				<?php if ( $hero_img ) : ?>
					<img src="<?php echo esc_url( $hero_img ); ?>" alt="유럽 카페에서 여유롭게 대화하는 한국인 시니어" fetchpriority="high">
				<?php endif; ?>
			</div>
			<?php if ( $first && has_post_thumbnail( $first->ID ) ) : ?>
			<div class="hero__photo hero__photo--sub">
				<?php echo get_the_post_thumbnail( $first->ID, 'medium_large', array( 'alt' => '프로그램 풍경' ) ); ?>
			</div>
			<?php endif; ?>
			<div class="hero__float">
				<span class="dot"><?php echo ss_icon( 'shield' ); ?></span>
				<div>한국인 전담 매니저<small>24시간 현지 케어</small></div>
			</div>
		</div>
			<?php if ( $hero_is_demo ) : ?><p class="demo-image-caption">AI 생성 이미지 · 유럽 생활 예시</p><?php endif; ?>
		</div>
	</div>
</section>

<!-- [2. 4대 안심 케어: 벤토] -->
<section class="section care">
	<div class="container">
		<div class="section-head section-head--center reveal">
			<span class="eyebrow eyebrow--center">Our Promise</span>
			<h2>처음이라 걱정되시죠?<br>네 가지는 저희가 확실히 챙깁니다</h2>
			<p class="demo-content-note">케어·숙소·일정 안내는 시연용 예시입니다. 실제 지원 시간·범위와 숙소 조건은 운영 전 확인이 필요합니다.</p>
		</div>
		<div class="care__grid">
			<div class="card care__card care__card--wide reveal" style="--i:0">
				<img class="care__photo" src="<?php echo esc_url( SENIORSTAY_URI . '/assets/images/demo/hero-v2.jpg' ); ?>" alt="유럽 카페에서의 동년배 교류 예시" width="640" height="480" loading="lazy" decoding="async">
				<span class="care__icon"><?php echo ss_icon( 'heart' ); ?></span>
				<div>
					<span class="care__tag">24H Care</span>
					<h3>한국인 전담 매니저</h3>
					<p>현지에 상주하는 한국인 매니저가 오리엔테이션부터 병원 동행, 24시간 긴급 지원까지 함께합니다. 언어 걱정은 내려놓으셔도 됩니다.</p>
				</div>
			</div>
			<div class="card care__card reveal" style="--i:1">
				<img class="care__photo" src="<?php echo esc_url( SENIORSTAY_URI . '/assets/images/demo/apartment.jpg' ); ?>" alt="편안한 아파트 공간 예시" width="640" height="480" loading="lazy" decoding="async">
				<span class="care__icon"><?php echo ss_icon( 'home' ); ?></span>
				<div>
					<span class="care__tag">Verified Stay</span>
					<h3>검증된 안전 숙소</h3>
					<p>엘리베이터 완비, 주방·와이파이를 갖춘 독립 아파트만 직접 실사해 고릅니다.</p>
				</div>
			</div>
			<div class="card care__card reveal" style="--i:2">
				<img class="care__photo" src="<?php echo esc_url( SENIORSTAY_URI . '/assets/images/demo/seville.jpg' ); ?>" alt="여유로운 유럽 골목 산책 예시" width="640" height="480" loading="lazy" decoding="async">
				<span class="care__icon"><?php echo ss_icon( 'walk' ); ?></span>
				<div>
					<span class="care__tag">Slow Pace</span>
					<h3>무리 없는 슬로우 일정</h3>
					<p>하루 도보 1~2시간, 낮잠과 카페 시간이 포함된 여유로운 일정입니다.</p>
				</div>
			</div>
			<div class="card care__card reveal" style="--i:3">
				<img class="care__photo" src="<?php echo esc_url( SENIORSTAY_URI . '/assets/images/demo/porto.jpg' ); ?>" alt="현지 카페에서 함께하는 일상 예시" width="640" height="480" loading="lazy" decoding="async">
				<span class="care__icon"><?php echo ss_icon( 'users' ); ?></span>
				<div>
					<span class="care__tag">Community</span>
					<h3>동년배 따뜻한 교류</h3>
					<p>6~10인 소규모 또래 그룹. 웰컴 디너에서 처음 만나 페어웰에는 친구가 됩니다.</p>
				</div>
			</div>
		</div>
		<p class="care__caption">AI 생성 이미지 · 케어와 현지 생활 예시</p>
	</div>
</section>

<!-- [3. 프로그램 큐레이션] -->
<section class="section" id="programs">
	<div class="container">
		<div class="section-head section-head--center reveal">
			<span class="eyebrow eyebrow--center">Curated Programs</span>
			<h2>엄선한 <?php echo count( $countries ); ?>개국 <?php echo (int) $products->found_posts; ?>개 프로그램</h2>
			<p>많이 보여드리지 않습니다. 시니어께 검증된 도시만 골랐습니다.</p>
		</div>

		<div class="tabs reveal" role="tablist" aria-label="국가 선택" data-tab-group>
			<button class="tab" role="tab" aria-selected="true" data-filter="all">전체보기</button>
			<?php foreach ( $countries as $c ) : ?>
				<button class="tab" role="tab" aria-selected="false" data-filter="<?php echo esc_attr( $c->slug ); ?>"><?php echo esc_html( $c->name ); ?></button>
			<?php endforeach; ?>
		</div>

		<div class="products">
			<?php
			$i = 0;
			while ( $products->have_posts() ) :
				$products->the_post();
				get_template_part( 'template-parts/product-card', null, array( 'i' => $i++ ) );
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>

<!-- [4. 하루 일과: 타임라인] -->
<section class="section daylife">
	<div class="container">
		<div class="section-head section-head--center reveal">
			<span class="eyebrow eyebrow--center">A Day in the Life</span>
			<h2>현지에서의 하루, 이렇게 흐릅니다</h2>
			<p>빡빡한 관광 일정이 아닌, 현지인처럼 살아가는 리듬입니다.</p>
		</div>
		<div class="daylife__list">
			<div class="daylife__slot reveal">
				<span class="daylife__time">Morning · 10:00</span>
				<h3>따뜻한 생활 회화 클래스</h3>
				<p>로컬 카페에서 카페 주문, 장보기 표현을 배우는 부담 없는 90분 수업.</p>
			</div>
			<div class="daylife__slot reveal" style="--i:1">
				<span class="daylife__time">Afternoon · 14:00</span>
				<h3>미술관 도보 산책</h3>
				<p>햇살 아래 또래 친구들과 미술관과 골목을 천천히 둘러봅니다.</p>
			</div>
			<div class="daylife__slot reveal" style="--i:2">
				<span class="daylife__time">Evening · 18:00</span>
				<h3>와인 &amp; 디너 소모임</h3>
				<p>현지 식재료로 함께 요리하고 나누는 소규모 저녁 식사 모임.</p>
			</div>
		</div>
	</div>
</section>

<!-- [5. 대표 인사말] -->
<section class="section">
	<div class="container ceo">
		<div class="ceo__photo reveal">
			<div class="frame">
				<img src="<?php echo esc_url( $founder_img ); ?>" alt="<?php echo $founder_is_demo ? '브랜드 소개용 가상 인물' : '대표자 인사말 사진'; ?>" loading="lazy" decoding="async">
			</div>
			<?php if ( $founder_is_demo ) : ?><p class="demo-image-caption">AI 생성 인물 · 대표자 사진 예시</p><?php endif; ?>
		</div>
		<div class="reveal" style="--i:1">
			<span class="eyebrow">From the Founder</span>
			<blockquote>부모님을 모시는 마음으로, 가장 안전하고 편안한 여정을 만듭니다</blockquote>
			<p>은퇴 후 첫 해외 장기 체류를 준비하던 어머니의 모습에서 시작했습니다. 언어가 걱정이라면 한국인 매니저가, 체력이 걱정이라면 여유로운 일정이, 외로움이 걱정이라면 또래 친구들이 함께합니다.</p>
			<p class="ceo__sign"><?php bloginfo( 'name' ); ?> 대표 <?php echo esc_html( ss_opt( 'ceo_name' ) ); ?></p>
		</div>
	</div>
</section>

<!-- [6. 하단 CTA] -->
<section class="section cta-banner">
	<div class="container reveal">
		<span class="eyebrow eyebrow--center" style="color:#E8C468">Start a Conversation</span>
		<h2>궁금한 점이 있으신가요?</h2>
		<p>전화나 복잡한 회원가입 없이, 카카오톡으로 편하게 물어보세요.</p>
		<a href="<?php echo esc_url( ss_kakao_url() ); ?>" class="btn btn--kakao" data-kakao>카카오톡 1:1 상담 바로가기<span class="btn__icon"><?php echo ss_icon( 'kakao' ); ?></span></a>
		<p class="cta-banner__note">전문 매니저가 친절하게 답변드립니다 · <?php echo esc_html( ss_opt( 'kakao_hours', '평일 09:00~18:00' ) ); ?></p>
	</div>
</section>

</main>
<?php
get_footer();
