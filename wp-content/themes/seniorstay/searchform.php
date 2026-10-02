<?php
/** Standard WordPress search: no script or automatic focus needed. */
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="seniorstay-search-input" class="search-form__label">검색어</label>
	<div class="search-form__controls">
		<input id="seniorstay-search-input" class="search-form__input" type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="프로그램, 소개, 자주 묻는 질문 검색">
		<button class="btn btn--primary search-form__submit" type="submit">검색</button>
	</div>
</form>
