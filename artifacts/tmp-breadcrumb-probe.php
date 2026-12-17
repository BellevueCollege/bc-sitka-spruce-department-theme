<?php
/**
 * Temporary probe for posts-page breadcrumb context (not for commit).
 */

$posts_page_id = (int) get_option( 'page_for_posts' );
echo "page_for_posts={$posts_page_id}\n";

if ( $posts_page_id ) {
	$p = get_post( $posts_page_id );
	echo 'title=' . $p->post_title . ' parent=' . $p->post_parent . "\n";
	echo 'permalink=' . get_permalink( $posts_page_id ) . "\n";
	echo 'ancestors=' . implode( ',', get_post_ancestors( $posts_page_id ) ) . "\n";
}

// Simulate home request for posts page.
$GLOBALS['wp_the_query']->is_home       = true;
$GLOBALS['wp_the_query']->is_posts_page = true;
$GLOBALS['wp_the_query']->is_singular   = false;
$GLOBALS['wp_the_query']->queried_object = null;
$GLOBALS['wp_the_query']->queried_object_id = 0;

$object  = get_queried_object();
echo 'queried_object=' . ( $object ? get_class( $object ) . ':' . ( $object->ID ?? '?' ) : 'null' ) . "\n";
echo 'is_home=' . ( is_home() ? '1' : '0' ) . ' is_front_page=' . ( is_front_page() ? '1' : '0' ) . "\n";

$items = \BcSitkaSpruce\Library\Theme::breadcrumbs()->getItems( 2 );
echo 'getItems count=' . count( $items ) . "\n";
foreach ( $items as $i => $html ) {
	echo "item[{$i}]=" . wp_strip_all_tags( $html ) . "\n";
}

// With posts page context forced into block like a potential fix.
if ( $posts_page_id && \WP_Block_Type_Registry::get_instance()->is_registered( 'core/breadcrumbs' ) ) {
	$trail   = array();
	$capture = static function ( array $items ) use ( &$trail ) {
		$trail = $items;
		return $items;
	};
	add_filter( 'block_core_breadcrumbs_items', $capture, PHP_INT_MAX );
	( new WP_Block(
		array(
			'blockName' => 'core/breadcrumbs',
			'attrs'     => array( 'showHomeItem' => false ),
		),
		array(
			'postId'   => $posts_page_id,
			'postType' => 'page',
		)
	) )->render();
	remove_filter( 'block_core_breadcrumbs_items', $capture, PHP_INT_MAX );
	echo 'forced context trail count=' . count( $trail ) . "\n";
	foreach ( $trail as $i => $item ) {
		echo 'forced[' . $i . ']=' . ( $item['label'] ?? '' ) . ' url=' . ( $item['url'] ?? '' ) . "\n";
	}
}
