<?php
/**
 * 브랜드 소개 (page-about) v2
 */

get_header();
wp_enqueue_style( 'seniorstay-pages', SENIORSTAY_URI . '/assets/css/pages.css', array( 'seniorstay-front' ), SENIORSTAY_VERSION );

while ( have_posts() ) : the_post();
$about_is_demo = ! has_post_thumbnail() || get_post_meta( get_post_thumbnail_id(), '_ss_demo_image', true );
?>
<main id="main">

<section class="page-hero">
	<div class="container">
		<span class="eyebrow">Our Story</span>
		<h1>은퇴가 끝이 아니라,<br>인생 2막의 시작입니다</h1>
		<p><?php bloginfo( 'name' ); ?>는 5060 액티브 시니어 전용 유럽 롱스테이 · 문화 체험을 만듭니다.</p>
	</div>
</section>

<section class="section">
	<div class="container story">
		<div class="demo-photo-group reveal">
		<div class="story__photo">
			<?php if ( ! $about_is_demo ) : ?>
				<?php the_post_thumbnail( 'large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
			<?php else : ?>
				<img src="<?php echo esc_url( SENIORSTAY_URI . '/assets/images/demo/hero-v2.jpg' ); ?>" alt="유럽에서 여유롭게 생활하는 가상 장면" loading="lazy" decoding="async">
			<?php endif; ?>
		</div>
			<?php if ( $about_is_demo ) : ?><p class="demo-image-caption">AI 생성 이미지 · 유럽 생활 예시</p><?php endif; ?>
		</div>
		<div class="reveal" style="--i:1">
			<span class="eyebrow">Why We Exist</span>
			<h2>어머니의 첫 유럽 여행에서<br>시작했습니다</h2>
			<?php if ( get_the_content() ) : ?>
				<div class="story__content"><?php the_content(); ?></div>
			<?php else : ?>
				<p>은퇴하신 어머니가 유럽 한 달 살기를 꿈꾸셨지만, 막상 혼자 준비하기엔 언어·숙소·건강 모든 게 두려웠습니다. 그때 깨달았습니다 — 우리 부모님 세대가 안심하고 떠날 수 있는 여행이 필요하다는 것을.</p>
				<p><?php bloginfo( 'name' ); ?>는 '가서 보는 여행'이 아닌 '가서 사는 여행'을 만듭니다. 현지인처럼 커피를 마시고, 또래 친구들과 저녁을 나누는 느린 일상. 그 일상이 인생 2막의 선물이 되길 바랍니다.</p>
			<?php endif; ?>
			<p class="story__sign"><?php bloginfo( 'name' ); ?> 대표 <?php echo esc_html( ss_opt( 'ceo_name' ) ); ?></p>
		</div>
	</div>
</section>

<section class="section care4">
	<div class="container">
		<div class="reveal" style="text-align:center;margin-bottom:48px">
			<span class="eyebrow eyebrow--center">Care System</span>
			<h2 style="margin-top:14px">4대 안심 케어 시스템</h2>
			<p class="demo-content-note">케어·숙소·일정 안내는 시연용 예시입니다. 실제 지원 시간·범위와 숙소 조건은 운영 전 확인이 필요합니다.</p>
		</div>
		<div class="care4__grid">
			<div class="card care4__item reveal"><h3><span class="ico"><?php echo ss_icon( 'heart' ); ?></span>한국인 전담 매니저</h3><p>출국부터 귀국까지, 현지에 상주하는 한국인 매니저가 오리엔테이션·긴급상황·병원 동행까지 24시간 케어합니다. 언어 걱정은 내려놓으셔도 됩니다.</p></div>
			<div class="card care4__item reveal" style="--i:1"><h3><span class="ico"><?php echo ss_icon( 'home' ); ?></span>검증된 안전 숙소</h3><p>모든 숙소는 직접 실사한 엘리베이터 완비 아파트. 주방·세탁·와이파이는 기본, 마트와 병원이 도보권에 있는 입지만 고릅니다.</p></div>
			<div class="card care4__item reveal" style="--i:2"><h3><span class="ico"><?php echo ss_icon( 'walk' ); ?></span>슬로우 일정 설계</h3><p>하루 도보 1~2시간 이내, 낮잠과 카페 타임이 포함된 여유 일정. '보고 오기'가 아닌 '살고 오기'를 지향합니다.</p></div>
			<div class="card care4__item reveal" style="--i:3"><h3><span class="ico"><?php echo ss_icon( 'users' ); ?></span>동년배 소규모 그룹</h3><p>6~10인 정원, 비슷한 연배끼리의 모임. 혼자 신청하셔도 웰컴 디너에서 금세 친구가 됩니다.</p></div>
		</div>
	</div>
</section>

<section class="section">
	<div class="container">
		<div class="reveal" style="text-align:center;margin-bottom:48px">
			<span class="eyebrow eyebrow--center">How It Works</span>
			<h2 style="margin-top:14px">참여 방법은 단 3단계</h2>
		</div>
		<div class="steps">
			<div class="card step reveal"><div class="step__n">01</div><h3>프로그램 선택</h3><p>엄선된 국가별 프로그램 중 기후와 분위기에 맞는 도시를 고릅니다.</p></div>
			<div class="card step reveal" style="--i:1"><div class="step__n">02</div><h3>카카오톡 1:1 상담</h3><p>전문 매니저와 일정·숙소·비용을 편하게 조율합니다. 회원가입·결제 없습니다.</p></div>
			<div class="card step reveal" style="--i:2"><div class="step__n">03</div><h3>안심 출국</h3><p>항공 발권부터 현지 픽업, 전담 매니저 케어까지 모두 준비해 드립니다.</p></div>
		</div>
	</div>
</section>

<section class="section cta-banner">
	<div class="container reveal">
		<span class="eyebrow eyebrow--center" style="color:#E8C468">Start a Conversation</span>
		<h2>먼저 편하게 물어보세요</h2>
		<p>어떤 프로그램이 맞는지 몰라도 괜찮습니다. 상담이 곧 시작입니다.</p>
		<a href="<?php echo esc_url( ss_kakao_url() ); ?>" class="btn btn--kakao" data-kakao>카카오톡 1:1 상담 바로가기<span class="btn__icon"><?php echo ss_icon( 'kakao' ); ?></span></a>
	</div>
</section>

</main>
<?php
endwhile;
get_footer();
