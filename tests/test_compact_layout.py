"""Compact layout keeps readable controls and reserves space for care photos."""
import re
import unittest
from pathlib import Path

THEME = Path(__file__).resolve().parents[1] / 'wp-content/themes/seniorstay'


class CompactLayoutTest(unittest.TestCase):
    def test_demo_notice_is_shared_and_header_reserves_its_height(self):
        header = (THEME / 'header.php').read_text()
        self.assertIn('class="demo-notice"', header)
        self.assertIn('시연용 데모 페이지', header)
        self.assertIn('상품·사진·가격은 예시입니다.', header)
        css = (THEME / 'assets/css/front.css').read_text()
        self.assertIn('--demo-notice-h', css)
        self.assertIn('top: calc(var(--demo-notice-h) + 16px)', css)

    def test_section_spacing_is_compact_without_smaller_controls(self):
        css = (THEME / 'assets/css/tokens.css').read_text()
        spacing = re.search(r'--section-gap:\s*clamp\(([^)]+)\)', css)[1]
        self.assertLessEqual(float(re.findall(r'([\d.]+)rem', spacing)[-1]), 4.5)
        self.assertIn('--touch-min: 54px', css)
        self.assertIn('--fs-body: 1.125rem', css)

    def test_care_cards_have_four_local_images_with_size_reservation(self):
        source = (THEME / 'front-page.php').read_text().split('<!-- [2.')[1].split('<!-- [3.')[0]
        images = [line for line in source.splitlines() if '<img class="care__photo"' in line]
        self.assertEqual(len(images), 4)
        for image in images:
            self.assertIn('/assets/images/demo/', image)
            self.assertIn('loading="lazy"', image)
            self.assertIn('width="640"', image)
            self.assertIn('height="480"', image)
        self.assertIn('AI 생성 이미지', source)


if __name__ == '__main__':
    unittest.main()
