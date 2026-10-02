<?php
/** Real WordPress + Relevanssi + Nori contract; only temporary test posts are deleted. */
require '/var/www/html/wp-load.php';
function check($ok,$message) { if(!$ok) { throw new RuntimeException($message); } }
function search_ids($term) {
    $q=new WP_Query(array('s'=>$term,'post_type'=>array('product','page'),'post_status'=>'publish','posts_per_page'=>50));
    relevanssi_do_query($q);
    return array_map(function($p){return (int)$p->ID;},$q->posts);
}
$created=array();
$original_nori=getenv('SS_NORI_URL');
try {
    check(function_exists('relevanssi_do_query'),'Engine automatically activated');
    check(ss_search_tokenize('숙소에서 병원까지')==='숙소 병원','Actual Nori removes Korean particles');
    $faq=get_page_by_path('faq');
    check($faq && in_array((int)$faq->ID,search_ids('걷기'),true),'FAQ inflected/compound search matches the walking answer');
    check(in_array((int)$faq->ID,search_ids('여권'),true),'FAQ answer/body metadata searchable');
    $id=wp_insert_post(array('post_type'=>'product','post_status'=>'publish','post_title'=>'검색검증 임시 프로그램','post_content'=>'구름다리에서 생활합니다.'),true);
    check(!is_wp_error($id),'Temporary product created');$created[]=$id;
    update_post_meta($id,'_ss_faq',array(array('q'=>'검증용 질문','a'=>'우산대여 안내')));
    relevanssi_index_doc($id,true,ss_search_fields(),true);
    check(in_array($id,search_ids('구름다리'),true),'Public program is searchable');
    check(in_array($id,search_ids('우산대여'),true),'Product FAQ answer searchable');
    update_post_meta($id,'_ss_faq',array(array('q'=>'검증용 질문','a'=>'달빛기차 안내')));
    // Run the integration shutdown callback to reproduce a standalone metadata edit.
    do_action('shutdown');
    check(!in_array($id,search_ids('우산대여'),true) && in_array($id,search_ids('달빛기차'),true),'Changed FAQ replaces old index terms');
    foreach(array('draft','private','publish') as $status) {
        $hidden=wp_insert_post(array('post_type'=>'product','post_status'=>$status,'post_title'=>'비밀수달여행','post_password'=>$status==='publish'?'test-password':''),true);
        check(!is_wp_error($hidden),'Temporary protected document created');$created[]=$hidden;
        relevanssi_index_doc($hidden,true,ss_search_fields(),true);
        check(!in_array($hidden,search_ids('비밀수달'),true),'Private/draft/password document excluded');
    }
    $page=wp_insert_post(array('post_type'=>'page','post_status'=>'publish','post_title'=>'Legacy FAQ contract'),true);$created[]=$page;
    update_post_meta($page,'_ss_faq',array(array('q'=>'바람유리창','a'=>'구형답변')));
    update_post_meta($page,'_ss_page_faq',array(array('cat'=>'예시','q'=>'오렌지운동장','a'=>'새답변')));
    do_action('shutdown');
    check(!in_array($page,search_ids('바람유리창'),true) && in_array($page,search_ids('오렌지운동장'),true),'Canonical page FAQ excludes stale legacy answers');
    update_post_meta($page,'_ss_page_faq',array());do_action('shutdown');
    check(!in_array($page,search_ids('오렌지운동장'),true),'Deleted FAQ terms are removed from index');
    // Relevanssi returns token counts even if the underlying INSERT fails.
    global $wpdb;
    $fail_insert=static function($sql)use($wpdb){
        $needle='INSERT IGNORE INTO '.$wpdb->prefix.'relevanssi ';
        return str_starts_with($sql,$needle)?str_replace($needle,'INSERT IGNORE INTO '.$wpdb->prefix.'ss_missing_test_index ',$sql):$sql;
    };
    delete_option('ss_search_index_version');
    $old_suppress=$wpdb->suppress_errors(true);
    add_filter('query',$fail_insert);
    try {
        ss_search_refresh_batch();
        $did_not_complete=!get_option('ss_search_index_version');
    } finally {
        remove_filter('query',$fail_insert);$wpdb->suppress_errors($old_suppress);ss_search_refresh_batch();
    }
    check($did_not_complete,'SQL INSERT failure never marks an incomplete index as ready');
    putenv('SS_NORI_URL=http://127.0.0.1:9');
    wp_update_post(array('ID'=>$id,'post_content'=>'걸어서 지붕을 둘러봅니다.'));
    do_action('shutdown');
    check(!get_option('ss_search_index_version') && wp_next_scheduled('ss_search_refresh'),'Outage during a save schedules a complete morphological index retry');
    echo "PASS real search integration: Nori, FAQ compounds/answers, program updates and protected posts\n";
} finally { putenv('SS_NORI_URL='.$original_nori); foreach($created as $id) { wp_delete_post($id,true); } }
