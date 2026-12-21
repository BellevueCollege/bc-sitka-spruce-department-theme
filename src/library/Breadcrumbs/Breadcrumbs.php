<?php

namespace BcSitkaSpruce\Library\Breadcrumbs;

/**
 * Builds breadcrumb markup from the core Breadcrumbs block (WordPress 7.0+).
 *
 * Core covers common trails. This theme only extends that for CPT singles whose
 * public URL slug matches a published Page (and that page's parents).
 */
class Breadcrumbs implements BreadcrumbsInterface {

	/**
	 * @inheritDoc
	 */
	public function getItems(
		int $min = 2,
		bool $show_home = false,
		bool $link_current = false
	): array {
		if (!$this->isCoreBreadcrumbsBlockRegistered()) {
			return [];
		}

		$trail = $this->buildTrailFromCoreBlock($show_home);
		$trail = $this->insertSlugMatchingPageParents(
			$trail,
			$show_home ? 1 : 0
		);

		$items = $this->formatTrailAsHtmlFragments($trail);

		if (count($items) < $min) {
			return [];
		}

		if ($link_current) {
			$last_index = count($items) - 1;
			$items[$last_index] = $this->linkCurrent($items[$last_index]);
		}

		return $items;
	}

	/**
	 * Whether the core Breadcrumbs block is available on this site.
	 */
	protected function isCoreBreadcrumbsBlockRegistered(): bool {
		return \WP_Block_Type_Registry::get_instance()->is_registered(
			'core/breadcrumbs'
		);
	}

	/**
	 * Renders the core block solely to capture its item list via filter.
	 *
	 * @return array<int, array{label: string, url?: string, allow_html?: bool}>
	 */
	protected function buildTrailFromCoreBlock(bool $show_home): array {
		$queried_object = get_queried_object();
		$block_context = $queried_object instanceof \WP_Post
			? [
				'postId' => $queried_object->ID,
				'postType' => $queried_object->post_type,
			]
			: [];

		$trail = [];
		$capture_items = static function (array $items) use (&$trail): array {
			$trail = $items;
			return $items;
		};

		add_filter('block_core_breadcrumbs_items', $capture_items, PHP_INT_MAX);
		(new \WP_Block(
			[
				'blockName' => 'core/breadcrumbs',
				'attrs' => ['showHomeItem' => $show_home],
			],
			$block_context
		))->render();
		remove_filter('block_core_breadcrumbs_items', $capture_items, PHP_INT_MAX);

		return $trail;
	}

	/**
	 * On CPT singles, inserts the published Page whose path matches the type's
	 * rewrite slug (and that page's ancestors).
	 *
	 * Core may add a post type archive link; it does not look up a Page by slug.
	 * This theme uses those Pages as the human landing for custom post types.
	 *
	 * @param array<int, array{label: string, url?: string, allow_html?: bool}> $trail
	 * @return array<int, array{label: string, url?: string, allow_html?: bool}>
	 */
	protected function insertSlugMatchingPageParents(
		array $trail,
		int $insert_at_index
	): array {
		$queried_object = get_queried_object();
		if (!is_singular() || !$queried_object instanceof \WP_Post) {
			return $trail;
		}

		$post_type_object = get_post_type_object($queried_object->post_type);
		if ($post_type_object === null) {
			return $trail;
		}

		$rewrite_slug = $post_type_object->rewrite['slug'] ?? '';
		if ($rewrite_slug === '') {
			return $trail;
		}

		$slug_matching_page = get_page_by_path($rewrite_slug);
		if (
			!$slug_matching_page instanceof \WP_Post
			|| $slug_matching_page->post_status !== 'publish'
		) {
			return $trail;
		}

		$existing_urls = array_column($trail, 'url');
		$page_ids = array_merge(
			array_reverse(get_post_ancestors($slug_matching_page)),
			[$slug_matching_page->ID]
		);

		$parents_to_insert = [];
		foreach ($page_ids as $page_id) {
			$permalink = get_permalink($page_id);
			if (!$permalink || in_array($permalink, $existing_urls, true)) {
				continue;
			}

			$parents_to_insert[] = [
				'label' => get_the_title($page_id),
				'url' => $permalink,
			];
		}

		array_splice($trail, $insert_at_index, 0, $parents_to_insert);

		return $trail;
	}

	/**
	 * Turns core item arrays into HTML fragments the theme templates expect.
	 *
	 * @param array<int, array{label: string, url?: string, allow_html?: bool}> $trail
	 * @return string[]
	 */
	protected function formatTrailAsHtmlFragments(array $trail): array {
		return array_map(
			static function (array $item): string {
				$label = !empty($item['allow_html'])
					? wp_kses_post($item['label'])
					: esc_html($item['label']);

				if (empty($item['url'])) {
					return $label;
				}

				return '<a href="' . esc_url($item['url']) . '">' . $label . '</a>';
			},
			$trail
		);
	}

	/**
	 * Wraps the current crumb in a link when a URL can be derived from the query.
	 *
	 * @param string $current_item_html
	 *   Unlinked markup for the current page crumb.
	 */
	protected function linkCurrent(string $current_item_html): string {
		$queried_object = get_queried_object();
		if ($queried_object === null) {
			return $current_item_html;
		}

		switch (get_class($queried_object)) {
			case 'WP_Post':
				$url = get_permalink($queried_object->ID);
				break;
			case 'WP_Term':
				$url = get_term_link($queried_object->term_id);
				break;
			case 'WP_User':
				$url = get_author_posts_url($queried_object->ID);
				break;
			default:
				$url = '';
				break;
		}

		if (is_wp_error($url) || !$url) {
			return $current_item_html;
		}

		return '<a href="' . esc_url($url) . '">' . $current_item_html . '</a>';
	}

}
