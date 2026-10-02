<?php
const SENIORSTAY_URI = 'https://example.test/theme';
class WP_Error {}
$GLOBALS['fixture'] = array();
function get_the_ID() { return 1; }
function ss_meta( $key, $id = 0 ) { return $GLOBALS['fixture'][$id ?: 1][$key] ?? ''; }
function get_the_title( $id ) { return $GLOBALS['fixture'][$id]['title'] ?? ''; }
function wp_get_post_terms( $id, $taxonomy ) { return $GLOBALS['fixture'][$id]['terms'] ?? array(); }
function get_term_by( $field, $name, $taxonomy ) { return $GLOBALS['taxonomy_terms'][$name] ?? false; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function get_post_thumbnail_id( $id = 0 ) { return $GLOBALS['fixture'][$id ?: 1]['thumbnail'] ?? 0; }
function wp_attachment_is_image( $id ) { return in_array( $id, array(101,102), true ); }
function wp_get_attachment_image_url( $id, $size ) { return in_array( $id, array(101,102), true ) ? 'https://example.test/admin.jpg' : false; }
function get_post_meta( $id, $key, $single ) { return ''; }
function check( $condition, $message ) { if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); } }
require '/var/www/html/wp-content/themes/seniorstay/includes/product-presentation.php';
$cities = array('리스본'=>'lisbon','포르투'=>'porto','라고스'=>'algarve','세비야'=>'seville','바르셀로나'=>'barcelona','팔마'=>'mallorca');
$i = 1;
foreach ($cities as $city=>$file) {
    $GLOBALS['fixture'][$i] = array('city'=>$city);
    $image = ss_product_image($i);
    check(str_ends_with($image['url'], '/' . $file . '.jpg'), 'City image fallback ' . $city);
    check($image['is_demo'], 'Generated image label');
    $countries = ss_product_countries($i);
    check(count($countries) === 1, 'Known city gets country');
    check($countries[0]->slug === ($i <= 3 ? 'portugal' : 'spain'), 'Filter slug matches demo country');
    $i++;
}
check(count(ss_product_country_options(array(1,2,3,4,5,6))) === 2, 'Country count derives from displayed products');
$GLOBALS['fixture'][7] = array('city'=>'리스본', 'thumbnail'=>101, 'terms'=>array((object)array('name'=>'관리자 국가','slug'=>'admin-country')));
check(ss_product_image(7)['url'] === 'https://example.test/admin.jpg', 'Admin thumbnail wins');
check(!ss_product_image(7)['is_demo'], 'Real admin image unlabelled');
check(ss_product_countries(7)[0]->slug === 'admin-country', 'Admin country wins');
$GLOBALS['fixture'][8] = array('city'=>'세비야', 'thumbnail'=>999, 'terms'=>new WP_Error());
check(str_ends_with(ss_product_image(8)['url'], '/seville.jpg'), 'Broken attachment uses city image');
check(ss_product_countries(8)[0]->slug === 'spain', 'Term error uses known demo country');
$GLOBALS['fixture'][9] = array('city'=>'확인 중', 'terms'=>new WP_Error());
check(ss_product_countries(9) === array(), 'Unknown country never invented');
check(str_ends_with(ss_product_image(9)['url'], '/hero-v2.jpg'), 'Unknown product gets generic visual');
$GLOBALS['fixture'][10] = array('title'=>'마요르카 지중해 한 달 살기');
check(str_ends_with(ss_product_image(10)['url'], '/mallorca.jpg'), 'Exact seeded title fallback');
$GLOBALS['fixture'][11] = array('city'=>'포르투','thumbnail'=>102);
check(ss_product_image(11)['url'] === 'https://example.test/admin.jpg', 'Valid external attachment URL retained');
$GLOBALS['taxonomy_terms']['포르투갈'] = (object)array('name'=>'포르투갈','slug'=>'%ed%8f%ac%eb%a5%b4');
$GLOBALS['fixture'][1]['terms'] = array($GLOBALS['taxonomy_terms']['포르투갈']);
check(ss_product_countries(2)[0]->slug === ss_product_countries(1)[0]->slug, 'Missing term uses existing country slug');
check(count(ss_product_country_options(array(1,2,3,4,5,6))) === 2, 'Mixed linked and missing country terms deduplicate');
$GLOBALS['fixture'][12] = array('city'=>'세비야','title'=>'리스본 슬로우 라이프 30일');
check(str_ends_with(ss_product_image(12)['url'], '/seville.jpg'), 'Edited city wins over old seeded title');
$GLOBALS['fixture'][13] = array('city'=>'부산','title'=>'리스본 슬로우 라이프 30일');
check(ss_product_countries(13) === array(), 'Unknown edited city never uses old seeded title country');
check(str_ends_with(ss_product_image(13)['url'], '/hero-v2.jpg'), 'Unknown edited city uses generic photo');
echo "PASS product presentation\n";
