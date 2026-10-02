"""Archive filters, totals and cards describe the same full program collection."""
import unittest
from pathlib import Path

class ArchiveProductQueryTest(unittest.TestCase):
    def test_archive_uses_one_unpaginated_query_for_cards_and_countries(self):
        root = Path(__file__).resolve().parents[1]
        source = (root / 'wp-content/themes/seniorstay/archive-product.php').read_text()
        self.assertIn("'posts_per_page' => -1", source)
        self.assertIn("'post_status' => 'publish'", source)
        self.assertIn('ss_product_country_options( $products->posts )', source)
        self.assertIn('$products->found_posts', source)
        self.assertIn('$products->have_posts()', source)
        self.assertIn('$products->the_post()', source)
        self.assertIn('wp_reset_postdata()', source)
        self.assertNotIn("$GLOBALS['wp_query']", source)

if __name__ == '__main__':
    unittest.main()
