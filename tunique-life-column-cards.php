<?php
/**
 * Plugin Name: TUNIQUE ライフコラムの記事カード
 * Description: COLUMNページのLIFE欄に記事を直接表示し、バイク記事とはカテゴリーで分けます。
 * Version: 1.2.0
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: TUNIQUE
 * License: GPL-2.0-or-later
 */
namespace Tunique\LifeColumns;
if (!defined('ABSPATH')) { exit; }

function on_columns_page() {
    return !is_admin() && !is_feed() && is_page('columns') && is_main_query() && in_the_loop();
}
function page_number($key) {
    $value = $_GET[$key] ?? 1;
    return is_scalar($value) ? min(100000, max(1, (int)$value)) : 1;
}
function render_cards($group, $page = 1) {
    $life = get_term_by('slug', 'life-column', 'category');
    $column = get_term_by('slug', 'tunique-column', 'category');
    if (($group === 'life' && !$life) || ($group !== 'life' && !$column)) {
        return '<p class="column-empty">記事は準備中です。</p>';
    }
    $tax = array(array('taxonomy' => 'category', 'field' => 'term_id', 'terms' => array($group === 'life' ? $life->term_id : $column->term_id), 'include_children' => true));
    if ($group !== 'life' && $life) {
        $tax[] = array('taxonomy' => 'category', 'field' => 'term_id', 'terms' => array($life->term_id), 'include_children' => true, 'operator' => 'NOT IN');
    }
    $excluded = $group === 'life' ? array() : array_keys(guide_posts());
    $query = new \WP_Query(array('post__not_in' => $excluded,'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 6,
        'paged' => max(1, (int)$page), 'orderby' => array('date' => 'DESC', 'ID' => 'DESC'), 'ignore_sticky_posts' => true, 'tax_query' => $tax));
    $marker = $group === 'life' ? 'tunique-life-columns' : 'tunique-bike-columns';
    ob_start();
    echo '<div id="' . esc_attr($marker) . '" class="tunique-category-cards">';
    if ($query->posts) {
        echo '<div class="column-grid">';
        // Render by ID without changing WordPress's current page or main query.
        foreach ($query->posts as $item) {
            $id = $item->ID;
            $label = $group === 'life' ? 'ライフコラム' : 'バイクコラム';
            if ($group !== 'life') {
                foreach (get_the_category($id) as $category) {
                    if (!in_array($category->slug, array('tunique-column', 'life-column'), true)) { $label = $category->name; break; }
                }
            }
            ?>
            <article class="column-card"><a href="<?php echo esc_url(get_permalink($id)); ?>">
                <?php if (has_post_thumbnail($id)) { ?>
                <div class="column-card-image<?php echo get_post_meta($id, '_tunique_full_frame', true) ? ' column-image-full-frame' : ''; ?>">
                    <?php echo get_the_post_thumbnail($id, 'large', array('loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 760px) calc(100vw - 40px), 50vw')); ?>
                </div>
                <?php } ?>
                <div class="column-card-meta"><span><?php echo esc_html($label); ?></span><time datetime="<?php echo esc_attr(get_the_date('c', $id)); ?>"><?php echo esc_html(get_the_date('Y-m-d', $id)); ?></time></div>
                <h3><?php echo esc_html(get_the_title($id)); ?></h3>
                <p><?php echo esc_html(get_the_excerpt($id)); ?></p>
                <span class="text-link">記事を読む <span aria-hidden="true">↗</span></span>
            </a></article>
            <?php
        }
        echo '</div>';
        if ($query->max_num_pages > 1) {
            $key = $group === 'life' ? 'life_page' : 'column_page';
            $other_key = $group === 'life' ? 'column_page' : 'life_page';
            $base = get_permalink(get_queried_object_id());
            if (page_number($other_key) > 1) { $base = add_query_arg($other_key, page_number($other_key), $base); }
            $base = str_replace('999999999', '%#%', add_query_arg($key, 999999999, $base));
            $links = paginate_links(array('base' => $base, 'format' => '', 'current' => max(1, (int)$page),
                'total' => $query->max_num_pages, 'add_fragment' => '#' . $marker, 'add_args' => false,
                'prev_text' => '← 前へ', 'next_text' => '次へ →', 'type' => 'list'));
            echo '<nav class="tunique-pagination" aria-label="' . esc_attr($group === 'life' ? 'ライフコラムのページ' : 'バイクコラムのページ') . '">' . wp_kses_post($links ?: '') . '</nav>';
        }
    } else { echo '<p class="column-empty">' . ($group === 'bike' ? '新しいコラムは、これからこちらに掲載していきます。まずは上の「TUNIQUEのバイクフィッティングを知る」をご覧ください。' : '記事は準備中です。') . '</p>'; }
    echo '</div>';
    return ob_get_clean();
}
add_shortcode('tunique_life_columns', function () {
    return on_columns_page() ? render_cards('life', page_number('life_page')) : '';
});
add_filter('pre_do_shortcode_tag', function ($return, $tag, $attrs) {
    if ($return !== false || $tag !== 'tunique_columns' || !on_columns_page()) { return $return; }
    return render_guide() . '<h2 class="tunique-new-columns-title">バイクフィッティングコラム</h2><p>ポジションやペダリングなど、これからの走りに役立つ情報をお届けします。</p>' . render_cards('bike', page_number('column_page'));
}, 10, 3);

function insert_life_list($content) {
    if (!on_columns_page() || strpos($content, '[tunique_life_columns') !== false || strpos($content, 'id="tunique-life-columns"') !== false) { return $content; }
    $changed = false;
    return preg_replace_callback('~<section\b[^>]*>.*?</section>~s', function ($section) use (&$changed) {
        $html = $section[0];
        if ($changed || !preg_match('~<h2\b[^>]*>\s*ライフフィッティングコラム\s*</h2>~u', $html)) { return $html; }
        $replaced = false;
        $html = preg_replace_callback('~<a\b[^>]*>.*?</a>~s', function ($anchor) use (&$replaced) {
            $text = wp_strip_all_tags(html_entity_decode($anchor[0], ENT_QUOTES, 'UTF-8'));
            if (!$replaced && (strpos($text, 'ライフコラムを読む') !== false || strpos($text, 'ライフフィッティングコラムを読む') !== false)) {
                $replaced = true; return '[tunique_life_columns]';
            }
            return $anchor[0];
        }, $html);
        if (!$replaced) { return $section[0]; }
        $html = preg_replace('~(<section\b[^>]*\bclass=")([^"]*)(")~', '$1$2 tunique-life-section$3', $html, 1);
        $changed = true;
        return $html;
    }, $content);
}
add_filter('the_content', __NAMESPACE__ . '\\insert_life_list', 8);
add_action('wp_enqueue_scripts', function () {
    if (is_page('columns') || is_singular('post')) {
        if (is_page('columns')) { wp_enqueue_script('tunique-guide-contents', plugins_url('reading-guide.js', __FILE__), array(), '1.2.0', true); }
        wp_enqueue_style('tunique-life-column-cards', plugins_url('life-column-cards.css', __FILE__), array(), '1.2.0');
    }
});

require_once __DIR__ . '/reading-guide.php';
