<?php

namespace BcSitkaSpruce\Library\Breadcrumbs;

/**
 * Define an API for interacting with breadcrumbs.
 */
interface BreadcrumbsInterface {

  /**
   * Get breadcrumb items.
   *
   * Builds a trail via the core Breadcrumbs block and returns markup fragments
   * for each item (linked ancestors as anchors, current page as plain text).
   *
   * @param int $min
   *   The minimum number of items in the breadcrumb for the breadcrumb to
   *   display.
   * @param bool $show_home
   *   Show the homepage in the breadcrumbs.
   * @param bool $link_current
   *   Link the current page.
   *
   * @return string[]
   *   Array of breadcrumb items.
   */
  public function getItems(
    int $min = 2,
    bool $show_home = false,
    bool $link_current = false
  ): array;

}
