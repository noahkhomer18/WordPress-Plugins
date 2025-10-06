<?php
/**
 * Plugin Name: Frontend Filters
 * Plugin URI: https://github.com/yourusername/wordpress-plugins
 * Description: Lightweight post filtering on the frontend without full page reloads. Create content filtering of posts in a query block with AJAX-powered filtering.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: frontend-filters
 * Domain Path: /languages
 * 
 * Based on Reddit request: "I would really like a feature that creates content filtering of posts in a query block … Preferably without having to refresh the page."
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('FF_PLUGIN_URL', plugin_dir_url(__FILE__));
define('FF_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('FF_VERSION', '1.0.0');

/**
 * Main Frontend Filters Plugin Class
 */
class FrontendFilters {
    
    private $filter_instances = array();
    private $default_settings = array(
        'post_type' => 'post',
        'posts_per_page' => 10,
        'orderby' => 'date',
        'order' => 'DESC',
        'show_pagination' => true,
        'show_filters' => true,
        'filter_animation' => 'fade',
        'loading_text' => 'Loading...',
        'no_results_text' => 'No posts found.',
        'ajax_timeout' => 30000
    );
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_ff_filter_posts', array($this, 'ajax_filter_posts'));
        add_action('wp_ajax_nopriv_ff_filter_posts', array($this, 'ajax_filter_posts'));
        add_action('wp_ajax_ff_get_filter_options', array($this, 'ajax_get_filter_options'));
        add_action('wp_ajax_nopriv_ff_get_filter_options', array($this, 'ajax_get_filter_options'));
        
        // Shortcode support
        add_shortcode('frontend_filters', array($this, 'shortcode_frontend_filters'));
        add_shortcode('ff_filter', array($this, 'shortcode_filter'));
        
        // Gutenberg block support
        add_action('init', array($this, 'register_gutenberg_blocks'));
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('frontend-filters', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Enqueue scripts and styles
     */
    public function enqueue_scripts() {
        wp_enqueue_style('ff-frontend-style', FF_PLUGIN_URL . 'assets/frontend-style.css', array(), FF_VERSION);
        wp_enqueue_script('ff-frontend-script', FF_PLUGIN_URL . 'assets/frontend-script.js', array('jquery'), FF_VERSION, true);
        
        wp_localize_script('ff-frontend-script', 'ff_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ff_nonce'),
            'strings' => array(
                'loading' => __('Loading...', 'frontend-filters'),
                'no_results' => __('No posts found.', 'frontend-filters'),
                'error' => __('An error occurred. Please try again.', 'frontend-filters'),
                'clear_filters' => __('Clear Filters', 'frontend-filters'),
                'apply_filters' => __('Apply Filters', 'frontend-filters'),
                'show_more' => __('Show More', 'frontend-filters'),
                'show_less' => __('Show Less', 'frontend-filters')
            )
        ));
    }
    
    /**
     * Register Gutenberg blocks
     */
    public function register_gutenberg_blocks() {
        if (!function_exists('register_block_type')) {
            return;
        }
        
        register_block_type('frontend-filters/filter', array(
            'editor_script' => 'ff-gutenberg-script',
            'editor_style' => 'ff-gutenberg-style',
            'style' => 'ff-frontend-style',
            'script' => 'ff-frontend-script',
            'render_callback' => array($this, 'render_gutenberg_block')
        ));
    }
    
    /**
     * Render Gutenberg block
     */
    public function render_gutenberg_block($attributes) {
        $settings = wp_parse_args($attributes, $this->default_settings);
        return $this->render_filter($settings);
    }
    
    /**
     * Shortcode for frontend filters
     */
    public function shortcode_frontend_filters($atts) {
        $atts = shortcode_atts($this->default_settings, $atts);
        return $this->render_filter($atts);
    }
    
    /**
     * Shortcode for individual filter
     */
    public function shortcode_filter($atts) {
        $atts = shortcode_atts(array(
            'type' => 'category',
            'label' => '',
            'placeholder' => '',
            'multiple' => false,
            'show_count' => true,
            'orderby' => 'name',
            'order' => 'ASC'
        ), $atts);
        
        return $this->render_filter_control($atts);
    }
    
    /**
     * Render filter
     */
    public function render_filter($settings) {
        $instance_id = 'ff_' . uniqid();
        $this->filter_instances[$instance_id] = $settings;
        
        ob_start();
        ?>
        <div class="ff-filter-container" data-instance-id="<?php echo esc_attr($instance_id); ?>">
            <?php if ($settings['show_filters']): ?>
                <div class="ff-filter-controls">
                    <?php $this->render_filter_controls($instance_id, $settings); ?>
                </div>
            <?php endif; ?>
            
            <div class="ff-filter-results">
                <div class="ff-loading" style="display: none;">
                    <div class="ff-spinner"></div>
                    <span><?php echo esc_html($settings['loading_text']); ?></span>
                </div>
                
                <div class="ff-posts-container">
                    <!-- Posts will be loaded here via AJAX -->
                </div>
                
                <?php if ($settings['show_pagination']): ?>
                    <div class="ff-pagination">
                        <!-- Pagination will be loaded here via AJAX -->
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render filter controls
     */
    private function render_filter_controls($instance_id, $settings) {
        $post_type = $settings['post_type'];
        
        // Category filter
        if (taxonomy_exists('category')) {
            $this->render_taxonomy_filter($instance_id, 'category', __('Categories', 'frontend-filters'), $settings);
        }
        
        // Tag filter
        if (taxonomy_exists('post_tag')) {
            $this->render_taxonomy_filter($instance_id, 'post_tag', __('Tags', 'frontend-filters'), $settings);
        }
        
        // Custom taxonomies
        $taxonomies = get_object_taxonomies($post_type, 'objects');
        foreach ($taxonomies as $taxonomy) {
            if ($taxonomy->name !== 'category' && $taxonomy->name !== 'post_tag') {
                $this->render_taxonomy_filter($instance_id, $taxonomy->name, $taxonomy->label, $settings);
            }
        }
        
        // Date filter
        $this->render_date_filter($instance_id, $settings);
        
        // Search filter
        $this->render_search_filter($instance_id, $settings);
        
        // Sort filter
        $this->render_sort_filter($instance_id, $settings);
        
        // Clear filters button
        echo '<button type="button" class="ff-clear-filters">' . __('Clear Filters', 'frontend-filters') . '</button>';
    }
    
    /**
     * Render taxonomy filter
     */
    private function render_taxonomy_filter($instance_id, $taxonomy, $label, $settings) {
        $terms = get_terms(array(
            'taxonomy' => $taxonomy,
            'hide_empty' => true,
            'orderby' => 'name',
            'order' => 'ASC'
        ));
        
        if (empty($terms) || is_wp_error($terms)) {
            return;
        }
        
        echo '<div class="ff-filter-group">';
        echo '<label for="ff_' . $taxonomy . '_' . $instance_id . '">' . esc_html($label) . '</label>';
        echo '<select id="ff_' . $taxonomy . '_' . $instance_id . '" class="ff-filter-select" data-filter="' . $taxonomy . '">';
        echo '<option value="">' . sprintf(__('All %s', 'frontend-filters'), $label) . '</option>';
        
        foreach ($terms as $term) {
            echo '<option value="' . esc_attr($term->slug) . '">' . esc_html($term->name);
            if ($settings['show_count']) {
                echo ' (' . $term->count . ')';
            }
            echo '</option>';
        }
        
        echo '</select>';
        echo '</div>';
    }
    
    /**
     * Render date filter
     */
    private function render_date_filter($instance_id, $settings) {
        echo '<div class="ff-filter-group">';
        echo '<label for="ff_date_' . $instance_id . '">' . __('Date', 'frontend-filters') . '</label>';
        echo '<select id="ff_date_' . $instance_id . '" class="ff-filter-select" data-filter="date">';
        echo '<option value="">' . __('All Dates', 'frontend-filters') . '</option>';
        echo '<option value="today">' . __('Today', 'frontend-filters') . '</option>';
        echo '<option value="yesterday">' . __('Yesterday', 'frontend-filters') . '</option>';
        echo '<option value="this_week">' . __('This Week', 'frontend-filters') . '</option>';
        echo '<option value="last_week">' . __('Last Week', 'frontend-filters') . '</option>';
        echo '<option value="this_month">' . __('This Month', 'frontend-filters') . '</option>';
        echo '<option value="last_month">' . __('Last Month', 'frontend-filters') . '</option>';
        echo '<option value="this_year">' . __('This Year', 'frontend-filters') . '</option>';
        echo '<option value="last_year">' . __('Last Year', 'frontend-filters') . '</option>';
        echo '</select>';
        echo '</div>';
    }
    
    /**
     * Render search filter
     */
    private function render_search_filter($instance_id, $settings) {
        echo '<div class="ff-filter-group">';
        echo '<label for="ff_search_' . $instance_id . '">' . __('Search', 'frontend-filters') . '</label>';
        echo '<input type="text" id="ff_search_' . $instance_id . '" class="ff-filter-input" data-filter="search" placeholder="' . __('Search posts...', 'frontend-filters') . '">';
        echo '</div>';
    }
    
    /**
     * Render sort filter
     */
    private function render_sort_filter($instance_id, $settings) {
        echo '<div class="ff-filter-group">';
        echo '<label for="ff_sort_' . $instance_id . '">' . __('Sort By', 'frontend-filters') . '</label>';
        echo '<select id="ff_sort_' . $instance_id . '" class="ff-filter-select" data-filter="sort">';
        echo '<option value="date_desc">' . __('Newest First', 'frontend-filters') . '</option>';
        echo '<option value="date_asc">' . __('Oldest First', 'frontend-filters') . '</option>';
        echo '<option value="title_asc">' . __('Title A-Z', 'frontend-filters') . '</option>';
        echo '<option value="title_desc">' . __('Title Z-A', 'frontend-filters') . '</option>';
        echo '<option value="comment_count_desc">' . __('Most Comments', 'frontend-filters') . '</option>';
        echo '<option value="comment_count_asc">' . __('Least Comments', 'frontend-filters') . '</option>';
        echo '</select>';
        echo '</div>';
    }
    
    /**
     * AJAX handler for filtering posts
     */
    public function ajax_filter_posts() {
        check_ajax_referer('ff_nonce', 'nonce');
        
        $instance_id = sanitize_text_field($_POST['instance_id']);
        $filters = $_POST['filters'] ?? array();
        $page = intval($_POST['page']) ?: 1;
        
        if (!isset($this->filter_instances[$instance_id])) {
            wp_send_json_error(__('Invalid filter instance.', 'frontend-filters'));
        }
        
        $settings = $this->filter_instances[$instance_id];
        $query_args = $this->build_query_args($settings, $filters, $page);
        
        $query = new WP_Query($query_args);
        
        if ($query->have_posts()) {
            $posts_html = $this->render_posts($query->posts, $settings);
            $pagination_html = $this->render_pagination($query, $page, $instance_id);
            
            wp_send_json_success(array(
                'posts_html' => $posts_html,
                'pagination_html' => $pagination_html,
                'total_posts' => $query->found_posts,
                'current_page' => $page,
                'max_pages' => $query->max_num_pages
            ));
        } else {
            wp_send_json_success(array(
                'posts_html' => '<div class="ff-no-results">' . esc_html($settings['no_results_text']) . '</div>',
                'pagination_html' => '',
                'total_posts' => 0,
                'current_page' => $page,
                'max_pages' => 0
            ));
        }
    }
    
    /**
     * AJAX handler for getting filter options
     */
    public function ajax_get_filter_options() {
        check_ajax_referer('ff_nonce', 'nonce');
        
        $taxonomy = sanitize_text_field($_POST['taxonomy']);
        $terms = get_terms(array(
            'taxonomy' => $taxonomy,
            'hide_empty' => true,
            'orderby' => 'name',
            'order' => 'ASC'
        ));
        
        if (empty($terms) || is_wp_error($terms)) {
            wp_send_json_success(array('options' => array()));
        }
        
        $options = array();
        foreach ($terms as $term) {
            $options[] = array(
                'value' => $term->slug,
                'label' => $term->name,
                'count' => $term->count
            );
        }
        
        wp_send_json_success(array('options' => $options));
    }
    
    /**
     * Build query arguments
     */
    private function build_query_args($settings, $filters, $page) {
        $args = array(
            'post_type' => $settings['post_type'],
            'posts_per_page' => $settings['posts_per_page'],
            'paged' => $page,
            'post_status' => 'publish'
        );
        
        // Handle taxonomy filters
        $tax_query = array();
        foreach ($filters as $filter => $value) {
            if (empty($value)) continue;
            
            if (taxonomy_exists($filter)) {
                $tax_query[] = array(
                    'taxonomy' => $filter,
                    'field' => 'slug',
                    'terms' => $value
                );
            }
        }
        
        if (!empty($tax_query)) {
            $args['tax_query'] = $tax_query;
        }
        
        // Handle search
        if (!empty($filters['search'])) {
            $args['s'] = sanitize_text_field($filters['search']);
        }
        
        // Handle date filter
        if (!empty($filters['date'])) {
            $date_query = $this->build_date_query($filters['date']);
            if ($date_query) {
                $args['date_query'] = $date_query;
            }
        }
        
        // Handle sort
        if (!empty($filters['sort'])) {
            $sort_parts = explode('_', $filters['sort']);
            if (count($sort_parts) === 2) {
                $args['orderby'] = $sort_parts[0];
                $args['order'] = strtoupper($sort_parts[1]);
            }
        } else {
            $args['orderby'] = $settings['orderby'];
            $args['order'] = $settings['order'];
        }
        
        return $args;
    }
    
    /**
     * Build date query
     */
    private function build_date_query($date_filter) {
        $date_query = array();
        
        switch ($date_filter) {
            case 'today':
                $date_query = array(
                    'after' => 'today',
                    'inclusive' => true
                );
                break;
                
            case 'yesterday':
                $date_query = array(
                    'after' => 'yesterday',
                    'before' => 'today',
                    'inclusive' => true
                );
                break;
                
            case 'this_week':
                $date_query = array(
                    'after' => '1 week ago',
                    'inclusive' => true
                );
                break;
                
            case 'last_week':
                $date_query = array(
                    'after' => '2 weeks ago',
                    'before' => '1 week ago',
                    'inclusive' => true
                );
                break;
                
            case 'this_month':
                $date_query = array(
                    'after' => '1 month ago',
                    'inclusive' => true
                );
                break;
                
            case 'last_month':
                $date_query = array(
                    'after' => '2 months ago',
                    'before' => '1 month ago',
                    'inclusive' => true
                );
                break;
                
            case 'this_year':
                $date_query = array(
                    'after' => '1 year ago',
                    'inclusive' => true
                );
                break;
                
            case 'last_year':
                $date_query = array(
                    'after' => '2 years ago',
                    'before' => '1 year ago',
                    'inclusive' => true
                );
                break;
        }
        
        return $date_query;
    }
    
    /**
     * Render posts
     */
    private function render_posts($posts, $settings) {
        ob_start();
        
        foreach ($posts as $post) {
            setup_postdata($post);
            ?>
            <article class="ff-post-item">
                <div class="ff-post-content">
                    <h3 class="ff-post-title">
                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                    </h3>
                    
                    <div class="ff-post-meta">
                        <span class="ff-post-date"><?php echo get_the_date(); ?></span>
                        <?php if (has_category()): ?>
                            <span class="ff-post-categories">
                                <?php the_category(', '); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="ff-post-excerpt">
                        <?php the_excerpt(); ?>
                    </div>
                    
                    <div class="ff-post-footer">
                        <a href="<?php the_permalink(); ?>" class="ff-read-more">
                            <?php _e('Read More', 'frontend-filters'); ?>
                        </a>
                    </div>
                </div>
            </article>
            <?php
        }
        
        wp_reset_postdata();
        return ob_get_clean();
    }
    
    /**
     * Render pagination
     */
    private function render_pagination($query, $current_page, $instance_id) {
        if ($query->max_num_pages <= 1) {
            return '';
        }
        
        ob_start();
        ?>
        <div class="ff-pagination">
            <?php if ($current_page > 1): ?>
                <button type="button" class="ff-pagination-btn" data-page="<?php echo $current_page - 1; ?>">
                    <?php _e('Previous', 'frontend-filters'); ?>
                </button>
            <?php endif; ?>
            
            <span class="ff-pagination-info">
                <?php printf(__('Page %d of %d', 'frontend-filters'), $current_page, $query->max_num_pages); ?>
            </span>
            
            <?php if ($current_page < $query->max_num_pages): ?>
                <button type="button" class="ff-pagination-btn" data-page="<?php echo $current_page + 1; ?>">
                    <?php _e('Next', 'frontend-filters'); ?>
                </button>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Initialize the plugin
new FrontendFilters();
