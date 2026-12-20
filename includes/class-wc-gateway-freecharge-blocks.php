<?php
/**
 * WooCommerce Blocks integration for Freecharge Payment Gateway.
 *
 * @package ArlenWooFreecharge
 */

defined('ABSPATH') || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Freecharge Blocks payment method integration.
 */
final class WC_Gateway_Free_Charge_Blocks extends AbstractPaymentMethodType
{
    /**
     * Payment method name/id.
     *
     * @var string
     */
    protected $name = 'freecharge';

    /**
     * Initializes the payment method type.
     */
    public function initialize()
    {
        $this->settings = get_option('woocommerce_freecharge_settings', array());
    }

    /**
     * Returns if this payment method should be active.
     *
     * @return bool
     */
    public function is_active()
    {
        $enabled     = isset($this->settings['enabled']) ? $this->settings['enabled'] : 'no';
        $merchant_id = isset($this->settings['merchant_id']) ? trim((string) $this->settings['merchant_id']) : '';
        $secret_key  = isset($this->settings['secret_key']) ? trim((string) $this->settings['secret_key']) : '';

        return ('yes' === $enabled) && ($merchant_id !== '') && ($secret_key !== '');
    }

    /**
     * Returns an array of scripts/handles to be registered for this payment method.
     *
     * @return array
     */
    public function get_payment_method_script_handles()
    {
        wp_register_script(
            'arlen-woo-freecharge-blocks',
            plugins_url('../assets/freecharge-blocks.js', __FILE__),
            array('wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities', 'wp-i18n'),
            '1.1.0',
            true
        );

        return array('arlen-woo-freecharge-blocks');
    }

    /**
     * Returns an array of key=>value pairs of data made available to the payment methods script.
     *
     * @return array
     */
    public function get_payment_method_data()
    {
        return array(
            'title'       => $this->get_setting('title', __('Freecharge | Accepts all payment modes', 'arlen-woo-freecharge')),
            'description' => $this->get_setting('description', __('Pay securely by Credit or Debit card, NetBanking, or UPI through Free Charge Secure Servers.', 'arlen-woo-freecharge')),
            'icon'        => plugins_url('../assets/freecharge-badge.svg', __FILE__),
            'supports'    => array('products', 'refunds'),
        );
    }
}
