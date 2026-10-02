"""Deployment contract: analyzer reachable privately; engine is baked in."""
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


class SearchDeploymentTest(unittest.TestCase):
    def test_search_grid_does_not_restyle_wordpress_body_classes(self):
        css = (ROOT / 'wp-content/themes/seniorstay/assets/css/search.css').read_text()
        self.assertNotIn('.search-results {', css)
        self.assertIn('.search-page__results {', css)

    def test_local_and_production_have_private_nori_service(self):
        for filename in ('docker-compose.yml', 'compose.yaml'):
            source = (ROOT / filename).read_text()
            with self.subTest(filename=filename):
                self.assertIn('SS_NORI_URL:', source)
                self.assertIn('dockerfile: Dockerfile', source.split('\n  nori:\n')[1])
                service = source.split('\n  nori:\n')[1].split('\n  wpcli:')[0].split('\nvolumes:')[0]
                self.assertNotIn('ports:', service)
                self.assertNotIn('traefik.enable:', service)
                self.assertIn('condition: service_healthy', source.split('\n  nori:\n')[0])

    def test_relevanssi_is_pinned_and_checked_before_shipping(self):
        source = (ROOT / 'Dockerfile').read_text()
        self.assertIn('relevanssi.4.28.4.zip', source)
        self.assertIn('44a042ee2c255fc5a1eb2a9793643147e528b4400e0b0949a58ef772f2eddff5', source)
        self.assertIn('sha256sum', source)
        self.assertIn('!wp-content/mu-plugins/seniorstay-search.php', (ROOT / '.gitignore').read_text())


if __name__ == '__main__':
    unittest.main()
