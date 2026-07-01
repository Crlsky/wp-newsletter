<?php
/**
 * Plugin Name: WP Newsletter
 * Description: Integracja WPForms Lite z GetResponse i kuponami WooCommerce.
 * Version: 1.0.0
 * Author: swieciochowski.pl
 */

if (!defined('ABSPATH')) {
    exit;
}

define('WPNEWSLETTER_WPFORMS_FORM_ID', 981);
define('WPNEWSLETTER_WPFORMS_EMAIL_FIELD_ID', 2);

require_once __DIR__ . '/includes/class-wpn-logger.php';
require_once __DIR__ . '/includes/class-getresponse.php';
require_once __DIR__ . '/includes/class-coupon-generator.php';
require_once __DIR__ . '/includes/class-mailer.php';
require_once __DIR__ . '/includes/class-unsubscribe.php';

new Wpn_Unsubscribe();

add_action('wpforms_process_complete', 'wpnewsletter_handle_wpforms_submit', 10, 4);

function wpnewsletter_handle_wpforms_submit($fields, $entry, $form_data, $entry_id): void {
    $logger = new Wpn_Logger();

    $form_id = isset($form_data['id']) ? (int) $form_data['id'] : 0;

    if ($form_id !== (int) WPNEWSLETTER_WPFORMS_FORM_ID) {
        return;
    }

    $email = wpnewsletter_get_field_value($fields, WPNEWSLETTER_WPFORMS_EMAIL_FIELD_ID);

    if (!is_string($email) || !is_email($email)) {
        $logger->warning('Odrzucono nieprawidłowy email z formularza.', [
            'form_id' => $form_id,
            'email' => is_string($email) ? $email : null,
        ]);
        return;
    }

    try {
        $getResponse = new Wpn_GetResponse_Api($logger);
        $getResponse->add_contact($email);
    } catch (Throwable $e) {
        $logger->error('Błąd GetResponse podczas dodawania kontaktu.', [
            'email' => $email,
            'form_id' => $form_id,
            'error' => $e->getMessage(),
        ]);
    }

    try {
        $generator = new Wc_Coupon_Generator($logger);

        $couponDiscount = $generator->generate($email, 'percent', 50, 1, 0, 'newsletter_50');

        $mailer = new Wpn_Mailer();
        $mailer->send_coupon_email($email, $couponDiscount);

        $logger->info('Wysłano kupon e-mail.', [
            'email' => $email,
            'form_id' => $form_id,
            'coupon_id' => $couponDiscount->get_id(),
        ]);
    } catch (Throwable $e) {
        $logger->error('Błąd generowania kuponu lub wysyłki maila.', [
            'email' => $email,
            'form_id' => $form_id,
            'error' => $e->getMessage(),
        ]);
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
