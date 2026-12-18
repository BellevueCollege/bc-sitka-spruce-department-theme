<?php

namespace BcSitkaSpruce\Library\Breadcrumbs;

/**
 * An API for interacting with breadcrumbs.
 *
 * Uses the core Breadcrumbs block (WordPress 7.0+) to build the trail.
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
    if (!\WP_Block_Type_Registry::get_instance()->is_registered('core/breadcrumbs')) {
      return [];
    }

    // The block needs the post ID and type to build trails for single posts and pages.
    $object  = get_queried_object();
    $context = $object instanceof \WP_Post
      ? ['postId' => $object->ID, 'postType' => $object->post_type]
      : [];

    // Capture the block's item array and ignore its HTML output.
    $trail   = [];
    $capture = static function (array $items) use (&$trail) {
      $trail = $items;
      return $items;
    };

    add_filter('block_core_breadcrumbs_items', $capture, PHP_INT_MAX);
    (new \WP_Block(
      ['blockName' => 'core/breadcrumbs', 'attrs' => ['showHomeItem' => $show_home]],
      $context
    ))->render();
    remove_filter('block_core_breadcrumbs_items', $capture, PHP_INT_MAX);

    // Core omits the page whose path matches a CPT rewrite slug; restore that parent.
    $trail = $this->addSlugPage($trail, $show_home ? 1 : 0);
    // Core's posts-page trail is only the posts page title; restore page ancestors.
    $trail = $this->addPostsPageAncestors($trail, $show_home ? 1 : 0);
    // Category/tag archives are only the term; Breadcrumb Trail also linked the posts page.
    $trail = $this->addPostsPageToPostArchives($trail, $show_home ? 1 : 0);
    // Singular posts include the posts page; Breadcrumb Trail started at the category.
    $trail = $this->removePostsPageFromPostSingles($trail);

    $items = array_map(static function (array $item): string {
      $label = !empty($item['allow_html']) ? wp_kses_post($item['label']) : esc_html($item['label']);
      return !empty($item['url'])
        ? '<a href="' . esc_url($item['url']) . '">' . $label . '</a>'
        : $label;
    }, $trail);

    if (count($items) < $min) {
      return [];
    }

    if ($link_current) {
      $last = count($items) - 1;
      $items[$last] = $this->linkCurrent($items[$last]);
    }

    return $items;
  }

  /**
   * On custom post type singles, adds the page matching the post type's
   * URL slug (and its parents).
   *
   * @param array<int, array{label: string, url?: string, allow_html?: bool}> $trail
   *   Breadcrumb items from the core block.
   * @param int $offset
   *   Index at which to insert slug-page parents.
   *
   * @return array<int, array{label: string, url?: string, allow_html?: bool}>
   */
  protected function addSlugPage(array $trail, int $offset): array {
    $object = get_queried_object();
    if (!is_singular() || !$object instanceof \WP_Post) {
      return $trail;
    }

    $post_type_object = get_post_type_object($object->post_type);
    $slug             = $post_type_object->rewrite['slug'] ?? '';
    $page             = $slug ? get_page_by_path($slug) : null;
    if (!$page || $page->post_status !== 'publish') {
      return $trail;
    }

    $urls    = array_column($trail, 'url');
    $parents = [];
    foreach (array_merge(array_reverse(get_post_ancestors($page)), [$page->ID]) as $id) {
      if (!in_array(get_permalink($id), $urls, true)) {
        $parents[] = ['label' => get_the_title($id), 'url' => get_permalink($id)];
      }
    }

    array_splice($trail, $offset, 0, $parents);
    return $trail;
  }

  /**
   * On the posts page, adds ancestor pages that core breadcrumbs omit.
   *
   * @param array<int, array{label: string, url?: string, allow_html?: bool}> $trail
   *   Breadcrumb items from the core block.
   * @param int $offset
   *   Index at which to insert ancestor pages.
   *
   * @return array<int, array{label: string, url?: string, allow_html?: bool}>
   */
  protected function addPostsPageAncestors(array $trail, int $offset): array {
    if (!is_home() || is_front_page()) {
      return $trail;
    }

    $posts_page_id = (int) get_option('page_for_posts');
    if (!$posts_page_id) {
      return $trail;
    }

    $urls    = array_column($trail, 'url');
    $parents = [];
    foreach (array_reverse(get_post_ancestors($posts_page_id)) as $id) {
      $permalink = get_permalink($id);
      if (!in_array($permalink, $urls, true)) {
        $parents[] = ['label' => get_the_title($id), 'url' => $permalink];
      }
    }

    array_splice($trail, $offset, 0, $parents);
    return $trail;
  }

  /**
   * On post category/tag archives, adds the posts page that core breadcrumbs omit.
   *
   * @param array<int, array{label: string, url?: string, allow_html?: bool}> $trail
   *   Breadcrumb items from the core block.
   * @param int $offset
   *   Index at which to insert the posts page.
   *
   * @return array<int, array{label: string, url?: string, allow_html?: bool}>
   */
  protected function addPostsPageToPostArchives(array $trail, int $offset): array {
    if (!is_category() && !is_tag()) {
      return $trail;
    }

    $posts_page = $this->getPublishedPostsPage();
    if ($posts_page === null) {
      return $trail;
    }

    $permalink = get_permalink($posts_page);
    if (!$permalink || in_array($permalink, array_column($trail, 'url'), true)) {
      return $trail;
    }

    array_splice($trail, $offset, 0, [
      ['label' => get_the_title($posts_page), 'url' => $permalink],
    ]);
    return $trail;
  }

  /**
   * On singular posts, drops the posts-page crumb so the trail matches Breadcrumb Trail.
   *
   * @param array<int, array{label: string, url?: string, allow_html?: bool}> $trail
   *   Breadcrumb items from the core block.
   *
   * @return array<int, array{label: string, url?: string, allow_html?: bool}>
   */
  protected function removePostsPageFromPostSingles(array $trail): array {
    if (!is_singular('post')) {
      return $trail;
    }

    $posts_page = $this->getPublishedPostsPage();
    if ($posts_page === null) {
      return $trail;
    }

    $permalink = get_permalink($posts_page);
    if (!$permalink) {
      return $trail;
    }

    return array_values(array_filter(
      $trail,
      static fn(array $item): bool => ($item['url'] ?? '') !== $permalink
    ));
  }

  /**
   * Published posts page, when Reading settings assign one.
   */
  protected function getPublishedPostsPage(): ?\WP_Post {
    $posts_page_id = (int) get_option('page_for_posts');
    if (!$posts_page_id) {
      return null;
    }

    $posts_page = get_post($posts_page_id);
    if (!$posts_page instanceof \WP_Post || $posts_page->post_status !== 'publish') {
      return null;
    }

    return $posts_page;
  }

  /**
   * Link a breadcrumb to the current page, if a corresponding object is found.
   *
   * @param string $current
   *   The current unlinked item.
   *
   * @return string
   *   The item, linked.
   */
  protected function linkCurrent(string $current): string {
    $queried_object = get_queried_object();
    if ($queried_object === null) {
      return $current;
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
      return $current;
    }

    return '<a href="' . esc_url($url) . '">' . $current . '</a>';
  }

}
