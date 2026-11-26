<?php
/**
 * Plugin Name: TUNIQUE フィッティングの写真
 * Description: バイクフィッティングページの3つの説明に、承認済みの写真を追加します。
 * Version: 1.0.1
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: TUNIQUE
 * License: GPL-2.0-or-later
 */
namespace Tunique\PrinciplePhotos;
if (!defined('ABSPATH')) { exit; }

function photos() {
    return array(
        array('id' => 90, 'alt' => 'ローラー台で乗車中のお客様の全身の動きを横から確認する様子'),
        array('id' => 91, 'alt' => 'サドル周辺を工具で細かく調整する様子'),
        array('id' => 92, 'alt' => '乗車姿勢を指し示しながらお客様と確認する様子'),
    );
}
function photos_available() {
    foreach (photos() as $photo) {
        if (!wp_attachment_is_image($photo['id'])) { return false; }
    }
    return true;
}
function add_photos($content) {
    if (is_admin() || is_feed() || !is_page('bike-fitting') || !is_main_query() || !in_the_loop()) { return $content; }
    if (strpos($content, 'data-tunique-principle-photos') !== false || !photos_available()) { return $content; }
    return preg_replace_callback('~<div class="principles">(.*?)</div>~s', function ($match) {
        // Match only the approved road-bike section, leaving keirin and all text intact.
        if (strpos($match[1], '01 / WHOLE BODY') === false || strpos($match[1], '03 / UNDERSTAND') === false) { return $match[0]; }
        if (preg_match_all('~<article\b[^>]*>.*?</article>~s', $match[1]) !== 3) { return $match[0]; }
        $images = array();
        foreach (photos() as $photo) {
            $image = wp_get_attachment_image($photo['id'], 'large', false, array(
                'alt' => $photo['alt'], 'loading' => 'lazy', 'decoding' => 'async',
                'sizes' => '(max-width: 760px) calc(100vw - 40px), 33vw',
            ));
            if (!$image) { return $match[0]; }
            $images[] = '<figure class="principle-photo">' . $image . '</figure>';
        }
        $index = 0;
        $inner = preg_replace_callback('~<article\b[^>]*>.*?</article>~s', function ($article) use (&$index, $images) {
            return str_replace('</article>', $images[$index++] . '</article>', $article[0]);
        }, $match[1]);
        return '<div class="principles principles-with-photos" data-tunique-principle-photos="1">' . $inner . '</div>';
    }, $content, 1);
}
add_filter('the_content', __NAMESPACE__ . '\\add_photos', 25);
add_action('wp_enqueue_scripts', function () {
    if (is_page('bike-fitting') && photos_available()) {
        wp_enqueue_style('tunique-principle-photos', plugins_url('photo-layout.css', __FILE__), array(), '1.0.1');
    }
});
add_action('admin_notices', function () {
    if (current_user_can('manage_options') && !photos_available()) {
        echo '<div class="notice notice-warning"><p>TUNIQUE フィッティングの写真：メディアの写真（ID 90・91・92）を確認してください。3枚がそろうまで写真の追加表示は行いません。既存ページは維持されます。</p></div>';
    }
});
