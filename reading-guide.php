<?php
namespace Tunique\LifeColumns;
if (!defined('ABSPATH')) { exit; }

function default_guide_slugs() {
    return array('tunique-bike-fitting', 'why-road-bike-position-mattered', 'eight-years-road-bike-position', 'road-bike-cleat-position-left-right', 'road-bike-cleat-small-adjustment', 'road-bike-fitting-025mm-adjustment', 'what-is-correct-bike-fitting');
}
function guide_order($post) {
    if (metadata_exists('post', $post->ID, '_tunique_guide_order')) { return (int)get_post_meta($post->ID, '_tunique_guide_order', true); }
    $index = array_search($post->post_name, default_guide_slugs(), true);
    return $index === false ? 0 : $index + 1;
}
function guide_posts() {
    $slugs = default_guide_slugs();
    $items = get_posts(array('post_type'=>'post','post_status'=>'publish','post_name__in'=>$slugs,'numberposts'=>-1));
    $custom = get_posts(array('post_type'=>'post','post_status'=>'publish','meta_key'=>'_tunique_guide_order','meta_value'=>0,'meta_compare'=>'>','meta_type'=>'NUMERIC','numberposts'=>-1));
    $life = get_term_by('slug','life-column','category');
    $life_ids = $life ? array_merge(array($life->term_id), get_term_children($life->term_id,'category')) : array();
    $result = array();
    foreach (array_merge($items,$custom) as $post) {
        if (guide_order($post) > 0 && !array_intersect(wp_get_post_categories($post->ID), $life_ids)) { $result[$post->ID]=$post; }
    }
    uasort($result,function($a,$b){ return (guide_order($a) <=> guide_order($b)) ?: ($a->ID <=> $b->ID); });
    return $result;
}
function render_guide() {
    $posts = guide_posts();
    if (!$posts) { return ''; }
    $first = reset($posts);
    ob_start(); ?>
    <div class="tunique-reading-guide" id="tunique-reading-guide">
    <p class="eyebrow">TUNIQUE / BIKE FITTING GUIDE · 全<?php echo (int)count($posts); ?>記事</p>
    <p class="tunique-guide-intro">伊藤雅和の経験と、TUNIQUEが大切にしている考え方を、順番に読めるようにまとめました。</p>
    <a class="button" href="<?php echo esc_url(get_permalink($first)); ?>">最初から読む <span aria-hidden="true">↗</span></a>
    <details class="tunique-guide-contents" open><summary><span><?php echo (int)count($posts); ?>記事の目次を閉じる</span></summary>
    <ol class="tunique-guide-list">
    <?php foreach ($posts as $post) { ?>
    <li><a href="<?php echo esc_url('#guide-article-' . $post->ID); ?>"><?php echo esc_html(get_the_title($post)); ?><span aria-hidden="true">↗</span></a></li>
    <?php } ?>
    </ol></details>
    <div class="column-grid tunique-guide-cards">
    <?php $number = 0; foreach ($posts as $post) { $id = $post->ID; $number++; ?>
    <article class="column-card" id="guide-article-<?php echo (int)$id; ?>"><a href="<?php echo esc_url(get_permalink($id)); ?>">
        <?php if (has_post_thumbnail($id)) { ?>
        <div class="column-card-image<?php echo get_post_meta($id, '_tunique_full_frame', true) ? ' column-image-full-frame' : ''; ?>">
        <?php echo get_the_post_thumbnail($id, 'large', array('loading'=>'lazy','decoding'=>'async','sizes'=>'(max-width: 760px) calc(100vw - 40px), 50vw')); ?>
        </div><?php } ?>
        <div class="column-card-meta"><span><?php echo esc_html(sprintf('READ %02d / %02d', $number, count($posts))); ?></span><time datetime="<?php echo esc_attr(get_the_date('c',$id)); ?>"><?php echo esc_html(get_the_date('Y-m-d',$id)); ?></time></div>
        <h3><?php echo esc_html(get_the_title($id)); ?></h3><p><?php echo esc_html(get_the_excerpt($id)); ?></p>
        <span class="text-link">記事を読む <span aria-hidden="true">↗</span></span>
    </a></article>
    <?php } ?>
    </div></div>
    <?php return ob_get_clean();
}
// Adjust only the existing Bike section heading, without rewriting stored content.
add_filter('the_content',function($content){
    if (!on_columns_page() || !guide_posts()) { return $content; }
    return preg_replace('~(<h2\b[^>]*>)\s*バイクフィッティングコラム\s*(</h2>)~u','$1TUNIQUEのバイクフィッティングを知る$2',$content,1);
},9);

add_filter('the_content',function($content){
    if (is_admin() || is_feed() || !is_singular('post') || !is_main_query() || !in_the_loop() || strpos($content,'class="tunique-series-nav"') !== false) { return $content; }
    $posts = guide_posts(); $ids = array_keys($posts); $position = array_search(get_the_ID(),$ids,true);
    if ($position === false) { return $content; }
    $html='<nav class="tunique-series-nav" aria-label="TUNIQUEのバイクフィッティングを読む順番"><p> TUNIQUEのバイクフィッティングを知る · '.($position+1).' / '.count($ids).'</p><div class="tunique-series-links">';
    if ($position > 0) { $id=$ids[$position-1]; $html.='<a rel="prev" href="'.esc_url(get_permalink($id)).'">← 前の記事<br>'.esc_html(get_the_title($id)).'</a>'; }
    if (isset($ids[$position+1])) { $id=$ids[$position+1]; $html.='<a rel="next" href="'.esc_url(get_permalink($id)).'">次の記事 →<br>'.esc_html(get_the_title($id)).'</a>'; }
    $html.='</div><a href="'.esc_url(home_url('/columns/#tunique-reading-guide')).'">読む順番の一覧に戻る</a></nav>';
    return $content.$html;
},20);

add_action('add_meta_boxes_post',function(){
    add_meta_box('tunique-reading-order','TUNIQUE：読む順番',function($post){
        wp_nonce_field('tunique_guide_order','tunique_guide_nonce');
        echo '<p>「TUNIQUEのバイクフィッティングを知る」に固定表示する場合は、読む順番を入力します。</p><label for="tunique-guide-order">読む順番（0＝固定表示しない）</label><input id="tunique-guide-order" name="tunique_guide_order" type="number" min="0" max="9999" value="'.esc_attr(guide_order($post)).'" style="width:100%"><p>通常の新着記事は0のままで、カテゴリー「コラム」を選択して公開してください。「ライフコラム」の記事は固定欄には入りません。</p>';
    },'post','side');
});
add_action('save_post_post',function($id){
    if (!isset($_POST['tunique_guide_nonce'],$_POST['tunique_guide_order']) || !is_scalar($_POST['tunique_guide_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tunique_guide_nonce'])),'tunique_guide_order') || !current_user_can('edit_post',$id) || wp_is_post_revision($id) || wp_is_post_autosave($id) || !is_scalar($_POST['tunique_guide_order'])) { return; }
    update_post_meta($id,'_tunique_guide_order',min(9999,max(0,(int)$_POST['tunique_guide_order'])));
});
