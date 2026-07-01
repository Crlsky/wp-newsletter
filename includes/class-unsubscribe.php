<?php
// includes/class-unsubscribe.php

if (!defined('ABSPATH')) exit;

class Wpn_Unsubscribe {

    public function __construct(
        private Wpn_GetResponse_Api $getResponse = new Wpn_GetResponse_Api()
    ) {
        add_action('init',              [$this, 'register_rewrite_rule']);
        add_filter('query_vars',        [$this, 'register_query_var']);
        add_action('template_redirect', [$this, 'handle']);
    }

    public function register_rewrite_rule(): void {
        add_rewrite_rule('^unsubscribe-coupon/?', 'index.php?unsubscribe_coupon=1', 'top');
    }

    public function register_query_var(array $vars): array {
        $vars[] = 'unsubscribe_coupon';
        return $vars;
    }

    public function handle(): void {
        if (intval(get_query_var('unsubscribe_coupon')) !== 1) {
            return;
        }

        if (!class_exists('WC_Coupon')) {
            $this->render_page('Błąd systemu', 'WooCommerce jest nieaktywny.');
            return;
        }

        $token = sanitize_text_field($_GET['token'] ?? '');
        if (!$token) {
            $this->render_page('Brak tokenu', 'Nie otrzymano żadnego tokenu wypisu.');
            return;
        }

        $query = new WP_Query([
            'post_type'      => 'shop_coupon',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => [[
                'key'   => '_unsubscribe_token',
                'value' => $token,
            ]]
        ]);

        if (empty($query->posts)) {
            $this->render_page('Nie znaleziono', 'Nie odnaleziono kuponu powiązanego z tym linkiem.');
            return;
        }

        $coupon_id = (int) $query->posts[0];

        $email = get_post_meta($coupon_id, '_generated_for_email', true);
        if ($email) {
            $this->getResponse->remove_contact($email);

            wp_update_post(['ID' => $coupon_id, 'post_status' => 'draft']);
            delete_post_meta($coupon_id, '_unsubscribe_token');
            delete_post_meta($coupon_id, '_generated_for_email');
            delete_post_meta($coupon_id, '_generated_for_email_fixed_50');

            $this->render_page('Wypisano pomyślnie', 'Twój adres e-mail został usunięty z listy subskrybentów, a powiązany kupon dezaktywowano.');
            return;
        }

        $this->render_page('Błąd', 'Nie można było znaleźć adresu e-mail powiązanego z tym kuponem.');
    }

    private function render_page(string $title, string $message): void {
        status_header(200);
        ?>
        <!DOCTYPE html>
        <html lang="pl">
        <head>
            <meta charset="UTF-8">
            <title><?php echo esc_html($title); ?></title>
            <meta name="viewport" content="width=device-width, initial-scale=1">
        </head>
        <body style="font-family:Arial,sans-serif;background:#f5f5f5;padding:40px;">
        <div style="max-width:620px;margin:0 auto;background:#fff;padding:40px;border-radius:12px;
                    box-shadow:0 4px 14px rgba(0,0,0,.08);text-align:center;">
            <h2><?php echo esc_html($title); ?></h2>
            <p style="font-size:17px;line-height:1.6;"><?php echo wp_kses_post($message); ?></p>
            <a href="<?php echo esc_url(home_url()); ?>"
               style="display:inline-block;margin-top:25px;padding:10px 22px;background:#8C383C;
                      color:#fff;text-decoration:none;border-radius:6px;">
                Powrót na stronę główną
            </a>
        </div>
        </body>
        </html>
        <?php
        exit;
    }
}
