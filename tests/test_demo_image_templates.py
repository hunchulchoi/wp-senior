"""Regression checks prevent empty frames and passing city photos off as lodging."""
import unittest
from pathlib import Path

THEME = Path(__file__).resolve().parents[1] / 'wp-content/themes/seniorstay'


class DemoImageTemplateTest(unittest.TestCase):
    def test_home_has_overrideable_founder_photo_and_labeled_fallback(self):
        source = (THEME / 'front-page.php').read_text()
        self.assertIn("get_theme_mod( 'ss_founder_image'", source)
        self.assertIn('/assets/images/demo/founder-v2.jpg', source)
        self.assertIn('AI 생성 인물 · 대표자 사진 예시', source)
        self.assertIn('if ( $founder_is_demo )', source)
        self.assertNotIn('<div class="frame"></div>', source)
        self.assertIn('/assets/images/demo/hero-v2.jpg', source)

    def test_captions_flow_below_frames_and_styles_cache_is_bumped(self):
        home = (THEME / 'front-page.php').read_text()
        self.assertRegex(home, r'</div>\s*<\?php if \( \$founder_is_demo \) : \?><p class="demo-image-caption">')
        self.assertIn('class="hero__media reveal in"', home)
        self.assertIn('유럽 카페에서 여유롭게 대화하는 한국인 시니어', home)
        detail = (THEME / 'single-product.php').read_text()
        self.assertRegex(detail, r'</div>\s*<\?php if \( ! \$housing_image \) : \?><p class="demo-image-caption">')
        css = (THEME / 'assets/css/front.css').read_text()
        rule = css.split('.demo-image-caption {')[1].split('}')[0]
        self.assertNotIn('position: absolute', rule)
        self.assertRegex((THEME / 'functions.php').read_text(), r"define\( 'SENIORSTAY_VERSION', '\d+\.\d+\.\d+' \)")

    def test_imported_demo_attachments_keep_visible_labels(self):
        for filename in ('front-page.php', 'page-about.php', 'single-product.php', 'template-parts/product-card.php'):
            with self.subTest(filename=filename):
                source = (THEME / filename).read_text()
                if filename in ('single-product.php', 'template-parts/product-card.php'):
                    self.assertIn('ss_product_image( get_the_ID()', source)
                    helper = (THEME / 'includes/product-presentation.php').read_text()
                    self.assertIn("'_ss_demo_image'", helper)
                else:
                    self.assertIn("'_ss_demo_image'", source)
                    self.assertIn('get_post_thumbnail_id(', source)
                self.assertIn('AI 생성', source)
        card = (THEME / 'template-parts/product-card.php').read_text()
        self.assertIn('if ( $photo_is_demo )', card)
        detail = (THEME / 'single-product.php').read_text()
        self.assertIn('if ( $hero_is_demo )', detail)

    def test_about_keeps_thumbnail_and_labels_example(self):
        source = (THEME / 'page-about.php').read_text()
        self.assertIn('if ( ! $about_is_demo )', source)
        self.assertIn('/assets/images/demo/hero-v2.jpg', source)
        self.assertIn('AI 생성 이미지 · 유럽 생활 예시', source)
        self.assertNotIn('role="img" aria-label="창업 스토리 사진"', source)

    def test_lodging_uses_own_attachment_and_labeled_fallback(self):
        source = (THEME / 'single-product.php').read_text()
        self.assertIn("ss_meta( 'housing_image' )", source)
        self.assertIn('wp_get_attachment_image( $housing_image_id', source)
        section = source.split('id="s3"')[1].split('id="s4"')[0]
        self.assertNotIn('$hero_img', section)
        self.assertIn('/assets/images/demo/apartment.jpg', section)
        self.assertIn('AI 생성 숙소 예시 · 실제 배정 숙소와 다릅니다', section)
        self.assertIn('머무는 공간', section)
        self.assertIn('$housing_image', section)


if __name__ == '__main__':
    unittest.main()
