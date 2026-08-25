<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render and process the Lite plugin settings page.
 */
class Woo_Zo_Myeasy_Lite_Settings
{
    protected $options;
    protected $pdf_manager;

    /**
     * Store the option and PDF management services used by the settings screen.
     */
    public function __construct($options, $pdf_manager)
    {
        $this->options = $options;
        $this->pdf_manager = $pdf_manager;
    }

    /**
     * Process submitted settings and render the full settings page UI.
     */
    public function render_page()
    {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        if (isset($_POST['woo_zo_myeasy_lite_save_settings']) && check_admin_referer('woo_zo_myeasy_lite_save_settings')) {
            $environment = sanitize_key(wp_unslash($_POST['environment'] ?? 'production'));
            $this->options->set('environment', in_array($environment, array('production', 'development'), true) ? $environment : 'production');
            $this->options->set('api_username', sanitize_text_field(wp_unslash($_POST['api_username'] ?? '')));
            $this->options->set('api_password', sanitize_text_field(wp_unslash($_POST['api_password'] ?? '')));
            $print_template = sanitize_key(wp_unslash($_POST['print_template'] ?? 'a4'));
            $this->options->set('print_template', in_array($print_template, array('a4', 'a6', 'envelope'), true) ? $print_template : 'a4');
            echo '<div class="notice notice-success"><p>' . esc_html__('Settings saved.', 'woo-zo-myeasy-lite') . '</p></div>';
        }

        $settings = $this->options->all();
        $logo_url = Woo_Zo_Myeasy_Lite_URL . 'assets/images/logo-256x256.png';
        $save_icon = Woo_Zo_Myeasy_Lite_URL . 'assets/images/save.svg';
        $info_icon = Woo_Zo_Myeasy_Lite_URL . 'assets/images/info-circle.svg';
        ?>
        <div class="wrap woocommerce">
            <div class="woo-zo-myel-header">
                <img src="<?php echo esc_url($logo_url); ?>" alt="<?php esc_attr_e('MyEasy Lite', 'woo-zo-myeasy-lite'); ?>" class="woo-zo-myel-logo">
                <div class="woo-zo-myel-header-copy">
                    <h1><?php esc_html_e('MyEasy Lite', 'woo-zo-myeasy-lite'); ?></h1>
                    <p><?php esc_html_e('Single-order shipment workflow for WooCommerce with a clean upgrade path to the full Pro feature set.', 'woo-zo-myeasy-lite'); ?></p>
                </div>
            </div>
            <form method="post">
                <?php wp_nonce_field('woo_zo_myeasy_lite_save_settings'); ?>
                <div class="woo-zo-myel-settings-panels">
                    <div class="woo-zo-myel-panel">
                        <div class="woo-zo-myel-panel-header">
                            <h2><?php esc_html_e('Credentials', 'woo-zo-myeasy-lite'); ?></h2>
                            <p><?php esc_html_e('Store the Easy Mail SOAP credentials required to create, print, and track vouchers.', 'woo-zo-myeasy-lite'); ?></p>
                        </div>
                        <table class="form-table">
                            <tr><th><label for="environment"><?php esc_html_e('Environment', 'woo-zo-myeasy-lite'); ?></label></th><td><select name="environment" id="environment"><option value="production" <?php selected($settings['environment'], 'production'); ?>><?php esc_html_e('Production', 'woo-zo-myeasy-lite'); ?></option><option value="development" <?php selected($settings['environment'], 'development'); ?>><?php esc_html_e('Development / Test', 'woo-zo-myeasy-lite'); ?></option></select><p class="description"><?php esc_html_e('Easy Mail provides separate credentials for the test and production environments. Update the credentials when switching environments.', 'woo-zo-myeasy-lite'); ?></p></td></tr>
                            <tr><th><label for="api_username"><?php esc_html_e('API Username', 'woo-zo-myeasy-lite'); ?></label></th><td><input class="regular-text" type="text" name="api_username" id="api_username" value="<?php echo esc_attr($settings['api_username']); ?>"></td></tr>
                            <tr><th><label for="api_password"><?php esc_html_e('API Password', 'woo-zo-myeasy-lite'); ?></label></th><td><input class="regular-text" type="password" name="api_password" id="api_password" value="<?php echo esc_attr($settings['api_password']); ?>" autocomplete="new-password"></td></tr>
                        </table>
                    </div>

                    <div class="woo-zo-myel-panel">
                        <div class="woo-zo-myel-panel-header">
                            <h2><?php esc_html_e('Voucher Settings', 'woo-zo-myeasy-lite'); ?></h2>
                            <p><?php esc_html_e('Configure the single-order voucher tools and the Easy Mail print template used when generating labels.', 'woo-zo-myeasy-lite'); ?></p>
                        </div>
                        <table class="form-table">
                            <tr><th><label for="print_template"><?php esc_html_e('Paper Format', 'woo-zo-myeasy-lite'); ?></label></th><td><select name="print_template" id="print_template"><option value="a4" <?php selected($settings['print_template'], 'a4'); ?>><?php esc_html_e('A4', 'woo-zo-myeasy-lite'); ?></option><option value="a6" <?php selected($settings['print_template'], 'a6'); ?>><?php esc_html_e('A6', 'woo-zo-myeasy-lite'); ?></option><option value="envelope" <?php selected($settings['print_template'], 'envelope'); ?>><?php esc_html_e('Envelope', 'woo-zo-myeasy-lite'); ?></option></select><p class="description"><?php esc_html_e('Choose an Easy Mail PDF format supported by the Shipping web service.', 'woo-zo-myeasy-lite'); ?></p></td></tr>
                        </table>
                    </div>

                    <div class="woo-zo-myel-panel">
                        <div class="woo-zo-myel-panel-header">
                            <h2><?php esc_html_e('PDF Settings', 'woo-zo-myeasy-lite'); ?></h2>
                            <p><?php esc_html_e('Manage the locally generated voucher PDFs stored in the WordPress uploads folder.', 'woo-zo-myeasy-lite'); ?></p>
                        </div>
                        <table class="form-table">
                            <tr><th><?php esc_html_e('Generated PDFs', 'woo-zo-myeasy-lite'); ?></th><td><p><?php /* translators: %d: Number of stored PDF files. */ echo esc_html(sprintf(__('Stored files: %d', 'woo-zo-myeasy-lite'), $this->pdf_manager->count_files())); ?></p><p><button type="button" class="button" id="woo-zo-myel-clear-pdfs"><?php esc_html_e('Clear Generated PDFs', 'woo-zo-myeasy-lite'); ?></button></p></td></tr>
                        </table>
                    </div>

                    <div class="woo-zo-myel-panel woo-zo-myel-panel-accent">
                        <div class="woo-zo-myel-panel-header">
                            <h2><?php esc_html_e('Lite vs Pro', 'woo-zo-myeasy-lite'); ?></h2>
                            <p><?php esc_html_e('The Lite version already covers the single-order workflow. Use this table to see exactly what expands in Pro.', 'woo-zo-myeasy-lite'); ?></p>
                        </div>
                        <div class="woo-zo-myel-panel-body">
                            <table class="woo-zo-myel-pro-table">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e('Feature / Function', 'woo-zo-myeasy-lite'); ?></th>
                                        <th><?php esc_html_e('Lite', 'woo-zo-myeasy-lite'); ?></th>
                                        <th><?php esc_html_e('Pro', 'woo-zo-myeasy-lite'); ?></th>
                                        <th><?php esc_html_e('Description', 'woo-zo-myeasy-lite'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><?php esc_html_e('Create & Print Voucher', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Create a shipment from the order screen and open the generated PDF label in a new tab for immediate printing.', 'woo-zo-myeasy-lite'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><?php esc_html_e('Remote Voucher Cancellation', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Cancel a voucher remotely using the voucher number returned by Easy Mail.', 'woo-zo-myeasy-lite'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><?php esc_html_e('Manual Tracking', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Request and store the latest carrier tracking message manually from the order page.', 'woo-zo-myeasy-lite'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><?php esc_html_e('Order Page Shipment Options', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Edit COD, parcels, weight, comment and other supported carrier options inline on each order.', 'woo-zo-myeasy-lite'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><?php esc_html_e('Print Template Choice', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Select A4, A6, or envelope PDF output from the plugin settings.', 'woo-zo-myeasy-lite'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><?php esc_html_e('Manual PDF Cleanup', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Delete all locally stored generated PDFs from the settings page whenever you want.', 'woo-zo-myeasy-lite'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><?php esc_html_e('Mass Printing', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('No', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Print multiple selected orders in batches and generate one final merged PDF file.', 'woo-zo-myeasy-lite'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><?php esc_html_e('CRON Tracking', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('No', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Run scheduled tracking updates through a tokenized endpoint and optional server cron job.', 'woo-zo-myeasy-lite'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><?php esc_html_e('Automatic Status Changes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('No', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Update WooCommerce order statuses automatically when shipments are created, delivered, or marked late.', 'woo-zo-myeasy-lite'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><?php esc_html_e('Customer Emails', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('No', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Yes', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Send in-transit and thank-you emails using WooCommerce email classes and automation rules.', 'woo-zo-myeasy-lite'); ?></td>
                                    </tr>
                                    <tr>
                                        <td><?php esc_html_e('Automatic PDF Cleanup', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Manual only', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Automatic + Manual', 'woo-zo-myeasy-lite'); ?></td>
                                        <td><?php esc_html_e('Delete old generated PDF files automatically after the number of days you configure.', 'woo-zo-myeasy-lite'); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                            <div class="woo-zo-myel-upgrade-note woo-zo-myel-upgrade-note-settings">
                                <p class="woo-zo-myel-upgrade-note-main">
                                    <img src="<?php echo esc_url($info_icon); ?>" alt="" aria-hidden="true" class="woo-zo-myel-button-icon">
                                    <span><?php esc_html_e('Upgrade now and send automated email with the voucher number. Track your orders via CRON and mass print multiple vouchers in a few clicks.', 'woo-zo-myeasy-lite'); ?></span>
                                </p>
                                <p class="woo-zo-myel-upgrade-note-link">
                                    <a href="<?php echo esc_url(woo_zo_myeasy_lite_get_pro_url()); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('You can find the Pro version here.', 'woo-zo-myeasy-lite'); ?></a>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                <p><button type="submit" class="button button-primary woo-zo-myel-settings-submit" name="woo_zo_myeasy_lite_save_settings" value="1"><img src="<?php echo esc_url($save_icon); ?>" alt="" aria-hidden="true" class="woo-zo-myel-button-icon"> <span><?php esc_html_e('Save Settings', 'woo-zo-myeasy-lite'); ?></span></button></p>
            </form>
            <div id="woo-zo-myel-settings-message"></div>
        </div>
        <?php
    }
}
