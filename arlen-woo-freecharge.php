<?php
   /*
   Plugin Name: Gateway for Freecharge on WooCommerce
   Plugin URI: https://www.saiarlen.com
   Description: FreeCharge WooCommerce payments gateway which enables merchants to accept payments from customers who use a FreeCharge account for online/offline transactions across all major channels.
   Version: 1.1.0
   Requires at least: 5.8
   Requires PHP: 7.4
   WC requires at least: 5.0
   WC tested up to: 9.8
   Requires Plugins: woocommerce
   Author: Saiarlen
   Author URI: https://www.saiarlen.com
   License: GPL v2 or later
   License URI: https://www.gnu.org/licenses/gpl-2.0.html
   Text Domain: arlen-woo-freecharge
   Domain Path: languages
   */
   /*
   Gateway for Freecharge on WooCommerce is free software: you can redistribute it and/or modify
   it under the terms of the GNU General Public License as published by
   the Free Software Foundation, either version 2 of the License, or
   any later version.

   Gateway for Freecharge on WooCommerce is distributed in the hope that it will be useful,
   but WITHOUT ANY WARRANTY; without even the implied warranty of
   MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
   GNU General Public License for more details.

   You should have received a copy of the GNU General Public License
   along with Gateway for Freecharge on WooCommerce. If not, see https://www.gnu.org/licenses/gpl-2.0.html.
   */

defined('ABSPATH') || exit;

class arlnwfConstants
{
    const ENCR = "sha256";
}
//Checksum Class for Json Request
class arlnwfChecksum
{
    public static function arlnwfJsonChecksum($json_decode_output, $merchantKey)
    {
        // JSON must be alphabetically serialised and must not contain null or empty values.
        $sanitizedInput = arlnwfChecksum::arlnwfSanitizeInput($json_decode_output, $merchantKey);

        // adding merchant Key
        $serializedObj = $sanitizedInput . $merchantKey;

        // Calculate Checksum for the serialized string
        return arlnwfChecksum::arlnwfCalculateChecksum($serializedObj);
    }
    
    private static function arlnwfCalculateChecksum($serializedObj)
    {
        // Use 'sha-265' for hashing
        $checksum = hash(arlnwfConstants::ENCR, $serializedObj, false);
        return $checksum;
    }
    /*   public String generateChecksum(String jsonString, String merchantKey)
    throws Exception {
    MessageDigest md;
    String plainText = jsonString.concat(merchantKey);
    try {
    md = MessageDigest.getInstance("SHA-256");
    } catch (NoSuchAlgorithmException e)
    {
    throw new Exception(); //
    }
    md.update(plainText.getBytes(Charset.defaultCharset()));
    byte[] mdbytes = md.digest();
    // convert the byte to hex format method 1
    StringBuffer checksum = new StringBuffer();
    for (int i = 0; i < mdbytes.length; i++)
    {
    checksum.append(Integer.toString((mdbytes[i] & 0xff) +
    0x100, 16).substring(1));
    }
    return checksum.toString();
    }*/

    private static function arlnwfRecursiveSort(&$array)
    {
        //json object keys alphabetically recursively sortning
        foreach ($array as &$value) {
            if (is_array($value)) {
                arlnwfChecksum::arlnwfRecursiveSort($value);
            }
        }
        return ksort($array);
    }
    private static function arlnwfSanitizeInput(array $json_decode_output, $merchantKey)
    {
        $dataWithoutNull = array_filter($json_decode_output, function ($Jout) {
            if (is_null($Jout)) {
                return false;
            }
            if (is_array($Jout)) {
                return true;
            }

            return !(trim((string) $Jout) === "");
        });

        arlnwfChecksum::arlnwfRecursiveSort($dataWithoutNull);
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
        return json_encode($dataWithoutNull, $flags);
    }
}
//End of Checksum


add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    $settings_url = admin_url('admin.php?page=wc-settings&tab=checkout&section=freecharge');
    $settings_link = '<a href="' . esc_url($settings_url) . '">' . esc_html__('Settings', 'arlen-woo-freecharge') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
});

// Declare WooCommerce HPOS (Custom Order Tables) & Block Checkout compatibility.
add_action('before_woocommerce_init', function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
});

// Register WooCommerce Blocks payment method integration.
add_action('woocommerce_blocks_loaded', function () {
    if (!class_exists('Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType')) {
        return;
    }
    require_once plugin_dir_path(__FILE__) . 'includes/class-wc-gateway-freecharge-blocks.php';
    add_action(
        'woocommerce_blocks_payment_method_type_registration',
        function ($payment_method_registry) {
            $payment_method_registry->register(new WC_Gateway_Free_Charge_Blocks());
        }
    );
});

add_action('init', function () {
    load_plugin_textdomain('arlen-woo-freecharge', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

//Plugin Init
add_action('plugins_loaded', 'arlnwfFreechargeInit', 0);

function arlnwfFreechargeInit()
{
    if (!class_exists('WC_Payment_Gateway')) {
        return;
    }

    //Woo Gateway Class
    class WC_Gateway_Free_Charge extends WC_Payment_Gateway
    {

        /** @var bool Whether or not logging is enabled */
        public static $log_enabled = false;

        /** @var WC_Logger|false Logger instance */
        public static $log = false;

        /** @var string */
        public $merchant_id = '';

        /** @var string */
        public $secret_key = '';

        /** @var string */
        public $sandbox = 'no';

        /** @var string */
        public $debug = 'no';

        /** @var string */
        public $liveurl = '';

        /** @var string */
        public $notify_url = '';

        /** @var array */
        public $msg = array('message' => '', 'class' => '');

        // core part
        public function __construct()
        {
            $this->id = 'freecharge';
            $this->icon = plugins_url('assets/freecharge-badge.svg', __FILE__);
            $this->method_title = 'Free Charge';
            $this->has_fields = true;

            $this->init_form_fields();
            $this->init_settings();

            $this->title = $this->get_option('title', '');
            $this->description = $this->get_option('description', '');
            $this->merchant_id = $this->get_option('merchant_id', '');
            $this->secret_key = $this->get_option('secret_key', '');
            $this->sandbox = $this->get_option('sandbox', 'no');
            $this->debug = $this->get_option('debug', 'no');

            $this->supports = array(
                'products',
                'refunds',
            );

            self::$log_enabled = ('yes' === $this->debug);

            if ($this->sandbox == 'yes') {
                $this->liveurl = "https://checkout-sandbox.freecharge.in/api/v1/co/pay/init";
            } else {
                $this->liveurl = "https://checkout.freecharge.in/api/v1/co/pay/init";
            }

            $this->notify_url = home_url('?wc-api=wc_gateway_free_charge');
            $this->msg['message'] = "";
            $this->msg['class'] = "";

            add_action('woocommerce_api_' . strtolower(get_class($this)), array($this, 'arlnwfFreechargeResponseCheck'));

            add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
            add_action('woocommerce_receipt_freecharge', array($this, 'receipt_page'));
        }

        /**
         * Logging method.
         * @param string|array $message
         */
        public static function log($message)
        {
            if (self::$log_enabled) {
                if (empty(self::$log)) {
                    self::$log = function_exists('wc_get_logger') ? wc_get_logger() : new WC_Logger();
                }
                if (is_array($message)) {
                    foreach ($message as $key => $value) {
                        $val_str = is_scalar($value) ? (string) $value : wp_json_encode($value);
                        $data = "Field " . htmlspecialchars((string) $key) . " is " . htmlspecialchars($val_str);
                        if (method_exists(self::$log, 'info')) {
                            self::$log->info($data, array('source' => 'freeCharge'));
                        } else {
                            self::$log->add('freeCharge', $data);
                        }
                    }
                } else {
                    if (method_exists(self::$log, 'info')) {
                        self::$log->info((string) $message, array('source' => 'freeCharge'));
                    } else {
                        self::$log->add('freeCharge', (string) $message);
                    }
                }
            }
        }

        public function init_form_fields()
        {
            $this->form_fields = array(
            'enabled' => array(
               'title' => __('Enable/Disable', 'arlen-woo-freecharge'),
               'type' => 'checkbox',
               'label' => __('Enable this module?', 'arlen-woo-freecharge'),
               'default' => 'no'),

            'sandbox' => array(
               'title' => __('Enable Sandbox?', 'arlen-woo-freecharge'),
               'type' => 'checkbox',
               'label' => __('Enable Sandbox for Free Charge Payment.', 'arlen-woo-freecharge'),
               'default' => 'no'),

            'merchant_id' => array(
               'title' => __('Merchant ID', 'arlen-woo-freecharge'),
               'type' => 'text',
               'description' => __('Merchant ID is provided with your freecharge merchant account if you did not the {ID} contact your freecharge support')),

            'secret_key' => array(
               'title' => __('Merchant Key', 'arlen-woo-freecharge'),
               'type' => 'password',
               'description' => __('The secret key can be given by freecharge account Dashboard. Use test or live for test or live mode.', 'arlen-woo-freecharge'),
            ),
            'debug' => array(
               'title' => __('Debug log', 'arlen-woo-freecharge'),
               'type' => 'checkbox',
               'description' => __('Note: this may log personal information. We recommend using this for debugging purposes only and deleting the logs when finished.', 'arlen-woo-freecharge'),
               'label' => __('Enable Debug for Free Charge Payment.', 'arlen-woo-freecharge'),
               'default' => 'no'),

            'title' => array(
               'title' => __('Title:', 'arlen-woo-freecharge'),
               'type' => 'text',
               'description' => __('This controls the title which the user sees during checkout.', 'arlen-woo-freecharge'),
               'default' => __('Freecharge | Accepts all payment modes', 'arlen-woo-freecharge')),

            'description' => array(
               'title' => __('Description:', 'arlen-woo-freecharge'),
               'type' => 'textarea',
               'description' => __('This controls the description which the user sees during checkout.', 'arlen-woo-freecharge'),
               'default' => __('Pay securely by Credit or Debit card or Internet Banking through Free Charge Secure Servers.', 'arlen-woo-freecharge')),

         );
        }
        //Admin Panel Options
        public function admin_options()
        {
            echo '<h3>' . esc_html__('Woocommerce Freecharge Payment Gateway', 'arlen-woo-freecharge') . '</h3>';
            echo '<p>' . esc_html__('Allows payments by Credit/Debit Cards, NetBanking, UPI through Freecharge', 'arlen-woo-freecharge') . '</p>';
            echo '<p><strong>' . esc_html__('Callback / Return URL:', 'arlen-woo-freecharge') . '</strong> <code>' . esc_html($this->notify_url) . '</code></p>';
            echo '<table class="form-table">';
            $this->generate_settings_html();
            echo '</table>';
        }

        /**
         * Check if the gateway is available for use.
         *
         * @return bool
         */
        public function is_available()
        {
            if (!parent::is_available()) {
                return false;
            }
            return !empty($this->merchant_id) && !empty($this->secret_key);
        }
        //There are no payment fields for Free Charge
        public function payment_fields()
        {
            if ($this->description) {
                echo wp_kses_post(wpautop(wptexturize($this->description)));
            }
        }

        //Receipt Page Message
        public function receipt_page($order)
        {
            echo '<p>' . esc_html__('Thank you for your order! please procced to pay.', 'arlen-woo-freecharge') . '</p>';
            echo $this->arlnwfOutputForm($order);
        }

        //Process the payment and return the result
        public function process_payment($order_id)
        {
            $order = wc_get_order($order_id);
            if (!$order) {
                return array('result' => 'failure');
            }
            return array('result' => 'success', 'redirect' => $order->get_checkout_payment_url(true));
        }

        //Generate Free Charge button link
        public function arlnwfOutputForm($order_id)
        {
            $order = wc_get_order($order_id);
            if (!$order) {
                return '';
            }

            $the_order_total = $order->get_total();
            $freecharge_args = array(
            'merchantTxnId' => strval($order_id),
            'amount' => $the_order_total,
            'furl' => $this->notify_url,
            'surl' => $this->notify_url,
            'merchantId' => $this->merchant_id,
            'channel' => "WEB",
         );

            $checksum = arlnwfChecksum::arlnwfJsonChecksum($freecharge_args, $this->secret_key);

            $freecharge_args_array = array();
            foreach ($freecharge_args as $key => $value) {
                $freecharge_args_array[] = '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '">' . "\n";
            }

            //add checksum
            $freecharge_args_array[] = '<input type="hidden" name="checksum" value="' . esc_attr($checksum) . '">' . "\n";

            $form = '';

            wc_enqueue_js('
               if (typeof jQuery.blockUI === "function") {
                  jQuery.blockUI({
                     message: "' . esc_js(__('Thank you for your order! We are now redirecting you to Free Charge to make payment.', 'arlen-woo-freecharge')) . '",
                     baseZ: 99999,
                     overlayCSS:
                     {
                        background: "#ffffff",
                        opacity: 0.7
                     },
                     css: {
                        padding:        "20px",
                        zindex:         "9999999",
                        width:          "65%",
                        textAlign:      "center",
                        color:          "#555",
                        border:         "1px solid #aaa",
                        backgroundColor:"#fff",
                        cursor:         "wait",
                        lineHeight:     "24px",
                        left:           "18%",
                        right:          "18%"
                     }
                  });
               }
               jQuery("#submit_freecharge_payment_form").click();
            ');

            // Get the right URL in case the test mode is enabled
            $posturl = $this->liveurl;

            $form .= '<form action="' . esc_url($posturl) . '" method="post" id="freecharge_payment_form">
            ' . implode('', $freecharge_args_array) . '
            <!-- Button Fallback -->
            <div class="payment_buttons">
            <input type="submit" class="button alt" id="submit_freecharge_payment_form" value="' . esc_attr__('Pay Now', 'arlen-woo-freecharge') . '" /> <a class="button cancel" href="' . esc_url($order->get_cancel_order_url()) . '">' . esc_html__('Cancel order & restore cart', 'arlen-woo-freecharge') . '</a>
            </div>
            </form>';
            return $form;
        }

        /**
         * Create Checksum for Server Response
         **/

        public function arlnwfChecksumResponse($args)
        {
            $hashargs = array(
                'txnId'         => isset($args['txnId']) ? $args['txnId'] : '',
                'status'        => isset($args['status']) ? $args['status'] : '',
                'metadata'      => isset($args['metadata']) ? $args['metadata'] : '',
                'merchantTxnId' => isset($args['merchantTxnId']) ? $args['merchantTxnId'] : '',
                'authCode'      => isset($args['authCode']) ? $args['authCode'] : '',
                'amount'        => isset($args['amount']) ? $args['amount'] : '',
            );

            $hash = arlnwfChecksum::arlnwfJsonChecksum($hashargs, $this->secret_key);

            return $hash;
        }

        public function arlnwfFreechargeResponseCheck()
        {
            $msg['class'] = 'error';
            $msg['message'] = "Thank you for shopping with us. However, the transaction has been declined.";
            $order = false;

            if (isset($_REQUEST['status'])) {
                $request_data = wc_clean(wp_unslash($_REQUEST));
                $this->log($request_data);

                $order_id = isset($request_data['merchantTxnId']) ? absint($request_data['merchantTxnId']) : 0;

                if ($order_id > 0) {
                    try {
                        $order = wc_get_order($order_id);
                        if ($order) {
                            $order_status = strtolower((string) $request_data['status']);
                            $error_code   = isset($request_data['errorCode']) ? $request_data['errorCode'] : '';
                            $error_msg    = isset($request_data['errorMessage']) ? $request_data['errorMessage'] : '';
                            $checksum     = isset($request_data['checksum']) ? $request_data['checksum'] : '';
                            $txn_id       = isset($request_data['txnId']) ? $request_data['txnId'] : '';
                            $transauthorised = false;

                            if ($order->get_status() !== 'completed') {

                                // Check if User Click back to merchant link ( There is no Checksum to verify )
                                if ($order_status === "failed" && $error_code === "E704") {
                                    $msg['message'] = 'Payment was cancelled. Reason: ' . $error_msg;
                                    $msg['class'] = 'error';
                                } elseif ($checksum !== '' && hash_equals($this->arlnwfChecksumResponse($request_data), (string) $checksum)) {

                                    // Verify response using checksum
                                    if ($order_status === "completed") {
                                        $transauthorised = true;
                                        $msg['message'] = "Thank you for shopping with us. Your account has been charged and your transaction is successful. We will be shipping your order to you soon.";
                                        $msg['class'] = 'success';
                                        if ($order->get_status() !== 'processing') {
                                            $order->payment_complete($txn_id);
                                            $order->add_order_note('Free Charge payment successful<br/>Ref Number: ' . sanitize_text_field($txn_id));
                                            if (function_exists('WC') && WC()->cart) {
                                                WC()->cart->empty_cart();
                                            }
                                        }
                                    } elseif ($order_status === "failed" && $error_code === "E005") {
                                        $msg['message'] = 'Server Error , Please use other payment gateway.';
                                        $msg['class'] = 'error';
                                    } else {
                                        $msg['class'] = 'error';
                                        $msg['message'] = "Thank you for shopping with us. However, the transaction has been declined.";
                                    }
                                } else {
                                    $msg['class'] = 'error';
                                    $msg['message'] = "Security Error. Illegal access detected.";
                                }
                            }

                            if ($transauthorised === false) {
                                $order->update_status('failed');
                                $order->add_order_note('Failed');
                                $order->add_order_note($msg['message']);
                            }
                        }
                    } catch (Exception $e) {
                        $msg['class'] = 'error';
                        $msg['message'] = "Thank you for shopping with us. However, the transaction has been declined.";
                    }
                }
            }

            if (function_exists('wc_add_notice')) {
                wc_add_notice($msg['message'], $msg['class']);
            }

            //redirect_URL
            $redirect_url = $order ? $this->get_return_url($order) : wc_get_checkout_url();
            wp_safe_redirect($redirect_url);

            exit;
        }

        /**
         * Can the order be refunded via FreeCharge?
         * @param  WC_Order $order
         * @return bool
         */
        public function can_refund_order($order)
        {
            return $order && $order->get_transaction_id();
        }

        /**
         * Process a refund if supported.
         * @param  int    $order_id
         * @param  float  $amount
         * @param  string $reason
         * @return bool True or false based on success, or a WP_Error object
         */

        public function process_refund($order_id, $amount = null, $reason = '')
        {
            if (empty($amount) || (float) $amount <= 0) {
                return new WP_Error('error', __('Refund amount must be greater than zero.', 'arlen-woo-freecharge'));
            }

            $order = wc_get_order($order_id);

            if (!$this->can_refund_order($order)) {
                $this->log('Refund Failed: No transaction ID');
                return new WP_Error('error', __('Refund Failed: No transaction ID', 'woocommerce'));
            }
            include_once 'refund.php';
            WC_Gateway_Free_Charge_Refund::$merchantId = $this->merchant_id;

            WC_Gateway_Free_Charge_Refund::$secertkey = $this->secret_key;

            $result = WC_Gateway_Free_Charge_Refund::refund_order($order, $amount, $this->sandbox);

            if (is_wp_error($result)) {
                $this->log('Refund Failed: ' . $result->get_error_message());
                return new WP_Error('error', $result->get_error_message());
            }

            $this->log('Refund Result: ' . wp_json_encode($result));

            $refund_status = isset($result['status']) ? strtolower((string) $result['status']) : '';
            if ($refund_status === 'success' || $refund_status === 'initiated') {
                $refunded_amount = isset($result['refundedAmount']) ? $result['refundedAmount'] : $amount;
                $refund_txn_id   = isset($result['refundTxnId']) ? $result['refundTxnId'] : '';
                $order->add_order_note(sprintf(__('Refund Initiated. Amount: %s - Refund ID: %s', 'woocommerce'), $refunded_amount, $refund_txn_id));
                return true;
            }

            return isset($result['errorCode']) ? new WP_Error('error', isset($result['errorMessage']) ? $result['errorMessage'] : __('Refund failed.', 'woocommerce')) : false;
        }
    }

    //Add the Gateway to WooCommerce
    function arlnwf_woocommerce_add_freecharge_gateway($methods)
    {
        $methods[] = 'WC_Gateway_Free_Charge';

        return $methods;
    }

    add_filter('woocommerce_payment_gateways', 'arlnwf_woocommerce_add_freecharge_gateway');
}
