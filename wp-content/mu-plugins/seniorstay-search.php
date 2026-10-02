<?php
/**
 * Plugin Name: SeniorStay Korean Search
 * Description: Relevanssi search with an internal Apache Lucene Nori analyzer.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function ss_search_fields() {
    return array( '_ss_subtitle', '_ss_city', '_ss_accommodation', '_ss_group_size',
        '_ss_days', '_ss_nights', '_ss_price', '_ss_weeks', '_ss_housing',
        '_ss_included', '_ss_excluded', '_ss_faq', '_ss_page_faq' );
}
function ss_search_index_fields( $fields, $post_id ) {
    if ( 'page' === get_post_type( $post_id ) && metadata_exists( 'post', $post_id, '_ss_page_faq' ) ) {
        $fields = array_values( array_diff( $fields, array( '_ss_faq' ) ) );
    }
    return $fields;
}
add_filter( 'relevanssi_index_custom_fields', 'ss_search_index_fields', 20, 2 );

// This filter runs for both indexed text and incoming search terms.
function ss_search_tokenize( $text ) {
    static $unavailable = false;
    if ( ! is_string( $text ) || ! preg_match( '/[\x{AC00}-\x{D7A3}\x{4E00}-\x{9FFF}]/u', $text ) ) { return $text; }
    $plain = wp_strip_all_tags( $text );
    // Bound the request; leave very long documents to the normal tokenizer.
    if ( strlen( $plain ) > 65536 ) { return $text; }
    $url = rtrim( getenv( 'SS_NORI_URL' ) ?: 'http://nori:8080', '/' ) . '/analyze';
    $key = 'ss_nori_' . hash( 'sha256', '9.12.3-mixed-v1|' . $url . '|' . $plain );
    $cached = get_transient( $key );
    if ( is_array( $cached ) ) { return implode( ' ', $cached ); }
    if ( $unavailable || get_transient( 'ss_nori_unavailable' ) ) { return $text; }
    $response = wp_remote_post( $url, array(
        'timeout' => 2, 'redirection' => 0, 'limit_response_size' => 1048576,
        'headers' => array( 'Content-Type' => 'text/plain; charset=UTF-8' ), 'body' => $plain,
    ) );
    $data = ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response )
        ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
    if ( is_array( $data ) && isset( $data['tokens'] ) && is_array( $data['tokens'] ) && count( $data['tokens'] ) <= 65536 ) {
        $valid = true;
        $words = array();
        foreach ( $data['tokens'] as $token ) {
            if ( ! is_string( $token ) || ! preg_match( '//u', $token ) || preg_match( '/[<>\x00-\x1F]/u', $token ) ) { $valid = false; break; }
            // Nori retains unknown symbols such as the accommodation icon emojis.
            if ( preg_match( '/^[\p{L}\p{M}\p{N}]+$/u', $token ) ) { $words[] = $token; }
        }
        if ( $valid ) {
            set_transient( $key, $words, DAY_IN_SECONDS );
            return implode( ' ', $words );
        }
    }
    $unavailable = true;
    set_transient( 'ss_nori_unavailable', true, 30 );
    return $text;
}
add_filter( 'relevanssi_remove_punctuation', 'ss_search_tokenize', 20 );
// Korean content stems such as "걷" are meaningful single-syllable terms.
add_filter( 'relevanssi_block_one_letter_searches', '__return_false' );

function ss_search_query( $query ) {
    if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) { return; }
    $raw = $query->get( 's' );
    $term = is_string( $raw ) ? trim( sanitize_text_field( $raw ) ) : '';
    // Relevanssi and the default WP fallback use the same public scope.
    $query->set( 's', function_exists( 'mb_substr' ) ? mb_substr( $term, 0, 100 ) : substr( $term, 0, 300 ) );
    $query->set( 'post_type', array( 'product', 'page' ) );
    $query->set( 'post_status', 'publish' );
    $query->set( 'has_password', false );
    $query->set( 'posts_per_page', 12 );
    if ( '' === $term ) { $query->set( 'post__in', array( 0 ) ); }
}
add_action( 'pre_get_posts', 'ss_search_query' );

function ss_search_do_not_index( $excluded, $post_id, $post = null ) {
    $post = is_object( $post_id ) ? $post_id : ( $post ?: get_post( $post_id ) );
    return $excluded || ! $post || 'publish' !== $post->post_status || '' !== $post->post_password;
}
add_filter( 'relevanssi_do_not_index', 'ss_search_do_not_index', 10, 3 );
add_filter( 'relevanssi_valid_status', function () { return array( 'publish' ); } );
add_filter( 'relevanssi_post_ok', function ( $ok, $id ) {
    $post = get_post( $id );
    return $ok && $post && ! ss_search_do_not_index( false, $post );
}, 20, 2 );

// Activate the bundled engine once, using WordPress's own activation lifecycle.
add_action( 'init', function () {
    if ( get_option( 'ss_search_engine_installed' ) ) { return; }
    if ( ! is_file( WP_PLUGIN_DIR . '/relevanssi/relevanssi.php' ) ) { return; }
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    $result = activate_plugin( 'relevanssi/relevanssi.php' );
    if ( ! is_wp_error( $result ) ) { update_option( 'ss_search_engine_installed', true, false ); }
}, 0 );

function ss_search_refresh_batch() {
    global $wpdb, $relevanssi_variables;
    if ( ! function_exists( 'relevanssi_index_doc' ) ) { return; }
    $health = wp_remote_get( rtrim( getenv( 'SS_NORI_URL' ) ?: 'http://nori:8080', '/' ) . '/health', array( 'timeout'=>2, 'redirection'=>0 ) );
    if ( is_wp_error( $health ) || 200 !== wp_remote_retrieve_response_code( $health ) ) {
        ss_search_schedule_refresh( 35 );
        return;
    }
    delete_transient( 'ss_nori_unavailable' );
    // An atomic option prevents concurrent frontend/cron index builders.
    if ( ! add_option( 'ss_search_index_lock', time(), '', false ) ) {
        if ( (int) get_option( 'ss_search_index_lock' ) < time() - 300 ) { delete_option( 'ss_search_index_lock' ); }
        return;
    }
    try {
        $offset = (int) get_option( 'ss_search_index_offset', 0 );
        $posts = get_posts( array( 'post_type'=>array('product','page'), 'post_status'=>'publish',
            'has_password'=>false, 'posts_per_page'=>20, 'offset'=>$offset, 'orderby'=>'ID', 'order'=>'ASC' ) );
        foreach ( $posts as $post ) {
            $result = relevanssi_index_doc( $post->ID, true, ss_search_fields(), true );
            if ( -1 === $result || false === $result || ! empty( $wpdb->last_error ) ) {
                ss_search_schedule_refresh( 35 );
                return;
            }
            // The engine returns token counts, not the INSERT result, and later
            // metadata queries can clear last_error. Verify the write in the index.
            if ( is_numeric( $result ) && $result > 0 && ! $wpdb->get_var( $wpdb->prepare(
                "SELECT 1 FROM {$relevanssi_variables['relevanssi_table']} WHERE doc = %d LIMIT 1", $post->ID
            ) ) ) {
                ss_search_schedule_refresh( 35 );
                return;
            }
        }
        if ( get_transient( 'ss_nori_unavailable' ) ) {
            ss_search_schedule_refresh( 35 );
        } elseif ( count( $posts ) === 20 ) {
            update_option( 'ss_search_index_offset', $offset + 20, false );
            ss_search_schedule_refresh( 1 );
        } else {
            delete_option( 'ss_search_index_offset' );
            update_option( 'ss_search_index_version', '1', false );
        }
    } finally { delete_option( 'ss_search_index_lock' ); }
}
function ss_search_schedule_refresh( $delay ) {
    if ( ! wp_next_scheduled( 'ss_search_refresh' ) ) { wp_schedule_single_event( time() + $delay, 'ss_search_refresh' ); }
}
add_action( 'ss_search_refresh', 'ss_search_refresh_batch' );

add_action( 'init', function () {
    global $relevanssi_variables, $wpdb;
    if ( ! function_exists( 'relevanssi_index_doc' ) || '1' === get_option( 'ss_search_index_version' ) ) { return; }
    $table = $relevanssi_variables['relevanssi_table'];
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
        delete_option( 'relevanssi_db_version' );
    }
    relevanssi_create_database_tables( $relevanssi_variables['database_version'] );
    update_option( 'relevanssi_index_post_types', array( 'product', 'page' ) );
    update_option( 'relevanssi_index_fields', implode( ',', ss_search_fields() ) );
    update_option( 'relevanssi_index_taxonomies_list', array( 'country' ) );
    update_option( 'relevanssi_index_excerpt', 'on' );
    update_option( 'relevanssi_min_word_length', 1 );
    // MIXED yields alternative compound/morpheme tokens; requiring all loses matches.
    update_option( 'relevanssi_implicit_operator', 'OR' );
    update_option( 'relevanssi_disable_or_fallback', 'on' );
    update_option( 'relevanssi_excerpts', 'off' );
    update_option( 'relevanssi_hilite_title', '' );
    update_option( 'relevanssi_log_queries', 'off' );
    ss_search_refresh_batch();
}, 20 );

function ss_search_seed_faqs() {
    if ( get_option( 'ss_demo_faq_seeded' ) || ! function_exists( 'ss_demo_faqs' ) ) { return; }
    $faq = get_page_by_path( 'faq' );
    if ( ! $faq ) { return; } // Retry when a FAQ page is created later.
    $key = metadata_exists( 'post', $faq->ID, '_ss_page_faq' ) ? '_ss_page_faq' : '_ss_faq';
    $items = get_post_meta( $faq->ID, $key, true );
    $items = is_array( $items ) ? $items : array();
    $questions = array_column( $items, 'q' );
    foreach ( ss_demo_faqs() as $sample ) {
        if ( ! in_array( $sample['q'], $questions, true ) ) { $items[] = $sample; }
    }
    $saved = update_post_meta( $faq->ID, '_ss_page_faq', $items );
    if ( $saved || get_post_meta( $faq->ID, '_ss_page_faq', true ) === $items ) {
        update_option( 'ss_demo_faq_seeded', true, false );
    }
}
add_action( 'init', 'ss_search_seed_faqs', 15 );

// Metadata and taxonomy edits may happen after the core post-save event.
$GLOBALS['ss_search_dirty'] = array();
function ss_search_meta_changed( $meta_id, $post_id, $key ) {
    if ( in_array( $key, ss_search_fields(), true ) ) { $GLOBALS['ss_search_dirty'][(int) $post_id] = true; }
}
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
    add_action( $hook, 'ss_search_meta_changed', 10, 3 );
}
add_action( 'set_object_terms', function ( $id, $terms, $tt_ids, $taxonomy ) {
    if ( 'country' === $taxonomy ) { $GLOBALS['ss_search_dirty'][(int) $id] = true; }
}, 10, 4 );
add_action( 'wp_after_insert_post', function ( $id, $post ) {
    if ( in_array( $post->post_type, array( 'product', 'page' ), true ) ) { $GLOBALS['ss_search_dirty'][(int) $id] = true; }
}, 100, 2 );
add_action( 'shutdown', function () {
    if ( ! function_exists( 'relevanssi_index_doc' ) ) { return; }
    foreach ( array_keys( $GLOBALS['ss_search_dirty'] ) as $id ) {
        $post = get_post( $id );
        if ( $post && in_array( $post->post_type, array( 'product', 'page' ), true ) ) {
            relevanssi_remove_doc( $id );
            if ( ! ss_search_do_not_index( false, $post ) ) { relevanssi_index_doc( $id, false, ss_search_fields(), true ); }
        }
    }
    if ( $GLOBALS['ss_search_dirty'] && get_transient( 'ss_nori_unavailable' ) ) {
        delete_option( 'ss_search_index_version' );
        delete_option( 'ss_search_index_offset' );
        ss_search_schedule_refresh( 35 );
    }
} );
