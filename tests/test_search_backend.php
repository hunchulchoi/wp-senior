<?php
// Execute real integration callbacks without a WordPress database.
define( 'ABSPATH', '/var/www/html/' );
define( 'WP_PLUGIN_DIR', ABSPATH . 'wp-content/plugins' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'DAY_IN_SECONDS', 86400 );
$actions = $filters = $cache = array();
$requests = 0;
$response = array( 'response' => array( 'code' => 200 ), 'body' => '{"tokens":["리스본","숙소","숙소"]}' );
function add_action( $hook, $callback, $priority = 10, $accepted = 1 ) { $GLOBALS['actions'][$hook][] = $callback; }
function add_filter( $hook, $callback, $priority = 10, $accepted = 1 ) { $GLOBALS['filters'][$hook][] = $callback; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function get_transient( $key ) { return $GLOBALS['cache'][$key] ?? false; }
function set_transient( $key, $value, $ttl ) { $GLOBALS['cache'][$key] = $value; }
function wp_remote_post( $url, $args ) { $GLOBALS['requests']++; $GLOBALS['last_http'] = array( $url, $args ); return $GLOBALS['response']; }
function is_wp_error( $r ) { return $r instanceof Exception; }
function wp_remote_retrieve_response_code( $r ) { return $r['response']['code']; }
function wp_remote_retrieve_body( $r ) { return $r['body']; }
function is_admin() { return $GLOBALS['admin'] ?? false; }
function sanitize_text_field( $s ) { return strip_tags( $s ); }
function get_option( $key, $default = false ) { return $GLOBALS['options'][$key] ?? $default; }
function update_option($key,$value,$autoload=null) { $GLOBALS['options'][$key]=$value; }
function get_page_by_path($path) { return $GLOBALS['faq_page'] ?? null; }
function get_post_meta($id,$key,$single=true) { return $GLOBALS['meta'][$id][$key] ?? ''; }
function update_post_meta($id,$key,$value) { $GLOBALS['meta'][$id][$key]=$value; return true; }
function metadata_exists($type,$id,$key) { return $id===7 && $key==='_ss_page_faq'; }
function get_post_type($id) { return $id===7 ? 'page' : 'product'; }
function ss_demo_faqs() { return array( array( 'cat'=>'준비', 'q'=>'여권을 준비해야 하나요?', 'a'=>'유효기간을 확인하세요.' ) ); }
function ss_page_faq_items( $id ) { return ss_demo_faqs(); }
function get_post( $id ) { return (object) array( 'ID'=>$id, 'post_type'=>'page', 'post_name'=>'faq', 'post_password'=>'', 'post_status'=>'publish' ); }
class Query {
    public $vars; public $main; public $search;
    function __construct( $vars, $main = true, $search = true ) { $this->vars=$vars; $this->main=$main; $this->search=$search; }
    function is_main_query() { return $this->main; }
    function is_search() { return $this->search; }
    function get( $k ) { return $this->vars[$k] ?? ''; }
    function set( $k, $v ) { $this->vars[$k]=$v; }
}
function check( $condition, $message ) { if ( ! $condition ) { fwrite( STDERR, "FAIL $message\n" ); exit(1); } }
$source = WP_PLUGIN_DIR . '/../mu-plugins/seniorstay-search.php';
check( is_file( $source ), 'search integration exists' );
require $source;
check( in_array( 'ss_search_tokenize', $filters['relevanssi_remove_punctuation'] ?? array(), true ), 'same tokenizer is registered for indexing and searches' );
check( ss_search_tokenize( '<b>리스본의 숙소에서</b>' ) === '리스본 숙소 숙소', 'Nori tokens replace Korean words, preserving frequency' );
check( $last_http[1]['body'] === '리스본의 숙소에서', 'HTML stripped before sending to internal service' );
check( $last_http[1]['timeout'] <= 2 && $last_http[1]['redirection'] === 0, 'bounded latency and no redirects' );
check( ss_search_tokenize( '<b>리스본의 숙소에서</b>' ) === '리스본 숙소 숙소' && $requests === 1, 'token cache prevents duplicate HTTP calls' );
check( ss_search_tokenize( 'Porto 30' ) === 'Porto 30' && $requests === 1, 'Latin-only strings keep normal Relevanssi tokenization' );
$response = array('response'=>array('code'=>200),'body'=>'{"tokens":["숙소","🛏️","병원","🏥"]}');
check( ss_search_tokenize( '숙소와 병원 🏥' ) === '숙소 병원', 'Normal emoji tokens in housing metadata are skipped without disabling Nori' );
$query = new Query( array('s'=>'  리스본  ', 'post_type'=>'attachment', 'post_status'=>'private') );
ss_search_query( $query );
check( $query->get('s') === '리스본' && $query->get('post_type') === array('product','page') && $query->get('post_status') === 'publish', 'public main search is scoped regardless of query string' );
$secondary = new Query( array('s'=>'리스본'), false ); ss_search_query($secondary);
check( $secondary->vars === array('s'=>'리스본'), 'secondary queries unchanged' );
$admin=true; $query=new Query(array('s'=>'리스본')); ss_search_query($query); $admin=false;
check( $query->vars === array('s'=>'리스본'), 'admin search unchanged' );
$empty = new Query(array('s'=>" \t ")); ss_search_query($empty);
check( $empty->get('post__in') === array(0), 'blank searches never return every document' );
$fields=ss_search_fields();
check( in_array('_ss_page_faq',$fields,true) && in_array('_ss_faq',$fields,true) && in_array('_ss_city',$fields,true), 'both FAQ metadata formats and city are searchable' );
check( !in_array('_ss_kakao_url',$fields,true) && !in_array('_ss_housing_image',$fields,true), 'private links and attachment metadata excluded' );
check(!in_array('_ss_faq',ss_search_index_fields($fields,7),true),'A page with canonical FAQs never indexes stale legacy FAQs');
check(in_array('_ss_faq',ss_search_index_fields($fields,15),true),'Product-specific FAQs remain searchable');
check( ss_search_do_not_index(false,7,(object)array('post_status'=>'publish','post_password'=>'secret')) === true, 'real Relevanssi three-argument filter excludes password-protected posts' );
check( ss_search_do_not_index(false,8,(object)array('post_status'=>'draft','post_password'=>'')) === true, 'drafts never indexed' );
check( ss_search_do_not_index(true,9,(object)array('post_status'=>'publish','post_password'=>'')) === true, 'previous exclusion preserved' );
check( ss_search_do_not_index(false,10,(object)array('post_status'=>'publish','post_password'=>'')) === false, 'normal public posts remain indexable' );
ss_search_seed_faqs();
check(!get_option('ss_demo_faq_seeded'),'Missing FAQ page does not consume seed migration');
$faq_page=(object)array('ID'=>7);$meta[7]['_ss_page_faq']=array(array('cat'=>'existing','q'=>'既存','a'=>'existing answer'));
ss_search_seed_faqs();
check(count($meta[7]['_ss_page_faq'])===2 && $meta[7]['_ss_page_faq'][0]['a']==='existing answer','Late-created FAQ gets examples while preserving existing answers');
$meta[7]['_ss_page_faq']=array();ss_search_seed_faqs();
check($meta[7]['_ss_page_faq']===array(),'Intentional deletion after migration is preserved');
$response=array('response'=>array('code'=>200),'body'=>'{"tokens":["<script>"]}');
check( ss_search_tokenize('비정상 응답') === '비정상 응답', 'malformed token values fall back to normal tokenizer' );
$before=$requests;
check( ss_search_tokenize('다른 한국어') === '다른 한국어' && $requests===$before, 'service failure opens per-request circuit breaker' );
echo "PASS search backend: tokenizer cache, outage, query scope, FAQ fields and privacy\n";
