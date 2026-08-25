<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render the WooCommerce order metabox for the Lite shipment workflow.
 */
class Woo_Zo_Myeasy_Lite_Order_Metabox
{
    protected $repository;
    protected $show_upgrade_note;

    /**
     * Store the repository used to load and initialize order rows.
     */
    public function __construct($repository, $show_upgrade_note = true)
    {
        $this->repository = $repository;
        $this->show_upgrade_note = (bool) $show_upgrade_note;
    }

    /**
     * Output the complete order metabox markup and saved values.
     */
    public function render($post)
    {
        $order_id = 0;
        if ($post instanceof WP_Post) {
            $order_id = (int) $post->ID;
        } elseif (is_object($post) && method_exists($post, 'get_id')) {
            $order_id = (int) $post->get_id();
        } elseif (is_object($post) && isset($post->ID)) {
            $order_id = (int) $post->ID;
        }

        if ($order_id <= 0) {
            echo '<p>' . esc_html__('Order context could not be resolved.', 'woo-zo-myeasy-lite') . '</p>';

            return;
        }

        $row = $this->repository->ensure_order_row($order_id);
        $print_icon = plugins_url('../assets/images/print.svg', __FILE__);
        $track_icon = plugins_url('../assets/images/barcode-alt.svg', __FILE__);
        $delete_icon = plugins_url('../assets/images/trash-alt.svg', __FILE__);
        $comment_icon = plugins_url('../assets/images/pencil-alt.svg', __FILE__);
        $info_icon = plugins_url('../assets/images/info-circle.svg', __FILE__);
        ?>
        <div id="woo-zo-myeasy-lite-metabox" data-plugin="woo-zo-myeasy-lite" data-order-id="<?php echo esc_attr($order_id); ?>">
            <div class="woo-zo-myel-summary">
                <div class="woo-zo-myel-summary-row">
                    <span class="woo-zo-myel-summary-label"><?php esc_html_e('Reference', 'woo-zo-myeasy-lite'); ?></span>
                    <span class="woo-zo-myel-reference-wrap">
                        <?php if (!empty($row['reference'])) : ?>
                            <a class="woo-zo-myel-reference-link woo-zo-myel-reference" href="<?php echo esc_url('https://www.easymail.gr/web-tracking?' . rawurlencode($row['reference'])); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($row['reference']); ?></a>
                        <?php else : ?>
                            <span class="woo-zo-myel-reference"></span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="woo-zo-myel-summary-row">
                    <span class="woo-zo-myel-summary-label"><?php esc_html_e('Tracking Status', 'woo-zo-myeasy-lite'); ?></span>
                    <span class="woo-zo-myel-tracking"><?php echo esc_html(trim($row['order_delivery_status'] . ' ' . $row['order_delivery_history'])); ?></span>
                </div>
            </div>

            <div class="woo-zo-myel-field-stack">
                <label class="woo-zo-myel-checkline"><input type="checkbox" class="woo-zo-myel-field" data-field="cod" <?php checked((int) $row['cod'], 1); ?>> <?php esc_html_e('COD', 'woo-zo-myeasy-lite'); ?></label>

                <div class="woo-zo-myel-inline-grid">
                    <label class="woo-zo-myel-field-box">
                        <span class="woo-zo-myel-field-label"><?php esc_html_e('Parcels', 'woo-zo-myeasy-lite'); ?></span>
                        <input type="number" min="1" max="150" class="small-text woo-zo-myel-field" data-field="parcels" value="<?php echo esc_attr((int) $row['parcels']); ?>">
                    </label>
                    <label class="woo-zo-myel-field-box">
                        <span class="woo-zo-myel-field-label"><?php esc_html_e('Weight', 'woo-zo-myeasy-lite'); ?></span>
                        <input type="text" class="small-text woo-zo-myel-field" data-field="weight" value="<?php echo esc_attr($row['weight']); ?>">
                    </label>
                </div>

                <label class="woo-zo-myel-checkline"><input type="checkbox" class="woo-zo-myel-field" data-field="sat" <?php checked((int) $row['sat'], 1); ?>> <?php esc_html_e('Saturday Delivery', 'woo-zo-myeasy-lite'); ?></label>
                <label class="woo-zo-myel-comment-field" for="woo-zo-myel-comment">
                    <span class="woo-zo-myel-field-label woo-zo-myel-field-label-icon">
                        <img src="<?php echo esc_url($comment_icon); ?>" alt="" aria-hidden="true" class="woo-zo-myel-button-icon">
                        <?php esc_html_e('Comment', 'woo-zo-myeasy-lite'); ?>
                    </span>
                    <textarea id="woo-zo-myel-comment" maxlength="100" class="widefat woo-zo-myel-field" data-field="comment"><?php echo esc_textarea($row['comment']); ?></textarea>
                </label>
            </div>

            <div class="woo-zo-myel-actions">
                <button type="button" class="button button-primary woo-zo-myel-action woo-zo-myel-action-primary" data-action="create_print">
                    <img src="<?php echo esc_url($print_icon); ?>" alt="" aria-hidden="true" class="woo-zo-myel-button-icon">
                    <span><?php esc_html_e('Create & Print Voucher', 'woo-zo-myeasy-lite'); ?></span>
                </button>
                <div class="woo-zo-myel-actions-secondary">
                    <button type="button" class="button woo-zo-myel-action woo-zo-myel-action-track" data-action="track">
                        <img src="<?php echo esc_url($track_icon); ?>" alt="" aria-hidden="true" class="woo-zo-myel-button-icon">
                        <span><?php esc_html_e('Track Voucher', 'woo-zo-myeasy-lite'); ?></span>
                    </button>
                    <button type="button" class="button woo-zo-myel-action woo-zo-myel-action-cancel" data-action="cancel">
                        <img src="<?php echo esc_url($delete_icon); ?>" alt="" aria-hidden="true" class="woo-zo-myel-button-icon">
                        <span><?php esc_html_e('Cancel Voucher', 'woo-zo-myeasy-lite'); ?></span>
                    </button>
                </div>
            </div>
            <?php if ($this->show_upgrade_note) : ?>
                <div class="woo-zo-myel-upgrade-note">
                    <p class="woo-zo-myel-upgrade-note-main">
                        <img src="<?php echo esc_url($info_icon); ?>" alt="" aria-hidden="true" class="woo-zo-myel-button-icon">
                        <span><?php esc_html_e('Upgrade now and send automated email with the voucher number. Track your orders via CRON and mass print multiple vouchers in a few clicks.', 'woo-zo-myeasy-lite'); ?></span>
                    </p>
                    <p class="woo-zo-myel-upgrade-note-link">
                        <a href="<?php echo esc_url(woo_zo_myeasy_lite_get_pro_url()); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('You can find the Pro version here.', 'woo-zo-myeasy-lite'); ?></a>
                    </p>
                </div>
            <?php endif; ?>
            <div class="woo-zo-myel-loading" role="status" aria-live="polite" hidden>
                <span class="woo-zo-myel-loading-circle" aria-hidden="true"></span>
                <span><?php esc_html_e('Processing request...', 'woo-zo-myeasy-lite'); ?></span>
            </div>
            <div class="woo-zo-myel-message"></div>
        </div>
        <?php
    }
}
