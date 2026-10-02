<?php
declare(strict_types=1);

/**
 * Ngày thực hiện: 02/10/2026
 * Chức năng: Vô hiệu hóa hoàn toàn hệ thống Comment và Pingback trên toàn bộ website WordPress.
 * Mục đích: Ngăn chặn triệt để bot spam POST trực tiếp vào wp-comments-post.php, REST API và ẩn menu quản trị.
 */

// 1. Chặn request POST trực tiếp vào wp-comments-post.php
add_action('init', static function (): void {
    if (isset($_SERVER['REQUEST_URI']) && str_contains(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])), 'wp-comments-post.php')) {
        wp_die(
            esc_html__('Comments are completely closed on this website.', 'textdomain'),
            esc_html__('Forbidden', 'textdomain'),
            ['response' => 403]
        );
    }
});

// 2. Đóng trạng thái comment & pingback cho tất cả bài viết/trang
add_filter('comments_open', '__return_false', 20);
add_filter('pings_open', '__return_false', 20);
add_filter('comments_array', '__return_empty_array', 20);

// 3. Xóa menu Bình luận trong WP Admin
add_action('admin_menu', static function (): void {
    remove_menu_page('edit-comments.php');
});

// 4. Chặn truy cập trực tiếp vào trang quản lý comment trong Admin
add_action('admin_init', static function (): void {
    global $pagenow;
    if ($pagenow === 'edit-comments.php') {
        wp_safe_redirect(admin_url());
        exit;
    }
    // Xóa metabox comment trong dashboard
    remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal');

    // Xóa hỗ trợ comment trên tất cả post types hiện có
    foreach (get_post_types() as $post_type) {
        if (post_type_supports($post_type, 'comments')) {
            remove_post_type_support($post_type, 'comments');
            remove_post_type_support($post_type, 'trackbacks');
        }
    }
});

// 5. Xóa biểu tượng Comment trên Admin Bar
add_action('admin_bar_menu', static function (\WP_Admin_Bar $wp_admin_bar): void {
    $wp_admin_bar->remove_node('comments');
}, 999);

// 6. Tắt endpoint Comment trong WP REST API
add_filter('rest_endpoints', static function (array $endpoints): array {
    if (isset($endpoints['/wp/v2/comments'])) {
        unset($endpoints['/wp/v2/comments']);
    }
    if (isset($endpoints['/wp/v2/comments/(?P<id>[\d]+)'])) {
        unset($endpoints['/wp/v2/comments/(?P<id>[\d]+)']);
    }
    return $endpoints;
});

// 7. Xóa feed bình luận (Comment RSS Feeds)
add_filter('feed_links_show_comments_feed', '__return_false');
