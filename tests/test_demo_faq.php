<?php
function check( $ok, $message ) { if ( ! $ok ) { fwrite(STDERR,"FAIL $message\n"); exit(1); } }
$file='/var/www/html/wp-content/themes/seniorstay/includes/demo-faq.php';
check(is_file($file),'FAQ data bundle exists');
require $file;
$items=ss_demo_faqs();
check(count($items)>=6,'Several useful demo FAQs');
foreach($items as $f) {
    check(isset($f['cat'],$f['q'],$f['a']) && $f['q'] && $f['a'],'Complete categorized question and answer');
    check(strip_tags($f['a'])===$f['a'],'Plain editable FAQ text');
}
$text=implode(' ',array_column($items,'a'));
foreach(array('여권','비자','혼자','외국어','숙소','항공권','취소','데모') as $topic) { check(str_contains($text,$topic),'FAQ topic '.$topic); }
check(!str_contains($text,'100% 환불') && !str_contains($text,'24시간 보장'),'No invented care/refund guarantees');
echo "PASS demo FAQ dataset\n";
