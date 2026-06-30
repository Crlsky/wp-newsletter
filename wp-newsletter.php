<?php
/**
 * Plugin Name: WP Newsletter
 * Description: Integracja WPForms Lite z GetResponse i kuponami WooCommerce.
 * Version: 1.0.0
 * Author: Cremini
 */

if (!defined('ABSPATH')) {
    exit;
}

define('WPNEWSLETTER_WPFORMS_FORM_ID', 0);
define('WPNEWSLETTER_WPFORMS_EMAIL_FIELD_ID', 0);
define('WPNEWSLETTER_WPFORMS_CHECKBOX_FIELD_ID', 0);

require_once __DIR__ . '/includes/class-getresponse.php';
require_once __DIR__ . '/includes/class-coupon-generator.php';
require_once __DIR__ . '/includes/class-mailer.php';

add_action('wpforms_process_complete', 'wpnewsletter_handle_wpforms_submit', 10, 4);

function wpnewsletter_handle_wpforms_submit($fields, $entry, $form_data, $entry_id): void {
    $form_id = isset($form_data['id']) ? (int) $form_data['id'] : 0;

    if ($form_id !== (int) WPNEWSLETTER_WPFORMS_FORM_ID) {
        return;
    }

    $email = wpnewsletter_get_field_value($fields, WPNEWSLETTER_WPFORMS_EMAIL_FIELD_ID);
    $checkbox = wpnewsletter_get_field_value($fields, WPNEWSLETTER_WPFORMS_CHECKBOX_FIELD_ID);

    if (!is_string($email) || !is_email($email)) {
        error_log('WP Newsletter: nieprawidłowy email w formularzu ' . $form_id);
        return;
    }

    if (empty($checkbox)) {
        error_log('WP Newsletter: checkbox nie został zaznaczony dla emaila ' . $email);
        return;
    }

    try {
        $getResponse = new GetResponse_Api();
        $getResponse->add_contact($email);
    } catch (Throwable $e) {
        error_log('WP Newsletter: błąd GetResponse dla ' . $email . ' - ' . $e->getMessage());
    }

    try {
        $generator = new Wp_Coupon_Generator();

        $couponFixed = $generator->generate($email, 'fixed_cart', 50, 1, 0, 'fixed_50');
        $couponPercent = $generator->generate($email, 'percent', 10, 0, 0, 'percent_10');

        $mailer = new Cremini_Mailer();
        $mailer->send_coupon_email($email, $couponPercent, $couponFixed);
    } catch (Throwable $e) {
        error_log('WP Newsletter: błąd generowania kuponów lub wysyłki maila dla ' . $email . ' - ' . $e->getMessage());
    }
}

function wpnewsletter_get_field_value(array $fields, int $field_id): mixed {
    foreach ($fields as $field) {
        if ((int) ($field['id'] ?? 0) === $field_id) {
            if (isset($field['value'])) {
                return $field['value'];
            }

            if (isset($field['value_raw'])) {
                return $field['value_raw'];
            }

            return null;
        }
    }

    return null;
}
