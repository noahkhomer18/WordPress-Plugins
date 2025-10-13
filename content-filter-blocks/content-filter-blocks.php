<?php
/**
 * Plugin Name: Content Filter Blocks
 * Plugin URI: https://github.com/noahkhomer18/WordPress-Plugins
 * Description: Allow front-end filtering of posts by category, taxonomy, and other criteria without page refresh using AJAX for Query blocks.
 * Version: 1.0.0
 * Author: Noah
 * License: GPL v2 or later
 * Text Domain: content-filter-blocks
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('CFB_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CFB_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('CFB_VERSION', '1.0.0');

class ContentFilterBlocks {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_cfb_filter_posts', array($this, 'filter_posts'));
        add_action('wp_ajax_nopriv_cfb_filter_posts', array($this, 'filter_posts'));
        add_action('wp_ajax_cfb_get_taxonomies', array($this, 'get_taxonomies'));
        add_action('wp_ajax_nopriv_cfb_get_taxonomies', array($this, 'get_taxonomies'));
        add_shortcode('content_filter', array($this, 'render_filter'));
        add_shortcode('filtered_posts', array($this, 'render_posts'));
    }
    
    public function init() {
        // Register block editor assets
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_block_editor_assets'));
        
        // Register custom block
        register_block_type('content-filter-blocks/filter', array(
            'editor_script' => 'cfb-block-editor',
            'editor_style' => 'cfb-block-editor-style',
            'style' => 'cfb-block-style',
            'render_callback' => array($this, 'render_filter_block')
        ));
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script('cfb-frontend', CFB_PLUGIN_URL . 'assets/frontend-script.js', array('jquery'), CFB_VERSION, true);
        wp_enqueue_style('cfb-frontend', CFB_PLUGIN_URL . 'assets/frontend-style.css', array(), CFB_VERSION);
        
        wp_localize_script('cfb-frontend', 'cfb_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('cfb_nonce')
        ));
    }
    
    public function enqueue_block_editor_assets() {
        wp_enqueue_script('cfb-block-editor', CFB_PLUGIN_URL . 'assets/block-editor.js', array('wp-blocks', 'wp-element', 'wp-editor'), CFB_VERSION, true);
        wp_enqueue_style('cfb-block-editor-style', CFB_PLUGIN_URL . 'assets/block-editor.css', array('wp-edit-blocks'), CFB_VERSION);
    }
    
    public function filter_posts() {
        check_ajax_referer('cfb_nonce', 'nonce');
        
        $filters = array(
            'post_type' => sanitize_text_field($_POST['post_type'] ?? 'post'),
            'posts_per_page' => intval($_POST['posts_per_page'] ?? 10),
            'paged' => intval($_POST['paged'] ?? 1),
            'orderby' => sanitize_text_field($_POST['orderby'] ?? 'date'),
            'order' => sanitize_text_field($_POST['order'] ?? 'DESC')
        );
        
        // Handle taxonomy filters
        if (!empty($_POST['taxonomies'])) {
            $taxonomies = array_map('sanitize_text_field', $_POST['taxonomies']);
            foreach ($taxonomies as $taxonomy => $terms) {
                if (!empty($terms)) {
                    $filters['tax_query'][] = array(
                        'taxonomy' => $taxonomy,
                        'field' => 'slug',
                        'terms' => $terms
                    );
                }
            }
        }
        
        // Handle search
        if (!empty($_POST['search'])) {
            $filters['s'] = sanitize_text_field($_POST['search']);
        }
        
        // Handle date filters
        if (!empty($_POST['date_from'])) {
            $filters['date_query']['after'] = sanitize_text_field($_POST['date_from']);
        }
        if (!empty($_POST['date_to'])) {
            $filters['date_query']['before'] = sanitize_text_field($_POST['date_to']);
        }
        
        // Handle meta filters
        if (!empty($_POST['meta_filters'])) {
            $meta_filters = array_map('sanitize_text_field', $_POST['meta_filters']);
            foreach ($meta_filters as $meta_key => $meta_value) {
                if (!empty($meta_value)) {
                    $filters['meta_query'][] = array(
                        'key' => $meta_key,
                        'value' => $meta_value,
                        'compare' => 'LIKE'
                    );
                }
            }
        }
        
        $query = new WP_Query($filters);
        
        $response = array(
            'success' => true,
            'posts' => array(),
            'pagination' => array(),
            'total' => $query->found_posts,
            'max_pages' => $query->max_num_pages
        );
        
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $response['posts'][] = array(
                    'id' => get_the_ID(),
                    'title' => get_the_title(),
                    'excerpt' => get_the_excerpt(),
                    'content' => get_the_content(),
                    'permalink' => get_permalink(),
                    'date' => get_the_date(),
                    'author' => get_the_author(),
                    'thumbnail' => get_the_post_thumbnail_url(get_the_ID(), 'medium'),
                    'categories' => wp_get_post_categories(get_the_ID(), array('fields' => 'names')),
                    'tags' => wp_get_post_tags(get_the_ID(), array('fields' => 'names'))
                );
            }
            wp_reset_postdata();
        }
        
        // Generate pagination
        $response['pagination'] = $this->generate_pagination($query->max_num_pages, intval($_POST['paged'] ?? 1));
        
        wp_send_json($response);
    }
    
    public function get_taxonomies() {
        check_ajax_referer('cfb_nonce', 'nonce');
        
        $post_type = sanitize_text_field($_POST['post_type'] ?? 'post');
        $taxonomies = get_object_taxonomies($post_type, 'objects');
        
        $response = array();
        foreach ($taxonomies as $taxonomy) {
            if ($taxonomy->public) {
                $terms = get_terms(array(
                    'taxonomy' => $taxonomy->name,
                    'hide_empty' => true
                ));
                
                $response[$taxonomy->name] = array(
                    'label' => $taxonomy->label,
                    'terms' => array()
                );
                
                foreach ($terms as $term) {
                    $response[$taxonomy->name]['terms'][] = array(
                        'slug' => $term->slug,
                        'name' => $term->name,
                        'count' => $term->count
                    );
                }
            }
        }
        
        wp_send_json_success($response);
    }
    
    public function render_filter($atts) {
        $atts = shortcode_atts(array(
            'post_type' => 'post',
            'taxonomies' => '',
            'search' => 'true',
            'date' => 'true',
            'order' => 'true',
            'style' => 'default'
        ), $atts);
        
        $taxonomies = !empty($atts['taxonomies']) ? explode(',', $atts['taxonomies']) : array();
        
        ob_start();
        ?>
        <div class="cfb-filter-container" data-post-type="<?php echo esc_attr($atts['post_type']); ?>" data-style="<?php echo esc_attr($atts['style']); ?>">
            <form class="cfb-filter-form">
                <?php if ($atts['search'] === 'true'): ?>
                <div class="cfb-filter-group">
                    <label for="cfb-search">Search</label>
                    <input type="text" id="cfb-search" name="search" placeholder="Search posts...">
                </div>
                <?php endif; ?>
                
                <?php if (!empty($taxonomies)): ?>
                <?php foreach ($taxonomies as $taxonomy): ?>
                <div class="cfb-filter-group">
                    <label for="cfb-<?php echo esc_attr($taxonomy); ?>"><?php echo esc_html(get_taxonomy($taxonomy)->label); ?></label>
                    <select id="cfb-<?php echo esc_attr($taxonomy); ?>" name="taxonomies[<?php echo esc_attr($taxonomy); ?>]">
                        <option value="">All</option>
                        <?php
                        $terms = get_terms(array('taxonomy' => $taxonomy, 'hide_empty' => true));
                        foreach ($terms as $term):
                        ?>
                        <option value="<?php echo esc_attr($term->slug); ?>"><?php echo esc_html($term->name); ?> (<?php echo $term->count; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
                
                <?php if ($atts['date'] === 'true'): ?>
                <div class="cfb-filter-group">
                    <label for="cfb-date-from">Date From</label>
                    <input type="date" id="cfb-date-from" name="date_from">
                </div>
                <div class="cfb-filter-group">
                    <label for="cfb-date-to">Date To</label>
                    <input type="date" id="cfb-date-to" name="date_to">
                </div>
                <?php endif; ?>
                
                <?php if ($atts['order'] === 'true'): ?>
                <div class="cfb-filter-group">
                    <label for="cfb-orderby">Sort By</label>
                    <select id="cfb-orderby" name="orderby">
                        <option value="date">Date</option>
                        <option value="title">Title</option>
                        <option value="author">Author</option>
                        <option value="comment_count">Comments</option>
                        <option value="rand">Random</option>
                    </select>
                </div>
                <div class="cfb-filter-group">
                    <label for="cfb-order">Order</label>
                    <select id="cfb-order" name="order">
                        <option value="DESC">Newest First</option>
                        <option value="ASC">Oldest First</option>
                    </select>
                </div>
                <?php endif; ?>
                
                <div class="cfb-filter-actions">
                    <button type="submit" class="cfb-filter-btn">Filter</button>
                    <button type="button" class="cfb-reset-btn">Reset</button>
                </div>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function render_posts($atts) {
        $atts = shortcode_atts(array(
            'post_type' => 'post',
            'posts_per_page' => 10,
            'template' => 'default'
        ), $atts);
        
        ob_start();
        ?>
        <div class="cfb-posts-container" data-post-type="<?php echo esc_attr($atts['post_type']); ?>" data-posts-per-page="<?php echo esc_attr($atts['posts_per_page']); ?>" data-template="<?php echo esc_attr($atts['template']); ?>">
            <div class="cfb-posts-loading" style="display: none;">
                <div class="cfb-spinner"></div>
                <p>Loading posts...</p>
            </div>
            <div class="cfb-posts-content">
                <!-- Posts will be loaded here via AJAX -->
            </div>
            <div class="cfb-pagination">
                <!-- Pagination will be loaded here -->
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function render_filter_block($attributes) {
        $post_type = $attributes['postType'] ?? 'post';
        $taxonomies = $attributes['taxonomies'] ?? array();
        $show_search = $attributes['showSearch'] ?? true;
        $show_date = $attributes['showDate'] ?? true;
        $show_order = $attributes['showOrder'] ?? true;
        $style = $attributes['style'] ?? 'default';
        
        $taxonomy_list = implode(',', $taxonomies);
        
        return $this->render_filter(array(
            'post_type' => $post_type,
            'taxonomies' => $taxonomy_list,
            'search' => $show_search ? 'true' : 'false',
            'date' => $show_date ? 'true' : 'false',
            'order' => $show_order ? 'true' : 'false',
            'style' => $style
        ));
    }
    
    private function generate_pagination($max_pages, $current_page) {
        if ($max_pages <= 1) {
            return '';
        }
        
        $pagination = '<div class="cfb-pagination">';
        
        // Previous button
        if ($current_page > 1) {
            $pagination .= '<button class="cfb-page-btn" data-page="' . ($current_page - 1) . '">← Previous</button>';
        }
        
        // Page numbers
        $start = max(1, $current_page - 2);
        $end = min($max_pages, $current_page + 2);
        
        if ($start > 1) {
            $pagination .= '<button class="cfb-page-btn" data-page="1">1</button>';
            if ($start > 2) {
                $pagination .= '<span class="cfb-page-dots">...</span>';
            }
        }
        
        for ($i = $start; $i <= $end; $i++) {
            $active = ($i == $current_page) ? ' active' : '';
            $pagination .= '<button class="cfb-page-btn' . $active . '" data-page="' . $i . '">' . $i . '</button>';
        }
        
        if ($end < $max_pages) {
            if ($end < $max_pages - 1) {
                $pagination .= '<span class="cfb-page-dots">...</span>';
            }
            $pagination .= '<button class="cfb-page-btn" data-page="' . $max_pages . '">' . $max_pages . '</button>';
        }
        
        // Next button
        if ($current_page < $max_pages) {
            $pagination .= '<button class="cfb-page-btn" data-page="' . ($current_page + 1) . '">Next →</button>';
        }
        
        $pagination .= '</div>';
        
        return $pagination;
    }
}

// Initialize the plugin
new ContentFilterBlocks();
