"""Design deliverables must use the same local assets as the live theme."""
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


class DesignAssetsTest(unittest.TestCase):
    def test_designs_do_not_depend_on_random_remote_photos(self):
        for page in (ROOT / 'design').glob('*.html'):
            with self.subTest(page=page.name):
                self.assertNotIn('picsum.photos', page.read_text())

    def test_each_design_has_logo_and_favicon(self):
        for page in (ROOT / 'design').glob('*.html'):
            with self.subTest(page=page.name):
                source = page.read_text()
                self.assertIn('brand/logo.svg', source)
                self.assertIn('brand/favicon.svg', source)


if __name__ == '__main__':
    unittest.main()
