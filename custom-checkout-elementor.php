<?php
/**
 * Plugin Name: Custom Checkout Widget for Elementor
 * Description: A custom Elementor widget for WooCommerce checkout with Bengali language support, multiple products, and custom checkout page override
 * Plugin URI: https://yourwebsite.com
 * Version: 1.2.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * Text Domain: custom-checkout-elementor
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.3
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * Elementor tested up to: 3.15
 * Elementor Pro tested up to: 3.15
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('CUSTOM_CHECKOUT_ELEMENTOR_VERSION', '1.2.0');
define('CUSTOM_CHECKOUT_ELEMENTOR_FILE', __FILE__);
define('CUSTOM_CHECKOUT_ELEMENTOR_PATH', plugin_dir_path(__FILE__));
define('CUSTOM_CHECKOUT_ELEMENTOR_URL', plugin_dir_url(__FILE__));

/**
 * Main Plugin Class
 */
final class Custom_Checkout_Elementor {

    /**
     * Plugin instance
     */
    private static $_instance = null;

    /**
     * Get plugin instance
     */
    public static function instance() {
        if (is_null(self::$_instance)) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        add_action('init', [$this, 'i18n']);
        add_action('plugins_loaded', [$this, 'init_plugin']);
    }

    /**
     * Load text domain
     */
    public function i18n() {
        load_plugin_textdomain('custom-checkout-elementor', false, dirname(plugin_basename(__FILE__)) . '/languages/');
    }

    /**
     * Initialize plugin
     */
    public function init_plugin() {
        // Check if Elementor and WooCommerce are installed and activated
        if (!did_action('elementor/loaded')) {
            add_action('admin_notices', [$this, 'admin_notice_missing_main_plugin']);
            return;
        }

        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', [$this, 'admin_notice_missing_woocommerce']);
            return;
        }

        // Check for required Elementor version
        if (!version_compare(ELEMENTOR_VERSION, '3.0.0', '>=')) {
            add_action('admin_notices', [$this, 'admin_notice_minimum_elementor_version']);
            return;
        }

        // Check for required PHP version
        if (version_compare(PHP_VERSION, '7.4', '<')) {
            add_action('admin_notices', [$this, 'admin_notice_minimum_php_version']);
            return;
        }

        // Add plugin actions
        add_action('elementor/init', [$this, 'elementor_init']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('wp_ajax_process_elementor_checkout', [$this, 'handle_checkout']);
        add_action('wp_ajax_nopriv_process_elementor_checkout', [$this, 'handle_checkout']);
        
        // Add cart management AJAX handlers
        add_action('wp_ajax_get_cart_products', [$this, 'get_cart_products']);
        add_action('wp_ajax_nopriv_get_cart_products', [$this, 'get_cart_products']);
        add_action('wp_ajax_remove_cart_item', [$this, 'remove_cart_item']);
        add_action('wp_ajax_nopriv_remove_cart_item', [$this, 'remove_cart_item']);
        add_action('wp_ajax_update_cart_item_quantity', [$this, 'update_cart_item_quantity']);
        add_action('wp_ajax_nopriv_update_cart_item_quantity', [$this, 'update_cart_item_quantity']);
        
        // Add custom checkout page functionality
        add_action('add_meta_boxes', [$this, 'add_checkout_meta_box']);
        add_action('save_post', [$this, 'save_checkout_meta_box']);
        add_action('template_redirect', [$this, 'override_checkout_page']);
        add_filter('woocommerce_get_checkout_url', [$this, 'get_custom_checkout_url']);
        
        // Add plugin activation/deactivation hooks
        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);
    }

    /**
     * Add meta box for checkout page selection
     */
    public function add_checkout_meta_box() {
        add_meta_box(
            'custom_checkout_page_meta',
            __('Product Checkout Page', 'custom-checkout-elementor'),
            [$this, 'checkout_meta_box_callback'],
            'page',
            'side',
            'high'
        );
    }

    /**
     * Meta box callback
     */
    public function checkout_meta_box_callback($post) {
        // Add nonce for security
        wp_nonce_field('custom_checkout_meta_box', 'custom_checkout_meta_box_nonce');
        
        // Get current value
        $is_checkout_page = get_post_meta($post->ID, '_is_custom_checkout_page', true);
        
        // Check if there's already another checkout page
        $existing_checkout_page = $this->get_custom_checkout_page_id();
        $is_current_checkout = ($existing_checkout_page == $post->ID);
        
        ?>
        <div style="padding: 10px 0;">
            <label for="is_custom_checkout_page" style="display: flex; align-items: center; gap: 8px;">
                <input type="checkbox" 
                       id="is_custom_checkout_page" 
                       name="is_custom_checkout_page" 
                       value="1" 
                       <?php checked($is_checkout_page, '1'); ?>
                       <?php echo ($existing_checkout_page && !$is_current_checkout) ? 'disabled' : ''; ?>>
                <span><?php _e('Set as Product Checkout Page', 'custom-checkout-elementor'); ?></span>
            </label>
            
            <?php if ($is_checkout_page == '1') : ?>
                <div style="background: #d4edda; padding: 8px; border-radius: 4px; margin-top: 8px; border-left: 3px solid #28a745;">
                    <small style="color: #155724;">
                        <strong><?php _e('Active:', 'custom-checkout-elementor'); ?></strong> 
                        <?php _e('This page is set as the custom checkout page.', 'custom-checkout-elementor'); ?>
                    </small>
                </div>
            <?php endif; ?>
            
            <?php if ($existing_checkout_page && !$is_current_checkout) : ?>
                <div style="background: #f8d7da; padding: 8px; border-radius: 4px; margin-top: 8px; border-left: 3px solid #dc3545;">
                    <small style="color: #721c24;">
                        <?php 
                        printf(
                            __('Note: Page "%s" is already set as the checkout page. Only one checkout page can be active at a time.', 'custom-checkout-elementor'),
                            get_the_title($existing_checkout_page)
                        ); 
                        ?>
                    </small>
                </div>
            <?php endif; ?>
            
            <div style="background: #e2e3e5; padding: 8px; border-radius: 4px; margin-top: 8px; border-left: 3px solid #6c757d;">
                <small style="color: #383d41;">
                    <?php _e('When enabled, this page will override WooCommerce default checkout. Use Elementor to design the checkout form with the Custom Checkout Widget.', 'custom-checkout-elementor'); ?>
                </small>
            </div>
        </div>
        <?php
    }

    /**
     * Save meta box data
     */
    public function save_checkout_meta_box($post_id) {
        // Check if nonce is valid
        if (!isset($_POST['custom_checkout_meta_box_nonce']) || 
            !wp_verify_nonce($_POST['custom_checkout_meta_box_nonce'], 'custom_checkout_meta_box')) {
            return;
        }

        // Check if user has permission to edit the post
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Don't save on autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check if this is a page
        if (get_post_type($post_id) !== 'page') {
            return;
        }

        $is_checkout_page = isset($_POST['is_custom_checkout_page']) ? '1' : '0';
        
        if ($is_checkout_page == '1') {
            // Remove the custom checkout flag from all other pages
            $this->clear_other_checkout_pages($post_id);
            
            // Set this page as the checkout page
            update_post_meta($post_id, '_is_custom_checkout_page', '1');
            
            // Log the change
            error_log("Custom Checkout: Page ID {$post_id} set as custom checkout page");
            
        } else {
            // Remove the flag from this page
            delete_post_meta($post_id, '_is_custom_checkout_page');
            
            // Log the change
            error_log("Custom Checkout: Page ID {$post_id} removed as custom checkout page");
        }
    }

    /**
     * Clear checkout page flag from other pages
     */
    private function clear_other_checkout_pages($current_page_id) {
        global $wpdb;
        
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->postmeta} 
             WHERE meta_key = '_is_custom_checkout_page' 
             AND post_id != %d",
            $current_page_id
        ));
    }

    /**
     * Get custom checkout page ID
     */
    public function get_custom_checkout_page_id() {
        global $wpdb;
        
        $page_id = $wpdb->get_var(
            "SELECT post_id 
             FROM {$wpdb->postmeta} 
             WHERE meta_key = '_is_custom_checkout_page' 
             AND meta_value = '1' 
             LIMIT 1"
        );
        
        // Verify the page exists and is published
        if ($page_id && get_post_status($page_id) === 'publish') {
            return intval($page_id);
        }
        
        return false;
    }

    /**
     * Override WooCommerce checkout URL
     */
    public function get_custom_checkout_url($checkout_url) {
        $custom_checkout_page_id = $this->get_custom_checkout_page_id();
        
        if ($custom_checkout_page_id) {
            $custom_url = get_permalink($custom_checkout_page_id);
            if ($custom_url) {
                return $custom_url;
            }
        }
        
        return $checkout_url;
    }

    /**
     * Handle checkout page redirect
     */
    public function override_checkout_page() {
        // Don't override in admin or during AJAX requests
        if (is_admin() || wp_doing_ajax()) {
            return;
        }
        
        // Check if we're on the default WooCommerce checkout page
        if (is_wc_endpoint_url('checkout') || is_checkout()) {
            $custom_checkout_page_id = $this->get_custom_checkout_page_id();
            
            if ($custom_checkout_page_id) {
                $custom_checkout_url = get_permalink($custom_checkout_page_id);
                
                if ($custom_checkout_url && !is_page($custom_checkout_page_id)) {
                    // Preserve query parameters
                    $query_string = $_SERVER['QUERY_STRING'] ?? '';
                    if ($query_string) {
                        $custom_checkout_url .= '?' . $query_string;
                    }
                    
                    wp_redirect($custom_checkout_url, 301);
                    exit;
                }
            }
        }
        
        // If we're on a custom checkout page, make sure WooCommerce thinks it's a checkout
        if (is_page()) {
            global $post;
            if ($post && get_post_meta($post->ID, '_is_custom_checkout_page', true) == '1') {
                // Set global to indicate this is a checkout page
                global $woocommerce;
                if ($woocommerce && $woocommerce->cart) {
                    // Initialize checkout object
                    WC()->checkout();
                }
                
                // Add body class for styling
                add_filter('body_class', function($classes) {
                    $classes[] = 'woocommerce-checkout';
                    $classes[] = 'custom-checkout-page';
                    return $classes;
                });
                
                // Enqueue WooCommerce checkout scripts
                add_action('wp_enqueue_scripts', function() {
                    wp_enqueue_script('woocommerce');
                    wp_enqueue_script('wc-checkout');
                    wp_enqueue_style('woocommerce-general');
                    wp_enqueue_style('woocommerce-layout');
                    wp_enqueue_style('woocommerce-smallscreen');
                }, 15);
            }
        }
    }

    /**
     * Initialize Elementor integration
     */
    public function elementor_init() {
        // Add new category
        \Elementor\Plugin::$instance->elements_manager->add_category(
            'custom-checkout',
            [
                'title' => __('Custom Checkout', 'custom-checkout-elementor'),
                'icon' => 'fa fa-shopping-cart',
            ]
        );

        // Register widget
        add_action('elementor/widgets/widgets_registered', [$this, 'register_widgets']);
    }

    /**
     * Register widgets
     */
    public function register_widgets() {
        require_once CUSTOM_CHECKOUT_ELEMENTOR_PATH . 'widgets/custom-checkout-widget.php';
        \Elementor\Plugin::instance()->widgets_manager->register_widget_type(new \Custom_Checkout_Widget());
    }

    /**
     * Enqueue scripts and styles
     */
    public function enqueue_scripts() {
        wp_enqueue_script(
            'custom-checkout-elementor',
            CUSTOM_CHECKOUT_ELEMENTOR_URL . 'assets/js/custom-checkout.js',
            ['jquery'],
            CUSTOM_CHECKOUT_ELEMENTOR_VERSION,
            true
        );

        wp_enqueue_style(
            'custom-checkout-elementor',
            CUSTOM_CHECKOUT_ELEMENTOR_URL . 'assets/css/custom-checkout.css',
            [],
            CUSTOM_CHECKOUT_ELEMENTOR_VERSION
        );

        // Localize script
        wp_localize_script('custom-checkout-elementor', 'customCheckoutAjax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('custom_checkout_nonce'),
            'currency_symbol' => get_woocommerce_currency_symbol(),
            'debug' => defined('WP_DEBUG') && WP_DEBUG,
            'is_custom_checkout_page' => $this->is_custom_checkout_page(),
        ]);
    }

    /**
     * Check if current page is custom checkout page
     */
    public function is_custom_checkout_page() {
        if (is_page()) {
            global $post;
            if ($post) {
                return get_post_meta($post->ID, '_is_custom_checkout_page', true) == '1';
            }
        }
        return false;
    }

    /**
     * Get cart products via AJAX
     */
    public function get_cart_products() {
        try {
            // Verify nonce
            if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'custom_checkout_nonce')) {
                wp_send_json_error(['message' => __('Security check failed', 'custom-checkout-elementor')]);
                return;
            }

            if (!class_exists('WooCommerce') || !WC()->cart) {
                wp_send_json_error(['message' => __('WooCommerce cart not available', 'custom-checkout-elementor')]);
                return;
            }

            $cart_items = [];
            $cart = WC()->cart;

            if (!$cart->is_empty()) {
                foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
                    $product = $cart_item['data'];
                    $product_id = $cart_item['product_id'];
                    
                    if ($product && $product->exists()) {
                        $image = wp_get_attachment_image_src($product->get_image_id(), 'thumbnail');
                        $image_url = $image ? $image[0] : wc_placeholder_img_src();
                        
                        $cart_items[] = [
                            'cart_key' => $cart_item_key,
                            'id' => $product_id,
                            'name' => $product->get_name(),
                            'price' => (float) $product->get_price(),
                            'quantity' => $cart_item['quantity'],
                            'line_total' => (float) $cart_item['line_total'],
                            'image' => $image_url,
                            'type' => 'cart'
                        ];
                    }
                }
            }

            wp_send_json_success([
                'cart_items' => $cart_items,
                'cart_total' => $cart->get_cart_contents_total(),
                'cart_count' => $cart->get_cart_contents_count()
            ]);

        } catch (Exception $e) {
            error_log('Custom Checkout: Error getting cart products: ' . $e->getMessage());
            wp_send_json_error(['message' => __('Failed to load cart products', 'custom-checkout-elementor')]);
        }
    }

    /**
     * Remove cart item via AJAX
     */
    public function remove_cart_item() {
        try {
            // Verify nonce
            if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'custom_checkout_nonce')) {
                wp_send_json_error(['message' => __('Security check failed', 'custom-checkout-elementor')]);
                return;
            }

            if (!isset($_POST['cart_key'])) {
                wp_send_json_error(['message' => __('Cart key is required', 'custom-checkout-elementor')]);
                return;
            }

            $cart_key = sanitize_text_field($_POST['cart_key']);

            if (!class_exists('WooCommerce') || !WC()->cart) {
                wp_send_json_error(['message' => __('WooCommerce cart not available', 'custom-checkout-elementor')]);
                return;
            }

            $cart = WC()->cart;
            
            if ($cart->remove_cart_item($cart_key)) {
                wp_send_json_success([
                    'message' => __('Item removed from cart', 'custom-checkout-elementor'),
                    'cart_total' => $cart->get_cart_contents_total(),
                    'cart_count' => $cart->get_cart_contents_count()
                ]);
            } else {
                wp_send_json_error(['message' => __('Failed to remove item from cart', 'custom-checkout-elementor')]);
            }

        } catch (Exception $e) {
            error_log('Custom Checkout: Error removing cart item: ' . $e->getMessage());
            wp_send_json_error(['message' => __('Failed to remove item from cart', 'custom-checkout-elementor')]);
        }
    }

    /**
     * Update cart item quantity via AJAX
     */
    public function update_cart_item_quantity() {
        try {
            // Verify nonce
            if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'custom_checkout_nonce')) {
                wp_send_json_error(['message' => __('Security check failed', 'custom-checkout-elementor')]);
                return;
            }

            if (!isset($_POST['cart_key']) || !isset($_POST['quantity'])) {
                wp_send_json_error(['message' => __('Cart key and quantity are required', 'custom-checkout-elementor')]);
                return;
            }

            $cart_key = sanitize_text_field($_POST['cart_key']);
            $quantity = intval($_POST['quantity']);

            if ($quantity < 1) {
                wp_send_json_error(['message' => __('Quantity must be at least 1', 'custom-checkout-elementor')]);
                return;
            }

            if (!class_exists('WooCommerce') || !WC()->cart) {
                wp_send_json_error(['message' => __('WooCommerce cart not available', 'custom-checkout-elementor')]);
                return;
            }

            $cart = WC()->cart;
            
            if ($cart->set_quantity($cart_key, $quantity)) {
                // Get updated cart item
                $cart_contents = $cart->get_cart();
                $updated_item = isset($cart_contents[$cart_key]) ? $cart_contents[$cart_key] : null;
                
                wp_send_json_success([
                    'message' => __('Quantity updated', 'custom-checkout-elementor'),
                    'cart_total' => $cart->get_cart_contents_total(),
                    'cart_count' => $cart->get_cart_contents_count(),
                    'line_total' => $updated_item ? $updated_item['line_total'] : 0
                ]);
            } else {
                wp_send_json_error(['message' => __('Failed to update quantity', 'custom-checkout-elementor')]);
            }

        } catch (Exception $e) {
            error_log('Custom Checkout: Error updating cart item quantity: ' . $e->getMessage());
            wp_send_json_error(['message' => __('Failed to update quantity', 'custom-checkout-elementor')]);
        }
    }
    public function handle_checkout() {
        // Enable error reporting for debugging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_reporting(E_ALL);
            ini_set('display_errors', 1);
        }

        // Log the start of checkout process
        error_log('Custom Checkout: Starting checkout process');
        
        try {
            // Verify nonce
            if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'custom_checkout_nonce')) {
                error_log('Custom Checkout: Nonce verification failed');
                wp_send_json_error(['message' => __('Security check failed', 'custom-checkout-elementor')]);
                return;
            }

            // Log received data
            error_log('Custom Checkout: Received POST data: ' . print_r($_POST, true));

            // Sanitize input data with null coalescing for PHP 7.0+ compatibility
            $products = isset($_POST['products']) ? json_decode(stripslashes($_POST['products']), true) : [];
            $billing_first_name = isset($_POST['billing_first_name']) ? sanitize_text_field($_POST['billing_first_name']) : '';
            $billing_phone = isset($_POST['billing_phone']) ? sanitize_text_field($_POST['billing_phone']) : '';
            $billing_email = isset($_POST['billing_email']) ? sanitize_email($_POST['billing_email']) : '';
            $billing_address_1 = isset($_POST['billing_address_1']) ? sanitize_text_field($_POST['billing_address_1']) : '';
            $shipping_method = isset($_POST['shipping_method']) ? sanitize_text_field($_POST['shipping_method']) : 'inside_dhaka';
            $shipping_cost = isset($_POST['shipping_cost']) ? floatval($_POST['shipping_cost']) : 0;
            $payment_method = isset($_POST['payment_method']) ? sanitize_text_field($_POST['payment_method']) : 'cod';

            error_log('Custom Checkout: Sanitized data - Products: ' . print_r($products, true));

            // Validate required fields
            if (empty($products) || empty($billing_first_name) || empty($billing_phone) || empty($billing_address_1)) {
                error_log('Custom Checkout: Required fields missing');
                throw new Exception(__('All fields are required and at least one product must be selected', 'custom-checkout-elementor'));
            }

            // Validate products array
            if (!is_array($products)) {
                error_log('Custom Checkout: Products is not an array');
                throw new Exception(__('Invalid products data', 'custom-checkout-elementor'));
            }

            // Check if WooCommerce is available
            if (!function_exists('WC') || !WC()->payment_gateways) {
                error_log('Custom Checkout: WooCommerce not properly loaded');
                throw new Exception(__('WooCommerce is not properly loaded', 'custom-checkout-elementor'));
            }

            // Validate payment method
            $available_gateways = WC()->payment_gateways->get_available_payment_gateways();
            error_log('Custom Checkout: Available gateways: ' . print_r(array_keys($available_gateways), true));
            
            if (!isset($available_gateways[$payment_method])) {
                error_log('Custom Checkout: Invalid payment method: ' . $payment_method);
                // If payment method is not available, default to COD
                $payment_method = 'cod';
                if (!isset($available_gateways['cod'])) {
                    throw new Exception(__('No valid payment method available', 'custom-checkout-elementor'));
                }
            }

            error_log('Custom Checkout: Creating WooCommerce order');

            // Create WooCommerce order
            $order = wc_create_order();
            if (!$order) {
                throw new Exception(__('Failed to create order', 'custom-checkout-elementor'));
            }

            error_log('Custom Checkout: Order created with ID: ' . $order->get_id());

            // Add each product to order
            $total_items = 0;
            foreach ($products as $product_data) {
                $product_id = intval($product_data['id']);
                $quantity = isset($product_data['quantity']) ? intval($product_data['quantity']) : 1;
                
                if ($quantity <= 0) {
                    $quantity = 1;
                }

                error_log('Custom Checkout: Adding product ID: ' . $product_id . ' with quantity: ' . $quantity);

                $product = wc_get_product($product_id);
                if (!$product) {
                    error_log('Custom Checkout: Product not found: ' . $product_id);
                    throw new Exception(sprintf(__('Product with ID %d not found', 'custom-checkout-elementor'), $product_id));
                }

                if (!$product->is_purchasable() || !$product->is_in_stock()) {
                    error_log('Custom Checkout: Product not purchasable or out of stock: ' . $product_id);
                    throw new Exception(sprintf(__('Product "%s" is not available for purchase', 'custom-checkout-elementor'), $product->get_name()));
                }

                // Check stock quantity
                if ($product->managing_stock() && $product->get_stock_quantity() < $quantity) {
                    error_log('Custom Checkout: Insufficient stock for product: ' . $product_id);
                    throw new Exception(sprintf(__('Insufficient stock for product "%s"', 'custom-checkout-elementor'), $product->get_name()));
                }

                $order->add_product($product, $quantity);
                $total_items += $quantity;
            }

            error_log('Custom Checkout: Added ' . $total_items . ' items to order');

            // Add shipping if cost is greater than 0
            if ($shipping_cost > 0) {
                $shipping = new WC_Order_Item_Shipping();
                
                // Set shipping method title based on selected method
                $shipping_title = '';
                switch ($shipping_method) {
                    case 'inside_dhaka':
                        $shipping_title = __('Inside Dhaka Delivery', 'custom-checkout-elementor');
                        break;
                    case 'outside_dhaka':
                        $shipping_title = __('Outside Dhaka Delivery', 'custom-checkout-elementor');
                        break;
                    default:
                        $shipping_title = __('Standard Shipping', 'custom-checkout-elementor');
                }
                
                $shipping->set_method_title($shipping_title);
                $shipping->set_method_id('custom_' . $shipping_method);
                $shipping->set_total($shipping_cost);
                $order->add_item($shipping);
                
                error_log('Custom Checkout: Added shipping: ' . $shipping_title . ' - ' . $shipping_cost);
            }

            // Set billing address
            $billing_address = [
                'first_name' => $billing_first_name,
                'phone' => $billing_phone,
                'address_1' => $billing_address_1,
                'country' => 'BD', // Bangladesh
            ];
            
            // Add email if provided
            if (!empty($billing_email) && is_email($billing_email)) {
                $billing_address['email'] = $billing_email;
            }
            
            $order->set_address($billing_address, 'billing');

            // Set shipping address same as billing
            $order->set_address($billing_address, 'shipping');

            // Set payment method
            $gateway = $available_gateways[$payment_method];
            $order->set_payment_method($payment_method);
            $order->set_payment_method_title($gateway->get_title());

            error_log('Custom Checkout: Set payment method: ' . $payment_method);

            // Add order notes
            $order->add_order_note(sprintf(
                __('Order placed via Custom Checkout Widget. Total items: %d, Shipping: %s, Payment: %s', 'custom-checkout-elementor'), 
                $total_items,
                isset($shipping_title) ? $shipping_title : 'None',
                $gateway->get_title()
            ));

            // Add custom meta for tracking
            $order->add_meta_data('_custom_checkout_shipping_method', $shipping_method);
            $order->add_meta_data('_custom_checkout_widget', 'elementor');
            $order->add_meta_data('_custom_checkout_version', CUSTOM_CHECKOUT_ELEMENTOR_VERSION);

            // Calculate totals
            $order->calculate_totals();

            // Set order status based on payment method
            if ($payment_method === 'cod') {
                $order->update_status('processing', __('Order placed via custom checkout with Cash on Delivery', 'custom-checkout-elementor'));
            } else {
                $order->update_status('pending', __('Order placed via custom checkout - awaiting payment', 'custom-checkout-elementor'));
            }

            // Save order
            $order->save();
            
            error_log('Custom Checkout: Order saved with total: ' . $order->get_total());

            // Reduce stock levels
            wc_reduce_stock_levels($order->get_id());

            // Clear any existing cart (if user has one)
            if (!is_admin() && WC()->cart) {
                WC()->cart->empty_cart();
            }

            // Store order data in custom table
            $this->store_custom_order_data($order->get_id(), [
                'shipping_method' => $shipping_method,
                'payment_method' => $payment_method,
                'products' => $products,
                'widget_settings' => [
                    'version' => CUSTOM_CHECKOUT_ELEMENTOR_VERSION,
                    'timestamp' => current_time('mysql')
                ]
            ]);

            // Send order confirmation emails
            try {
                $emails = WC()->mailer()->get_emails();
                if (isset($emails['WC_Email_New_Order'])) {
                    $emails['WC_Email_New_Order']->trigger($order->get_id());
                }
                
                // Only send customer processing email for COD orders
                if ($payment_method === 'cod' && isset($emails['WC_Email_Customer_Processing_Order'])) {
                    $emails['WC_Email_Customer_Processing_Order']->trigger($order->get_id());
                }
            } catch (Exception $email_error) {
                error_log('Custom Checkout: Email sending failed: ' . $email_error->getMessage());
                // Don't fail the order for email issues
            }

            // Log successful order
            if (function_exists('wc_get_logger')) {
                $logger = wc_get_logger();
                $logger->info(
                    sprintf('Custom checkout order created: #%d, Payment: %s, Shipping: %s', 
                        $order->get_id(), 
                        $payment_method, 
                        $shipping_method
                    ),
                    ['source' => 'custom-checkout-elementor']
                );
            }

            // Prepare response data for popup
            $response_data = [
                'order_id' => $order->get_id(),
                'order_key' => $order->get_order_key(),
                'total_amount' => $order->get_total(),
                'message' => sprintf(__('Order #%d placed successfully!', 'custom-checkout-elementor'), $order->get_id()),
                'show_popup' => true,
                'popup_data' => [
                    'order_number' => $order->get_order_number(),
                    'order_date' => $order->get_date_created()->format('F j, Y'),
                    'customer_name' => $billing_first_name,
                    'customer_phone' => $billing_phone,
                    'customer_email' => $billing_email,
                    'customer_address' => $billing_address_1,
                    'payment_method' => $gateway->get_title(),
                    'shipping_method' => isset($shipping_title) ? $shipping_title : 'None',
                    'subtotal' => $order->get_subtotal(),
                    'shipping_cost' => $shipping_cost,
                    'total' => $order->get_total(),
                    'currency_symbol' => get_woocommerce_currency_symbol(),
                    'items' => []
                ]
            ];

            // Add order items to popup data
            foreach ($order->get_items() as $item_id => $item) {
                $product = $item->get_product();
                $response_data['popup_data']['items'][] = [
                    'name' => $item->get_name(),
                    'quantity' => $item->get_quantity(),
                    'price' => $item->get_total(),
                    'image' => $product ? wp_get_attachment_image_url($product->get_image_id(), 'thumbnail') : ''
                ];
            }

            // Handle different payment methods - but don't redirect, just prepare popup
            if ($payment_method !== 'cod') {
                $gateway = $available_gateways[$payment_method];
                
                // For non-COD payments, we might need special handling
                if (method_exists($gateway, 'process_payment')) {
                    try {
                        $payment_result = $gateway->process_payment($order->get_id());
                        
                        if ($payment_result && isset($payment_result['result']) && $payment_result['result'] === 'success') {
                            // If payment gateway returns a redirect URL, include it for later use
                            $response_data['payment_redirect'] = $payment_result['redirect'];
                        }
                    } catch (Exception $payment_error) {
                        error_log('Custom Checkout: Payment processing failed: ' . $payment_error->getMessage());
                        // Continue with popup display
                    }
                }
            }

            error_log('Custom Checkout: Sending success response');

            // Send success response
            wp_send_json_success($response_data);

        } catch (Exception $e) {
            error_log('Custom Checkout: Exception occurred: ' . $e->getMessage());
            error_log('Custom Checkout: Exception trace: ' . $e->getTraceAsString());
            
            // Log error
            if (function_exists('wc_get_logger')) {
                $logger = wc_get_logger();
                $logger->error(
                    sprintf('Custom checkout error: %s', $e->getMessage()),
                    ['source' => 'custom-checkout-elementor']
                );
            }

            wp_send_json_error(['message' => $e->getMessage()]);
        } catch (Error $e) {
            error_log('Custom Checkout: Fatal error occurred: ' . $e->getMessage());
            error_log('Custom Checkout: Error trace: ' . $e->getTraceAsString());
            
            wp_send_json_error(['message' => __('A fatal error occurred. Please check the error logs.', 'custom-checkout-elementor')]);
        }
    }

    /**
     * Store custom order data in custom table
     */
    private function store_custom_order_data($order_id, $data) {
        try {
            global $wpdb;
            
            $table_name = $wpdb->prefix . 'custom_checkout_orders';
            
            // Check if table exists
            $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name)) === $table_name;
            
            if (!$table_exists) {
                error_log('Custom Checkout: Custom table does not exist, creating it');
                $this->create_custom_table();
            }
            
            $result = $wpdb->insert(
                $table_name,
                [
                    'order_id' => $order_id,
                    'widget_data' => maybe_serialize($data),
                    'created_time' => current_time('mysql')
                ],
                ['%d', '%s', '%s']
            );
            
            if ($result === false) {
                error_log('Custom Checkout: Failed to insert custom order data: ' . $wpdb->last_error);
            } else {
                error_log('Custom Checkout: Successfully stored custom order data for order ID: ' . $order_id);
            }
        } catch (Exception $e) {
            error_log('Custom Checkout: Error storing custom order data: ' . $e->getMessage());
        }
    }

    /**
     * Create custom table
     */
    private function create_custom_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'custom_checkout_orders';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            order_id bigint(20) NOT NULL,
            widget_data longtext,
            created_time datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY order_id (order_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Plugin activation
     */
    public function activate() {
        // Create custom table for tracking custom orders
        $this->create_custom_table();
        
        // Set default options
        update_option('custom_checkout_elementor_version', CUSTOM_CHECKOUT_ELEMENTOR_VERSION);
        
        // Set activation flag
        update_option('custom_checkout_elementor_activated', true);
        
        error_log('Custom Checkout: Plugin activated');
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up scheduled events if any
        wp_clear_scheduled_hook('custom_checkout_cleanup');
        
        // Remove activation flag
        delete_option('custom_checkout_elementor_activated');
        
        error_log('Custom Checkout: Plugin deactivated');
    }

    /**
     * Admin notice - Missing Elementor
     */
    public function admin_notice_missing_main_plugin() {
        if (isset($_GET['activate'])) unset($_GET['activate']);
        $message = sprintf(
            esc_html__('"%1$s" requires "%2$s" to be installed and activated.', 'custom-checkout-elementor'),
            '<strong>' . esc_html__('Custom Checkout Widget for Elementor', 'custom-checkout-elementor') . '</strong>',
            '<strong>' . esc_html__('Elementor', 'custom-checkout-elementor') . '</strong>'
        );
        printf('<div class="notice notice-warning is-dismissible"><p>%1$s</p></div>', $message);
    }

    /**
     * Admin notice - Missing WooCommerce
     */
    public function admin_notice_missing_woocommerce() {
        if (isset($_GET['activate'])) unset($_GET['activate']);
        $message = sprintf(
            esc_html__('"%1$s" requires "%2$s" to be installed and activated.', 'custom-checkout-elementor'),
            '<strong>' . esc_html__('Custom Checkout Widget for Elementor', 'custom-checkout-elementor') . '</strong>',
            '<strong>' . esc_html__('WooCommerce', 'custom-checkout-elementor') . '</strong>'
        );
        printf('<div class="notice notice-warning is-dismissible"><p>%1$s</p></div>', $message);
    }

    /**
     * Admin notice - Minimum Elementor version
     */
    public function admin_notice_minimum_elementor_version() {
        if (isset($_GET['activate'])) unset($_GET['activate']);
        $message = sprintf(
            esc_html__('"%1$s" requires "%2$s" version %3$s or greater.', 'custom-checkout-elementor'),
            '<strong>' . esc_html__('Custom Checkout Widget for Elementor', 'custom-checkout-elementor') . '</strong>',
            '<strong>' . esc_html__('Elementor', 'custom-checkout-elementor') . '</strong>',
            '3.0.0'
        );
        printf('<div class="notice notice-warning is-dismissible"><p>%1$s</p></div>', $message);
    }

    /**
     * Admin notice - Minimum PHP version
     */
    public function admin_notice_minimum_php_version() {
        if (isset($_GET['activate'])) unset($_GET['activate']);
        $message = sprintf(
            esc_html__('"%1$s" requires "%2$s" version %3$s or greater.', 'custom-checkout-elementor'),
            '<strong>' . esc_html__('Custom Checkout Widget for Elementor', 'custom-checkout-elementor') . '</strong>',
            '<strong>' . esc_html__('PHP', 'custom-checkout-elementor') . '</strong>',
            '7.4'
        );
        printf('<div class="notice notice-warning is-dismissible"><p>%1$s</p></div>', $message);
    }
}

// Initialize the plugin
Custom_Checkout_Elementor::instance();