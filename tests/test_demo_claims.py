"""Keep demonstration metrics while visibly disclosing their provenance."""
import unittest
from pathlib import Path

THEME = Path(__file__).resolve().parents[1] / 'wp-content/themes/seniorstay'


class DemoClaimsTest(unittest.TestCase):
    def test_metrics_are_preserved_and_described_by_visible_notice(self):
        home = (THEME / 'front-page.php').read_text()
        for value in ('247', '12', '4.9', '87%'):
            self.assertIn(f'<b>{value}</b>', home)
        self.assertIn('class="hero__meta" aria-describedby="demo-metrics-note"', home)
        self.assertRegex(home, r'</div>\s*<p[^>]*id="demo-metrics-note"[^>]*>참가자 수·도시 수·만족도·추천율은 시연용 임의 데이터이며, 실제 운영 실적이 아닙니다.</p>')

    def test_care_claims_are_locally_labeled_as_examples(self):
        note = '케어·숙소·일정 안내는 시연용 예시입니다. 실제 지원 시간·범위와 숙소 조건은 운영 전 확인이 필요합니다.'
        for file in ('front-page.php', 'page-about.php', 'single-product.php'):
            with self.subTest(file=file):
                self.assertIn(note, (THEME / file).read_text())

    def test_notice_uses_readable_normal_flow_text(self):
        css = (THEME / 'assets/css/front.css').read_text()
        rule = css.split('.demo-content-note {')[1].split('}')[0]
        self.assertIn('font-size: 1rem', rule)
        self.assertIn('var(--c-text-2)', rule)
        self.assertNotIn('position:', rule)


if __name__ == '__main__':
    unittest.main()
