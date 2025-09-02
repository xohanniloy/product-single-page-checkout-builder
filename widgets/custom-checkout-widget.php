<?php
/**
 * Custom Checkout Widget Class - Updated with Payment Methods and Shipping Options
 * File: widgets/custom-checkout-widget.php
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Custom_Checkout_Widget extends \Elementor\Widget_Base {

    /**
     * Get widget name
     */
    public function get_name() {
        return 'custom-checkout';
    }

    /**
     * Get widget title
     */
    public function get_title() {
        return __('Custom Checkout', 'custom-checkout-elementor');
    }

    /**
     * Get widget icon
     */
    public function get_icon() {
        return 'eicon-cart';
    }

    /**
     * Get widget categories
     */
    public function get_categories() {
        return ['custom-checkout', 'woocommerce-elements'];
    }

    /**
     * Get widget keywords
     */
    public function get_keywords() {
        return ['checkout', 'woocommerce', 'order', 'bengali', 'custom'];
    }

    /**
     * Register widget controls
     */
    protected function register_controls() {

        // Content Section
        $this->start_controls_section(
            'content_section',
            [
                'label' => __('Content Settings', 'custom-checkout-elementor'),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'widget_title',
            [
                'label' => __('Widget Title', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('আপনার পছন্দের পণ্য নির্বাচন করুন:', 'custom-checkout-elementor'),
                'placeholder' => __('Enter widget title', 'custom-checkout-elementor'),
            ]
        );

        $this->add_control(
            'show_title',
            [
                'label' => __('Show Title', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __('Show', 'custom-checkout-elementor'),
                'label_off' => __('Hide', 'custom-checkout-elementor'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        // Default Products Section
        $this->add_control(
            'default_products_heading',
            [
                'label' => __('Default Products (Pre-selected)', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'default_products',
            [
                'label' => __('Select Default Products', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'multiple' => true,
                'options' => $this->get_products_list(),
                'default' => [],
                'label_block' => true,
            ]
        );

        $this->add_control(
            'show_default_products',
            [
                'label' => __('Show Default Products in Order Summary', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __('Show', 'custom-checkout-elementor'),
                'label_off' => __('Hide', 'custom-checkout-elementor'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        // Product Showcase Section
        $this->add_control(
            'showcase_products_heading',
            [
                'label' => __('Product Showcase (Optional Selection)', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'product_ids',
            [
                'label' => __('Select Showcase Products', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'multiple' => true,
                'options' => $this->get_products_list(),
                'default' => [],
                'label_block' => true,
            ]
        );

        $this->add_control(
            'showcase_selection_type',
            [
                'label' => __('Showcase Selection Type', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'checkbox',
                'options' => [
                    'radio' => __('Radio (Single Selection)', 'custom-checkout-elementor'),
                    'checkbox' => __('Checkbox (Multiple Selection)', 'custom-checkout-elementor'),
                ],
            ]
        );

        $this->add_control(
            'allow_deselect',
            [
                'label' => __('Allow Deselect Additional Products', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __('Yes', 'custom-checkout-elementor'),
                'label_off' => __('No', 'custom-checkout-elementor'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        // Shipping Section
        $this->add_control(
            'shipping_heading',
            [
                'label' => __('Shipping Settings', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'inside_dhaka_cost',
            [
                'label' => __('Inside Dhaka Shipping Cost', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'default' => 60,
                'min' => 0,
                'step' => 1,
            ]
        );

        $this->add_control(
            'outside_dhaka_cost',
            [
                'label' => __('Outside Dhaka Shipping Cost', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'default' => 120,
                'min' => 0,
                'step' => 1,
            ]
        );

        $this->add_control(
            'inside_dhaka_text',
            [
                'label' => __('Inside Dhaka Text', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('ঢাকার ভিতরে ডেলিভারি', 'custom-checkout-elementor'),
            ]
        );

        $this->add_control(
            'outside_dhaka_text',
            [
                'label' => __('Outside Dhaka Text', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('ঢাকার বাইরে ডেলিভারি', 'custom-checkout-elementor'),
            ]
        );

        $this->end_controls_section();

        // Form Labels Section
        $this->start_controls_section(
            'form_labels_section',
            [
                'label' => __('Form Labels', 'custom-checkout-elementor'),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'billing_title',
            [
                'label' => __('Billing Section Title', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('Billing details', 'custom-checkout-elementor'),
            ]
        );

        $this->add_control(
            'name_label',
            [
                'label' => __('Name Field Label', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('আপনার নাম লিখুন *', 'custom-checkout-elementor'),
            ]
        );

        $this->add_control(
            'phone_label',
            [
                'label' => __('Phone Field Label', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('আপনার মোবাইল নাম্বার লিখুন *', 'custom-checkout-elementor'),
            ]
        );

        $this->add_control(
            'email_label',
            [
                'label' => __('Email Field Label', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('আপনার ইমেইল ঠিকানা (ঐচ্ছিক)', 'custom-checkout-elementor'),
            ]
        );

        $this->add_control(
            'email_placeholder',
            [
                'label' => __('Email Placeholder', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('example@email.com', 'custom-checkout-elementor'),
            ]
        );

        $this->add_control(
            'address_label',
            [
                'label' => __('Address Field Label', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('আপনার ঠিকানা লিখুন *', 'custom-checkout-elementor'),
            ]
        );

        $this->add_control(
            'address_placeholder',
            [
                'label' => __('Address Placeholder', 'custom-checkout-elementor'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('House number and street name', 'custom-checkout-elementor'),
            ]
        );

        $this->end_controls_section();

    }


    /**
     * Get products list for select control
     */
    private function get_products_list() {
        $products = [];
        
        if (!class_exists('WooCommerce')) {
            return $products;
        }

        $product_query = new WP_Query([
            'post_type' => 'product',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'meta_query' => [
                [
                    'key' => '_stock_status',
                    'value' => 'instock'
                ]
            ]
        ]);

        if ($product_query->have_posts()) {
            while ($product_query->have_posts()) {
                $product_query->the_post();
                $product = wc_get_product(get_the_ID());
                if ($product) {
                    $products[get_the_ID()] = get_the_title() . ' - ' . $product->get_price() . '৳';
                }
            }
        }
        wp_reset_postdata();

        return $products;
    }

    /**
     * Get available payment methods
     */
    private function get_payment_methods() {
        if (!class_exists('WooCommerce')) {
            return [];
        }

        $payment_methods = [];
        $available_gateways = WC()->payment_gateways->get_available_payment_gateways();

        foreach ($available_gateways as $gateway) {
            if ($gateway->enabled === 'yes') {
                $payment_methods[$gateway->id] = $gateway->get_title();
            }
        }

        return $payment_methods;
    }

    /**
     * Render widget output
     */
    protected function render() {
        $settings = $this->get_settings_for_display();
        $default_products = $settings['default_products'] ?? [];
        $product_ids = $settings['product_ids'] ?? [];
        $inside_dhaka_cost = $settings['inside_dhaka_cost'] ?? 60;
        $outside_dhaka_cost = $settings['outside_dhaka_cost'] ?? 120;
        $selection_type = $settings['showcase_selection_type'] ?? 'checkbox';
        $allow_deselect = $settings['allow_deselect'] ?? 'yes';
        ?>

        <div class="custom-checkout-widget" 
             data-inside-dhaka="<?php echo esc_attr($inside_dhaka_cost); ?>"
             data-outside-dhaka="<?php echo esc_attr($outside_dhaka_cost); ?>"
             data-default-products="<?php echo esc_attr(json_encode($default_products)); ?>"
             data-selection-type="<?php echo esc_attr($selection_type); ?>"
             data-allow-deselect="<?php echo esc_attr($allow_deselect); ?>">
            
            <?php if ('yes' === $settings['show_title'] && !empty($settings['widget_title'])) : ?>
                <h2 class="checkout-title"><?php echo esc_html($settings['widget_title']); ?></h2>
            <?php endif; ?>
            
            <!-- Default Products (Hidden, will be added to cart automatically) -->
            <?php if (!empty($default_products) && class_exists('WooCommerce')) : ?>
                <div class="default-products-data" style="display: none;">
                    <?php foreach ($default_products as $product_id) : 
                        $product = wc_get_product($product_id);
                        if ($product && $product->is_purchasable() && $product->is_in_stock()) :
                            $image = wp_get_attachment_image_src($product->get_image_id(), 'thumbnail');
                            $image_url = $image ? $image[0] : wc_placeholder_img_src();
                    ?>
                        <div class="default-product-item" 
                             data-id="<?php echo esc_attr($product->get_id()); ?>"
                             data-name="<?php echo esc_attr($product->get_name()); ?>"
                             data-price="<?php echo esc_attr($product->get_price()); ?>"
                             data-image="<?php echo esc_url($image_url); ?>">
                        </div>
                    <?php 
                        endif;
                    endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Order Summary -->
            <div class="order-summary">
                <h3><?php _e('Your order', 'custom-checkout-elementor'); ?></h3>
                
                <!-- Default Products List -->
                <?php if ('yes' === $settings['show_default_products'] && !empty($default_products)) : ?>
                    <div class="default-products-list">
                        <h4 class="default-products-title"><?php _e('Included Products', 'custom-checkout-elementor'); ?></h4>
                        <div id="default-products-container">
                            <!-- Will be populated by JavaScript -->
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Showcase Products List -->
                <div class="showcase-products-list">
                    <div id="selected-showcase-items">
                        <!-- Will be populated by JavaScript when showcase products are selected -->
                    </div>
                </div>
                
               
            </div>
            
            <!-- Product Selection Showcase -->
            <?php if (!empty($product_ids)) : ?>
                <div class="product-selection">
                    <h3 class="showcase-title"><?php _e('Additional Products (Optional)', 'custom-checkout-elementor'); ?></h3>
                    
                    <?php if ($allow_deselect === 'yes' && $selection_type === 'checkbox') : ?>
                        <div class="deselect-controls">
                            <button type="button" class="deselect-all-btn"><?php _e('Deselect All', 'custom-checkout-elementor'); ?></button>
                            <button type="button" class="select-all-btn"><?php _e('Select All', 'custom-checkout-elementor'); ?></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php
                    if (class_exists('WooCommerce')) {
                        foreach ($product_ids as $product_id) {
                            $product = wc_get_product($product_id);
                            if ($product && $product->is_purchasable() && $product->is_in_stock()) {
                                $image = wp_get_attachment_image_src($product->get_image_id(), 'thumbnail');
                                $image_url = $image ? $image[0] : wc_placeholder_img_src();
                                $input_type = ($selection_type === 'checkbox') ? 'checkbox' : 'radio';
                                $input_name = ($selection_type === 'checkbox') ? 'showcase_products[]' : 'selected_product';
                                ?>
                                <div class="product-option showcase-product">
                                    <label>
                                        <input type="<?php echo esc_attr($input_type); ?>" 
                                               name="<?php echo esc_attr($input_name); ?>"
                                               value="<?php echo esc_attr($product->get_id()); ?>" 
                                               data-price="<?php echo esc_attr($product->get_price()); ?>"
                                               data-name="<?php echo esc_attr($product->get_name()); ?>"
                                               data-image="<?php echo esc_url($image_url); ?>"
                                               class="showcase-product-input">
                                        <div class="product-info">
                                            <img src="<?php echo esc_url($image_url); ?>" 
                                                 alt="<?php echo esc_attr($product->get_name()); ?>"
                                                 loading="lazy">
                                            <span class="product-name"><?php echo esc_html($product->get_name()); ?> × 1</span>
                                            <span class="product-price"><?php echo $product->get_price(); ?>৳</span>
                                        </div>
                                    </label>
                                </div>
                                <?php
                            }
                        }
                    }
                    ?>
                </div>
            <?php endif; ?>


             

            <div class="checkout-wrapper">
                <!-- Billing Form -->
                <div class="billing-section">
                    <h3><?php echo esc_html($settings['billing_title']); ?></h3>
                    <form id="custom-checkout-form">
                        <div class="form-group">
                            <label><?php echo esc_html($settings['name_label']); ?></label>
                            <input type="text" name="billing_first_name" required>
                        </div>
                        
                        <div class="form-group">
                            <label><?php echo esc_html($settings['phone_label']); ?></label>
                            <input type="tel" name="billing_phone" required>
                        </div>
                        
                        <div class="form-group">
                            <label><?php echo esc_html($settings['email_label']); ?></label>
                            <input type="email" name="billing_email" placeholder="<?php echo esc_attr($settings['email_placeholder']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label><?php echo esc_html($settings['address_label']); ?></label>
                            <input type="text" name="billing_address_1" 
                                   placeholder="<?php echo esc_attr($settings['address_placeholder']); ?>" required>
                        </div>

                        <!-- Shipping Methods -->
                        <div class="shipping-section">
                            <h4><?php _e('Shipping', 'custom-checkout-elementor'); ?></h4>
                            <div class="shipping-methods">
                                <div class="shipping-method">
                                    <label>
                                        <input type="radio" name="shipping_method" value="inside_dhaka" 
                                               data-cost="<?php echo esc_attr($inside_dhaka_cost); ?>" checked>
                                        <span class="shipping-text"><?php echo esc_html($settings['inside_dhaka_text']); ?></span>
                                        <span class="shipping-cost"><?php echo number_format($inside_dhaka_cost, 2); ?>৳</span>
                                    </label>
                                </div>
                                <div class="shipping-method">
                                    <label>
                                        <input type="radio" name="shipping_method" value="outside_dhaka" 
                                               data-cost="<?php echo esc_attr($outside_dhaka_cost); ?>">
                                        <span class="shipping-text"><?php echo esc_html($settings['outside_dhaka_text']); ?></span>
                                        <span class="shipping-cost"><?php echo number_format($outside_dhaka_cost, 2); ?>৳</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Methods -->
                        <div class="payment-section">
                            <h4><?php _e('Payment', 'custom-checkout-elementor'); ?></h4>
                            <div class="payment-methods">
                                <?php
                                $payment_methods = $this->get_payment_methods();
                                $first = true;
                                foreach ($payment_methods as $gateway_id => $title) :
                                ?>
                                    <div class="payment-method">
                                        <label>
                                            <input type="radio" name="payment_method" value="<?php echo esc_attr($gateway_id); ?>" 
                                                   <?php echo $first ? 'checked' : ''; ?>>
                                            <span class="payment-title"><?php echo esc_html($title); ?></span>
                                        </label>
                                        <?php if ($gateway_id === 'cod') : ?>
                                            <p class="payment-description"><?php _e('নোটের মাধ্যমে পয়সা দিবেন কুরিয়ার করিবার।', 'custom-checkout-elementor'); ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php 
                                    $first = false;
                                endforeach; 
                                ?>
                            </div>
                            <small class="payment-privacy"><?php _e('Your personal data will be used to process your order, support your experience throughout this website, and for other purposes described in our privacy policy.', 'custom-checkout-elementor'); ?></small>
                        </div>
                    </form>

                    <div class="order-totals">
                        <h4><?php _e('Amount Information', 'custom-checkout-elementor'); ?></h4>
                        <div class="subtotal">
                            <span><?php _e('Subtotal', 'custom-checkout-elementor'); ?></span>
                            <span id="subtotal-amount">0.00৳</span>
                        </div>
                        <div class="shipping-total">
                            <span><?php _e('Shipping', 'custom-checkout-elementor'); ?></span>
                            <span id="shipping-amount"><?php echo number_format($inside_dhaka_cost, 2); ?>৳</span>
                        </div>
                        <div class="total">
                            <span><?php _e('Total', 'custom-checkout-elementor'); ?></span>
                            <span id="total-amount"><?php echo number_format($inside_dhaka_cost, 2); ?>৳</span>
                        </div>
                    </div>
                
                    <button type="button" id="complete-order" class="complete-order-btn">
                        🔒 <?php _e('Complete Order', 'custom-checkout-elementor'); ?> <span id="button-total"><?php echo number_format($inside_dhaka_cost, 2); ?>৳</span>
                    </button>
                </div>

                
            </div>
        </div>

        <?php
    }
}