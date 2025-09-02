/**
 * Custom Checkout Widget JavaScript - Enhanced with Cart Integration
 * File: assets/js/custom-checkout.js
 */

(function ($) {
  'use strict';

  class CustomCheckoutWidget {
    constructor() {
      this.cart = {
        defaultProducts: [],
        showcaseProducts: [],
        cartProducts: [], // New: Products from WooCommerce cart
        shipping: {
          method: 'inside_dhaka',
          cost: 60,
        },
        payment: {
          method: 'cod',
          title: 'Cash on Delivery',
        },
      };
      this.init();
    }

    init() {
      this.loadCartProducts(); // New: Load cart products first
      this.loadDefaultProducts();
      this.bindEvents();
      this.updateOrderSummary();
    }

    /**
     * Load products from WooCommerce cart
     */
    loadCartProducts() {
      // Check if we're on a custom checkout page
      if (customCheckoutAjax.is_custom_checkout_page) {
        this.fetchCartProducts();
      }
    }

    /**
     * Fetch cart products via AJAX
     */
    fetchCartProducts() {
      $.ajax({
        url: customCheckoutAjax.ajax_url,
        type: 'POST',
        data: {
          action: 'get_cart_products',
          nonce: customCheckoutAjax.nonce,
        },
        success: response => {
          if (response.success && response.data.cart_items) {
            this.cart.cartProducts = response.data.cart_items;
            console.log('Loaded cart products:', this.cart.cartProducts);
            this.updateOrderSummary();
          } else {
            console.log('No cart products found or error:', response);
          }
        },
        error: (xhr, status, error) => {
          console.error('Failed to fetch cart products:', error);
        },
      });
    }

    loadDefaultProducts() {
      $('.custom-checkout-widget').each((index, widget) => {
        const $widget = $(widget);
        const defaultProducts = $widget.data('default-products') || [];
        const insideDhakaCost = parseFloat($widget.data('inside-dhaka')) || 60;
        const outsideDhakaCost = parseFloat($widget.data('outside-dhaka')) || 120;

        // Set default shipping
        this.cart.shipping = {
          method: 'inside_dhaka',
          cost: insideDhakaCost,
        };

        this.cart.defaultProducts = [];

        // Load default products from hidden data
        if (Array.isArray(defaultProducts) && defaultProducts.length > 0) {
          $widget.find('.default-product-item').each((idx, item) => {
            const $item = $(item);
            const productId = $item.data('id');
            const productName = $item.data('name');
            const productPrice = $item.data('price');
            const productImage = $item.data('image');

            if (productId && productName && !isNaN(parseFloat(productPrice)) && productImage) {
              const productData = {
                id: productId,
                name: productName,
                price: parseFloat(productPrice),
                image: productImage,
                quantity: 1,
                type: 'default',
              };
              this.cart.defaultProducts.push(productData);
            }
          });
        }

        console.log('Loaded default products:', this.cart.defaultProducts);
      });
    }

    bindEvents() {
      $(document).on('change', '.showcase-product-input', this.handleShowcaseProductSelection.bind(this));
      $(document).on('change', 'input[name="shipping_method"]', this.handleShippingMethodChange.bind(this));
      $(document).on('change', 'input[name="payment_method"]', this.handlePaymentMethodChange.bind(this));
      $(document).on('click', '.deselect-all-btn', this.deselectAllProducts.bind(this));
      $(document).on('click', '.select-all-btn', this.selectAllProducts.bind(this));
      $(document).on('click', '#complete-order', this.handleOrderCompletion.bind(this));
      $(document).on('input', '.custom-checkout-widget input[required]', this.validateForm.bind(this));
      $(document).on('click', '.remove-cart-item', this.removeCartItem.bind(this)); // New: Remove cart item
      $(document).on('change', '.cart-item-quantity', this.updateCartItemQuantity.bind(this)); // New: Update quantity
    }

    /**
     * Remove item from cart
     */
    removeCartItem(event) {
      const $button = $(event.target);
      const cartKey = $button.data('cart-key');

      if (!cartKey) return;

      $button.prop('disabled', true).text('Removing...');

      $.ajax({
        url: customCheckoutAjax.ajax_url,
        type: 'POST',
        data: {
          action: 'remove_cart_item',
          cart_key: cartKey,
          nonce: customCheckoutAjax.nonce,
        },
        success: response => {
          if (response.success) {
            // Remove item from local cart
            this.cart.cartProducts = this.cart.cartProducts.filter(item => item.cart_key !== cartKey);
            this.updateOrderSummary();
            this.showNotification('Product removed from cart', 'success');
          } else {
            this.showError(response.data.message || 'Failed to remove item');
            $button.prop('disabled', false).text('Remove');
          }
        },
        error: () => {
          this.showError('Network error while removing item');
          $button.prop('disabled', false).text('Remove');
        },
      });
    }

    /**
     * Update cart item quantity
     */
    updateCartItemQuantity(event) {
      const $input = $(event.target);
      const cartKey = $input.data('cart-key');
      const newQuantity = parseInt($input.val()) || 1;

      if (!cartKey || newQuantity < 1) return;

      $.ajax({
        url: customCheckoutAjax.ajax_url,
        type: 'POST',
        data: {
          action: 'update_cart_item_quantity',
          cart_key: cartKey,
          quantity: newQuantity,
          nonce: customCheckoutAjax.nonce,
        },
        success: response => {
          if (response.success) {
            // Update local cart
            const cartItem = this.cart.cartProducts.find(item => item.cart_key === cartKey);
            if (cartItem) {
              cartItem.quantity = newQuantity;
              cartItem.line_total = cartItem.price * newQuantity;
            }
            this.updateOrderSummary();
            this.showNotification('Quantity updated', 'success');
          } else {
            this.showError(response.data.message || 'Failed to update quantity');
            // Reset to previous value
            $input.val(cartItem ? cartItem.quantity : 1);
          }
        },
        error: () => {
          this.showError('Network error while updating quantity');
          // Reset to previous value
          const cartItem = this.cart.cartProducts.find(item => item.cart_key === cartKey);
          $input.val(cartItem ? cartItem.quantity : 1);
        },
      });
    }

    handleShowcaseProductSelection(event) {
      const $input = $(event.target);
      const $widget = $input.closest('.custom-checkout-widget');
      const selectionType = $widget.data('selection-type') || 'checkbox';

      if (selectionType === 'checkbox') {
        this.handleCheckboxSelection($input);
      } else {
        this.handleRadioSelection($input);
      }

      this.updateOrderSummary();
      this.highlightSelectedProducts($widget);
    }

    handleCheckboxSelection($input) {
      const productData = this.getProductDataFromInput($input);

      if (!productData) {
        return;
      }

      if ($input.is(':checked')) {
        const existingIndex = this.cart.showcaseProducts.findIndex(p => p.id === productData.id);
        if (existingIndex === -1) {
          this.cart.showcaseProducts.push(productData);
        }
      } else {
        this.cart.showcaseProducts = this.cart.showcaseProducts.filter(p => p.id !== productData.id);
      }
    }

    handleRadioSelection($input) {
      const productData = this.getProductDataFromInput($input);

      if (!productData) {
        return;
      }

      this.cart.showcaseProducts = [productData];
    }

    handleShippingMethodChange(event) {
      const $input = $(event.target);
      const method = $input.val();
      const cost = parseFloat($input.data('cost')) || 0;

      this.cart.shipping = {
        method: method,
        cost: cost,
      };

      this.updateOrderSummary();
      console.log('Shipping method changed:', this.cart.shipping);
    }

    handlePaymentMethodChange(event) {
      const $input = $(event.target);
      const method = $input.val();
      const title = $input.closest('label').find('.payment-title').text();

      this.cart.payment = {
        method: method,
        title: title,
      };

      console.log('Payment method changed:', this.cart.payment);
    }

    deselectAllProducts() {
      $('.showcase-product-input[type="checkbox"]').prop('checked', false).trigger('change');
      this.showNotification('All additional products deselected', 'info');
    }

    selectAllProducts() {
      $('.showcase-product-input[type="checkbox"]').prop('checked', true).trigger('change');
      this.showNotification('All additional products selected', 'info');
    }

    getProductDataFromInput($input) {
      const id = $input.val();
      const name = $input.data('name');
      const price = $input.data('price');
      const image = $input.data('image');

      if (!id || !name || isNaN(parseFloat(price)) || !image) {
        console.warn('Invalid product data:', { id, name, price, image });
        return null;
      }

      return {
        id: id,
        name: name,
        price: parseFloat(price),
        image: image,
        quantity: 1,
        type: 'showcase',
      };
    }

    updateOrderSummary() {
      this.renderCartProducts(); // New: Render cart products first
      this.renderDefaultProducts();
      this.renderShowcaseProducts();
      this.calculateTotals();
    }

    /**
     * Render WooCommerce cart products
     */
    renderCartProducts() {
      const $container = $('#cart-products-container');

      // Create container if it doesn't exist
      if ($container.length === 0) {
        const $cartSection = $(`
                    <div class="cart-products-list">
                        <h4 class="cart-products-title">Cart Products</h4>
                        <div id="cart-products-container">
                            <!-- Cart products will be populated here -->
                        </div>
                    </div>
                `);
        $('.order-summary').find('h3').after($cartSection);
      }

      const $newContainer = $('#cart-products-container');
      $newContainer.empty();

      if (this.cart.cartProducts.length > 0) {
        this.cart.cartProducts.forEach(product => {
          if (product.id && product.name && !isNaN(product.price) && product.image) {
            const $productHtml = $(`
                            <div class="order-item cart-product-item" data-cart-key="${product.cart_key}">
                                <div class="item-info">
                                    <img src="${product.image}" alt="${product.name}" loading="lazy">
                                    <div class="item-details">
                                        <span class="item-name">${product.name}</span>
                                        <div class="quantity-controls">
                                            <input type="number" 
                                                   class="cart-item-quantity" 
                                                   data-cart-key="${product.cart_key}"
                                                   value="${product.quantity}" 
                                                   min="1" 
                                                   max="99">
                                            <button type="button" 
                                                    class="remove-cart-item" 
                                                    data-cart-key="${product.cart_key}"
                                                    title="Remove item"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><!--!Font Awesome Free v7.0.0 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2025 Fonticons, Inc.--><path d="M183.1 137.4C170.6 124.9 150.3 124.9 137.8 137.4C125.3 149.9 125.3 170.2 137.8 182.7L275.2 320L137.9 457.4C125.4 469.9 125.4 490.2 137.9 502.7C150.4 515.2 170.7 515.2 183.2 502.7L320.5 365.3L457.9 502.6C470.4 515.1 490.7 515.1 503.2 502.6C515.7 490.1 515.7 469.8 503.2 457.3L365.8 320L503.1 182.6C515.6 170.1 515.6 149.8 503.1 137.3C490.6 124.8 470.3 124.8 457.8 137.3L320.5 274.7L183.1 137.4z"/></svg></button>
                                        </div>
                                    </div>
                                </div>
                                <span class="item-price">${this.formatPrice(product.line_total)}</span>
                            </div>
                        `);
            $newContainer.append($productHtml);
          }
        });

        // Show the cart section
        $('.cart-products-list').show();
      } else {
        // Hide the cart section if no products
        $('.cart-products-list').hide();
      }
    }

    renderDefaultProducts() {
      const $container = $('#default-products-container');
      if ($container.length === 0) return;

      $container.empty();

      if (this.cart.defaultProducts.length > 0) {
        this.cart.defaultProducts.forEach(product => {
          if (product.id && product.name && !isNaN(product.price) && product.image) {
            const $productHtml = $(`
                            <div class="order-item default-product-item">
                                <div class="item-info">
                                    <img src="${product.image}" alt="${product.name}" loading="lazy">
                                    <div class="item-details">
                                        <span class="item-name">${product.name}</span>
                                        <span class="quantity">× ${product.quantity}</span>
                                        <span class="product-type-badge default-badge">INCLUDED</span>
                                    </div>
                                </div>
                                <span class="item-price">${this.formatPrice(product.price)}</span>
                            </div>
                        `);
            $container.append($productHtml);
          }
        });
      }
    }

    renderShowcaseProducts() {
      const $container = $('#selected-showcase-items');
      $container.empty();

      if (this.cart.showcaseProducts.length > 0) {
        const $showcaseTitle = $('<h4 class="showcase-products-title">Selected Additional Products</h4>');
        $container.append($showcaseTitle);

        this.cart.showcaseProducts.forEach(product => {
          if (product.id && product.name && !isNaN(product.price) && product.image) {
            const $productHtml = $(`
                            <div class="order-item showcase-product-item" data-product-id="${product.id}">
                                <div class="item-info">
                                    <img src="${product.image}" alt="${product.name}" loading="lazy">
                                    <div class="item-details">
                                        <span class="item-name">${product.name}</span>
                                        <span class="quantity">× ${product.quantity}</span>
                                        <span class="product-type-badge showcase-badge">OPTIONAL</span>
                                    </div>
                                </div>
                                <span class="item-price">${this.formatPrice(product.price)}</span>
                            </div>
                        `);
            $container.append($productHtml);
          }
        });
      }
    }

    calculateTotals() {
      let cartTotal = 0;
      let defaultTotal = 0;
      let showcaseTotal = 0;

      // Calculate cart products total
      this.cart.cartProducts.forEach(product => {
        const lineTotal = parseFloat(product.line_total);
        if (!isNaN(lineTotal)) {
          cartTotal += lineTotal;
        }
      });

      // Calculate default products total
      this.cart.defaultProducts.forEach(product => {
        const price = parseFloat(product.price);
        const quantity = parseInt(product.quantity) || 1;
        if (!isNaN(price)) {
          defaultTotal += price * quantity;
        }
      });

      // Calculate showcase products total
      this.cart.showcaseProducts.forEach(product => {
        const price = parseFloat(product.price);
        const quantity = parseInt(product.quantity) || 1;
        if (!isNaN(price)) {
          showcaseTotal += price * quantity;
        }
      });

      const subtotal = cartTotal + defaultTotal + showcaseTotal;
      const shippingCost = parseFloat(this.cart.shipping.cost) || 0;
      const total = subtotal + shippingCost;

      // Update totals display
      $('#subtotal-amount').text(this.formatPrice(subtotal));
      $('#shipping-amount').text(this.formatPrice(shippingCost));
      $('#total-amount').text(this.formatPrice(total));
      $('#button-total').text(this.formatPrice(total));

 

      // Enable/disable order button
      const hasProducts =
        this.cart.cartProducts.length > 0 || this.cart.defaultProducts.length > 0 || this.cart.showcaseProducts.length > 0;
      $('#complete-order').prop('disabled', !hasProducts);

      // Add animation to totals
      $('.order-totals').addClass('updated');
      setTimeout(() => $('.order-totals').removeClass('updated'), 300);
    }

    highlightSelectedProducts($widget) {
      $widget.find('.product-option').removeClass('selected');
      $widget.find('.showcase-product-input:checked').each((index, input) => {
        $(input).closest('.product-option').addClass('selected');
      });
    }

    handleOrderCompletion(event) {
      const $button = $(event.target);
      const $widget = $button.closest('.custom-checkout-widget');

      if ($button.prop('disabled') || $button.hasClass('loading')) {
        return;
      }

      if (!this.validateCompleteForm($widget)) {
        return;
      }

      const formData = this.getFormData($widget);

      if (!formData) {
        this.showError('Please fill in all required fields.');
        return;
      }

      if (this.cart.cartProducts.length === 0 && this.cart.defaultProducts.length === 0 && this.cart.showcaseProducts.length === 0) {
        this.showError('No products in cart.');
        return;
      }

      this.setLoadingState($button, true);
      this.submitOrder(formData, $button);
    }

    validateCompleteForm($widget) {
      const billingName = $widget.find('input[name="billing_first_name"]').val().trim();
      const billingPhone = $widget.find('input[name="billing_phone"]').val().trim();
      const billingEmail = $widget.find('input[name="billing_email"]').val().trim();
      const billingAddress = $widget.find('input[name="billing_address_1"]').val().trim();

      let isValid = true;

      $widget.find('.error-message').remove();
      $widget.find('.form-group input').removeClass('error');

      if (!billingName) {
        this.addFieldError($widget.find('input[name="billing_first_name"]'), 'Name is required.');
        isValid = false;
      }

      if (!billingPhone) {
        this.addFieldError($widget.find('input[name="billing_phone"]'), 'Phone number is required.');
        isValid = false;
      } else if (!this.validatePhoneNumber(billingPhone)) {
        this.addFieldError($widget.find('input[name="billing_phone"]'), 'Please enter a valid phone number.');
        isValid = false;
      }

      // Email validation (optional field)
      if (billingEmail && !this.validateEmail(billingEmail)) {
        this.addFieldError($widget.find('input[name="billing_email"]'), 'Please enter a valid email address.');
        isValid = false;
      }

      if (!billingAddress) {
        this.addFieldError($widget.find('input[name="billing_address_1"]'), 'Address is required.');
        isValid = false;
      }

      return isValid;
    }

    addFieldError($field, message) {
      $field.addClass('error');
      const $errorElement = $(`<div class="error-message" style="color: #e74c3c; font-size: 12px; margin-top: 5px;">${message}</div>`);
      $field.parent().append($errorElement);
    }

    validatePhoneNumber(phone) {
      const phoneRegex = /^(\+8801|8801|01)[3-9]\d{8}$/;
      return phoneRegex.test(phone.replace(/\s+/g, ''));
    }

    validateEmail(email) {
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      return emailRegex.test(email);
    }

    getFormData($widget) {
      const billingName = $widget.find('input[name="billing_first_name"]').val().trim();
      const billingPhone = $widget.find('input[name="billing_phone"]').val().trim();
      const billingEmail = $widget.find('input[name="billing_email"]').val().trim();
      const billingAddress = $widget.find('input[name="billing_address_1"]').val().trim();

      if (!billingName || !billingPhone || !billingAddress) {
        return null;
      }

      // Combine all products for submission
      const allProducts = [];

      // Add cart products
      this.cart.cartProducts.forEach(product => {
        if (product.id && !isNaN(product.price)) {
          allProducts.push({
            id: product.id,
            quantity: product.quantity || 1,
            cart_key: product.cart_key,
            type: 'cart',
          });
        }
      });

      // Add default products
      this.cart.defaultProducts.forEach(product => {
        if (product.id && !isNaN(product.price)) {
          allProducts.push({
            id: product.id,
            quantity: product.quantity || 1,
            type: 'default',
          });
        }
      });

      // Add showcase products
      this.cart.showcaseProducts.forEach(product => {
        if (product.id && !isNaN(product.price)) {
          allProducts.push({
            id: product.id,
            quantity: product.quantity || 1,
            type: 'showcase',
          });
        }
      });

      const formData = {
        products: JSON.stringify(allProducts),
        billing_first_name: billingName,
        billing_phone: billingPhone,
        billing_address_1: billingAddress,
        shipping_method: this.cart.shipping.method,
        shipping_cost: this.cart.shipping.cost,
        payment_method: this.cart.payment.method,
        action: 'process_elementor_checkout',
        nonce: customCheckoutAjax.nonce,
      };

      // Add email if provided
      if (billingEmail) {
        formData.billing_email = billingEmail;
      }

      return formData;
    }

    submitOrder(formData, $button) {
      $.ajax({
        url: customCheckoutAjax.ajax_url,
        type: 'POST',
        data: formData,
        timeout: 30000,
        success: response => {
          if (response.success) {
            this.handleOrderSuccess(response.data, $button);
          } else {
            this.handleOrderError(response.data.message || 'Order failed. Please try again.', $button);
          }
        },
        error: (xhr, status, error) => {
          let errorMessage = 'Network error. Please check your connection and try again.';

          if (status === 'timeout') {
            errorMessage = 'Request timeout. Please try again.';
          } else if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
            errorMessage = xhr.responseJSON.data.message;
          }

          this.handleOrderError(errorMessage, $button);
        },
      });
    }

    handleOrderSuccess(data, $button) {
      this.showSuccess('Order placed successfully!');
      $button.text('✅ Order Completed').removeClass('loading');

      // Show popup instead of redirecting
      if (data.show_popup && data.popup_data) {
        this.showOrderSuccessPopup(data.popup_data, data.payment_redirect);
      } else {
        // Fallback to redirect if popup data is not available
        setTimeout(() => {
          if (data.redirect_url) {
            window.location.href = data.redirect_url;
          } else {
            window.location.reload();
          }
        }, 1500);
      }
    }

    showOrderSuccessPopup(orderData, paymentRedirect = null) {
      // Create popup HTML
      const popupHtml = `
                <div class="checkout-success-popup-overlay" id="checkout-success-popup">
                    <div class="checkout-success-popup">
                        <div class="popup-header">
                            <h2>🎉 অর্ডার সফল হয়েছে!</h2>
                            <button class="popup-close" id="popup-close-btn">&times;</button>
                        </div>
                        <div class="popup-content">
                            <div class="order-summary-popup">
                                <div class="order-info">
                                    <h3>অর্ডার তথ্য</h3>
                                    <p><strong>অর্ডার নম্বর:</strong> #${orderData.order_number}</p>
                                    <p><strong>অর্ডারের তারিখ:</strong> ${orderData.order_date}</p>
                                    <p><strong>পেমেন্ট পদ্ধতি:</strong> ${orderData.payment_method}</p>
                                    <p><strong>শিপিং পদ্ধতি:</strong> ${orderData.shipping_method}</p>
                                </div>
                                
                                <div class="customer-info">
                                    <h3>গ্রাহকের তথ্য</h3>
                                    <p><strong>নাম:</strong> ${orderData.customer_name}</p>
                                    <p><strong>ফোন:</strong> ${orderData.customer_phone}</p>
                                    ${orderData.customer_email ? `<p><strong>ইমেইল:</strong> ${orderData.customer_email}</p>` : ''}
                                    <p><strong>ঠিকানা:</strong> ${orderData.customer_address}</p>
                                </div>
                            </div>
                            
                            <div class="order-items-popup">
                                <h3>অর্ডারকৃত পণ্য</h3>
                                <div class="items-list">
                                    ${orderData.items
                                      .map(
                                        item => `
                                        <div class="popup-item">
                                            ${item.image ? `<img src="${item.image}" alt="${item.name}" class="item-image">` : ''}
                                            <div class="item-details">
                                                <span class="item-name">${item.name}</span>
                                                <span class="item-quantity">× ${item.quantity}</span>
                                            </div>
                                            <span class="item-price">${this.formatPrice(item.price)}</span>
                                        </div>
                                    `
                                      )
                                      .join('')}
                                </div>
                            </div>
                            
                            <div class="order-totals-popup">
                                <div class="total-line">
                                    <span>সাবটোটাল:</span>
                                    <span>${this.formatPrice(orderData.subtotal)}</span>
                                </div>
                                <div class="total-line">
                                    <span>শিপিং:</span>
                                    <span>${this.formatPrice(orderData.shipping_cost)}</span>
                                </div>
                                <div class="total-line total">
                                    <span>মোট:</span>
                                    <span>${this.formatPrice(orderData.total)}</span>
                                </div>
                            </div>
                            
                            <div class="popup-actions">
                                ${
                                  paymentRedirect
                                    ? `<button class="popup-btn primary" onclick="window.open('${paymentRedirect}', '_blank')">পেমেন্ট করুন</button>`
                                    : ''
                                }
                                <button class="popup-btn secondary" id="continue-shopping">আরো কেনাকাটা করুন</button>
                            </div>
                            
                            <div class="popup-message">
                                <p>✅ আপনার অর্ডারটি সফলভাবে গ্রহণ করা হয়েছে। আমরা শীঘ্রই আপনার সাথে যোগাযোগ করব।</p>
                            </div>
                        </div>
                    </div>
                </div>
            `;

      // Add popup to body
      $('body').append(popupHtml);

      // Show popup with animation
      const $popup = $('#checkout-success-popup');
      $popup.fadeIn(300);

      // Bind close events
      $('#popup-close-btn, .checkout-success-popup-overlay').on('click', e => {
        if (e.target === e.currentTarget) {
          this.closeOrderSuccessPopup();
        }
      });

      $('#continue-shopping').on('click', () => {
        this.closeOrderSuccessPopup();
        // Optionally redirect to shop or reload page
        window.location.reload();
      });

      // Close popup with Escape key
      $(document).on('keydown.popup', e => {
        if (e.key === 'Escape') {
          this.closeOrderSuccessPopup();
        }
      });

      // Prevent body scroll when popup is open
      $('body').addClass('popup-open');
    }

    closeOrderSuccessPopup() {
      const $popup = $('#checkout-success-popup');
      $popup.fadeOut(300, () => {
        $popup.remove();
        $('body').removeClass('popup-open');
        $(document).off('keydown.popup');
      });
    }

    handleOrderError(message, $button) {
      this.showError(message);
      this.setLoadingState($button, false);
    }

    setLoadingState($button, isLoading) {
      if (isLoading) {
        $button.addClass('loading').prop('disabled', true).text('Processing...');
      } else {
        $button.removeClass('loading').prop('disabled', false);

        const cartTotal = this.cart.cartProducts.reduce((sum, p) => sum + (parseFloat(p.line_total) || 0), 0);
        const defaultTotal = this.cart.defaultProducts.reduce((sum, p) => sum + (parseFloat(p.price) || 0), 0);
        const showcaseTotal = this.cart.showcaseProducts.reduce((sum, p) => sum + (parseFloat(p.price) || 0), 0);
        const total = cartTotal + defaultTotal + showcaseTotal + this.cart.shipping.cost;

        $button.html(`🔒 COMPLETE ORDER <span id="button-total">${this.formatPrice(total)}</span>`);
      }
    }

    validateForm() {
      const $field = $(this);
      $field.removeClass('error');
      $field.parent().find('.error-message').remove();

      if (!$field.val().trim() && $field.prop('required')) {
        $field.addClass('error');
      }
    }

    formatPrice(amount) {
      const numAmount = parseFloat(amount);
      if (isNaN(numAmount)) {
        return '0.00৳';
      }

      return (
        numAmount.toLocaleString('en-US', {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2,
        }) + '৳'
      );
    }

    showError(message) {
      this.showNotification(message, 'error');
    }

    showSuccess(message) {
      this.showNotification(message, 'success');
    }

    showNotification(message, type = 'info') {
      $('.checkout-notification').remove();

      const $notification = $(`
                <div class="checkout-notification checkout-notification-${type}" style="
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    padding: 15px 20px;
                    border-radius: 8px;
                    color: white;
                    font-weight: 500;
                    z-index: 10000;
                    max-width: 300px;
                    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
                    background: ${type === 'error' ? '#e74c3c' : type === 'success' ? '#27ae60' : '#3498db'};
                    animation: slideInRight 0.3s ease;
                ">
                    ${message}
                </div>
            `);

      $('body').append($notification);

      setTimeout(() => {
        $notification.fadeOut(300, function () {
          $(this).remove();
        });
      }, 5000);
    }
  }

  // Initialize when document is ready
  $(document).ready(function () {
    new CustomCheckoutWidget();
  });

  // Handle Elementor frontend
  $(window).on('elementor/frontend/init', function () {
    elementorFrontend.hooks.addAction('frontend/element_ready/custom-checkout.default', function ($scope) {
      new CustomCheckoutWidget();
    });
  });

  $('#priceCheck').on('change', function () {
    if ($(this).is(':checked')) {
      $('#message').show(); // দেখাবে
    } else {
      $('#message').hide(); // লুকাবে
    }
  });
})(jQuery);
