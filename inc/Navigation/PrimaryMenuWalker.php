<?php
/**
 * Top Machine — Accessible Primary Navigation Walker & Fallback Tree.
 *
 * Supports native WordPress menus in Appearance -> Menus with keyboard-accessible
 * dropdowns, plus a clean fallback navigation structure synced to the 5 industrial
 * product categories when no custom menu has been assigned yet.
 *
 * @package TopMachine\Navigation
 */

declare(strict_types=1);

namespace TopMachine\Navigation;

use TopMachine\WooCommerce\CatalogService;

if (! defined('ABSPATH')) {
    exit;
}

if (class_exists('\Walker_Nav_Menu')) {
    final class PrimaryMenuWalker extends \Walker_Nav_Menu
    {
        public function start_lvl(&$output, $depth = 0, $args = null): void
        {
            $indent  = str_repeat("\t", $depth);
            $output .= "\n{$indent}<ul class=\"tm-nav__dropdown\" role=\"menu\">\n";
        }

        public function end_lvl(&$output, $depth = 0, $args = null): void
        {
            $indent  = str_repeat("\t", $depth);
            $output .= "{$indent}</ul>\n";
        }

        public function start_el(&$output, $dataObject, $depth = 0, $args = null, $currentObjectId = 0): void
        {
            $classes     = empty($dataObject->classes) ? [] : (array) $dataObject->classes;
            $hasChildren = in_array('menu-item-has-children', $classes, true);
            $isCurrent   = in_array('current-menu-item', $classes, true) || in_array('current_page_item', $classes, true);

            $liClasses = [$depth === 0 ? 'tm-nav__item' : 'tm-nav__subitem'];
            if ($hasChildren && $depth === 0) {
                $liClasses[] = 'tm-nav__item--has-dropdown';
            }
            if ($isCurrent) {
                $liClasses[] = 'is-current';
            }

            $output .= '<li class="' . esc_attr(implode(' ', $liClasses)) . '"';
            if ($hasChildren && $depth === 0) {
                $output .= ' data-tm-dropdown';
            }
            $output .= '>';

            $linkClass = $depth === 0 ? 'tm-nav__link' : 'tm-nav__sublink';
            $url       = esc_url((string) $dataObject->url);
            $title     = esc_html((string) $dataObject->title);

            if ($hasChildren && $depth === 0) {
                $output .= sprintf(
                    '<a class="%s" href="%s" aria-haspopup="true" aria-expanded="false" data-tm-dropdown-trigger><span>%s</span>%s</a>',
                    esc_attr($linkClass),
                    $url,
                    $title,
                    tm_icon('chevron-down', 15)
                );
            } else {
                $output .= sprintf(
                    '<a class="%s" href="%s"%s>%s</a>',
                    esc_attr($linkClass),
                    $url,
                    $isCurrent ? ' aria-current="page"' : '',
                    $title
                );
            }
        }

        public function end_el(&$output, $dataObject, $depth = 0, $args = null): void
        {
            $output .= "</li>\n";
        }
    }
}

/**
 * Default Top Machine navigation tree (used when no WP menu is assigned to `primary`).
 *
 * @return array<int, array<string, mixed>>
 */
function tm_get_default_nav_items(): array
{
    $categories   = CatalogService::getCategoryCards();
    $catChildren  = [];
    foreach ($categories as $cat) {
        $catChildren[] = [
            'label' => (string) $cat['title'],
            'url'   => (string) $cat['url'],
        ];
    }

    return [
        [
            'label'    => __('صفحه اصلی', 'top-machine'),
            'url'      => home_url('/'),
            'current'  => is_front_page(),
            'children' => [],
        ],
        [
            'label'    => __('محصولات', 'top-machine'),
            'url'      => tm_get_products_url(),
            'current'  => false,
            'children' => $catChildren,
        ],
        [
            'label'    => __('خدمات', 'top-machine'),
            'url'      => (string) tm_option('nav_services_url', '#tm-engineering'),
            'current'  => false,
            'children' => [],
        ],
        [
            'label'    => __('پروژه‌ها', 'top-machine'),
            'url'      => (string) tm_option('nav_projects_url', '#tm-process'),
            'current'  => false,
            'children' => [],
        ],
        [
            'label'    => __('درباره ما', 'top-machine'),
            'url'      => (string) tm_option('nav_about_url', '#tm-about'),
            'current'  => false,
            'children' => [],
        ],
        [
            'label'    => __('تماس با ما', 'top-machine'),
            'url'      => (string) tm_option('nav_contact_url', '#tm-cta'),
            'current'  => false,
            'children' => [],
        ],
    ];
}
