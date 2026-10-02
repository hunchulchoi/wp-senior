"""Brand assets keep their portable formats and WordPress override behavior."""
import struct
import unittest
import xml.etree.ElementTree as ET
from pathlib import Path

THEME = Path(__file__).resolve().parents[1] / 'wp-content/themes/seniorstay'
BRAND = THEME / 'assets/images/brand'


class BrandAssetsTest(unittest.TestCase):
    def test_svg_assets_are_valid_and_have_accessible_titles(self):
        for name in ('logo.svg', 'logo-light.svg', 'favicon.svg'):
            with self.subTest(name=name):
                root = ET.parse(BRAND / name).getroot()
                self.assertEqual(root.tag, '{http://www.w3.org/2000/svg}svg')
                self.assertIn('viewBox', root.attrib)
                self.assertIsNotNone(root.find('{http://www.w3.org/2000/svg}title'))
                self.assertNotIn('<script', (BRAND / name).read_text())

    def test_touch_icon_and_favicon_dimensions(self):
        png = (BRAND / 'apple-touch-icon.png').read_bytes()
        self.assertEqual(png[:8], b'\x89PNG\r\n\x1a\n')
        self.assertEqual(struct.unpack('>II', png[16:24]), (180, 180))
        ico = (BRAND / 'favicon.ico').read_bytes()
        self.assertEqual(struct.unpack('<HHH', ico[:6]), (0, 1, 3))
        self.assertEqual([ico[6 + 16 * i] for i in range(3)], [16, 32, 48])

    def test_custom_logo_has_no_outer_anchor(self):
        header = (THEME / 'header.php').read_text()
        custom_branch = header.split('if ( has_custom_logo() ) :')[1].split('<?php else :')[0]
        self.assertIn('the_custom_logo()', custom_branch)
        self.assertNotIn('<a ', custom_branch)
        self.assertNotRegex(header, r'<a[^>]*gnb__logo[^>]*>\s*<\?php if')
        self.assertIn('/assets/images/brand/logo.svg', header)
        self.assertIn("get_bloginfo( 'name' )", header)

    def test_footer_and_site_icon_fallback(self):
        self.assertIn('/assets/images/brand/logo-light.svg', (THEME / 'footer.php').read_text())
        source = (THEME / 'functions.php').read_text()
        self.assertIn("add_action( 'wp_head'", source)
        self.assertIn('if ( has_site_icon() )', source)
        for name in ('favicon.svg', 'favicon.ico', 'apple-touch-icon.png'):
            self.assertIn('/assets/images/brand/' + name, source)


if __name__ == '__main__':
    unittest.main()
