<?php

class Cremini_Mailer {
    public function send_coupon_email(string $email, WC_Coupon $couponPercentage, WC_Coupon $couponFixedPrice): void {
        $coupon_id = $couponPercentage->get_id();
        $coupon_code_percentage = $couponPercentage->get_code();
        $coupon_fixed_price_code = $couponFixedPrice->get_code();

        $unsubscribe_url = $this->get_unsubscribe_url($coupon_id);
        
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: EmpiriaSpa <sklep@empiriaspa.pl>',
            'List-Unsubscribe: <' . $unsubscribe_url . '>',
            'List-Unsubscribe-Post: List-Unsubscribe=One-Click'
        ];

        $html = $this->get_new_coupon_html_from_file($coupon_code_percentage, $coupon_fixed_price_code, $unsubscribe_url);

        wp_mail(
            $email,
            'EmpiriaSpa - Dziekujemy za zaufanie!',
            $html,
            $headers
        );    
    }

    private function get_new_coupon_html_from_file(string $coupon_code_percentage, string $coupon_fixed_price_code, string $unsubscribe_url): string {
        $template_path = __DIR__ . '/../templates/email_template.html';

        if (!file_exists($template_path)) {
            error_log('Nie znaleziono szablonu email: ' . $template_path);
            return $this->get_new_coupon_html($coupon_code_percentage, $coupon_fixed_price_code, $unsubscribe_url);
        }

        $template = file_get_contents($template_path);
        $html = str_replace('{{UNSUBSCRIBE_URL}}', $unsubscribe_url, $template);
        $html = str_replace('{{COUPON_CODE_FIXED_PRICE}}', $coupon_fixed_price_code, $html);
        $html = str_replace('{{COUPON_CODE_PERCENTAGE}}', $coupon_code_percentage, $html);

        return $html;
    }

    private function get_new_coupon_html(string $coupon_code_percentage, string $coupon_fixed_price_code, string $unsubscribe_url): string {
        ob_start(); ?>

        <div style="max-width:620px;margin:0 auto;font-family:Arial,sans-serif;color:#000;">
            <div style="text-align:center;margin-bottom:20px;">
                <img src="https://cremini.com.pl/wp-content/uploads/2024/05/Cremini.png"
                    style="max-width:160px;height:auto;">
            </div>

            <div style="background:#fff;padding:25px;border-radius:8px;border:1px solid #e1e1e1;text-align:center;">
                
                <p style="font-size:14px;color:#555;margin:0 0 10px;">
                    Dziękujemy za zapisanie się do naszego newslettera! 💌
                </p>

                <h2 style="color:#8C383C;font-size:24px;margin-top:5px;">
                    Oto Twoje kupony rabatowe
                </h2>

                <p style="font-size:16px;line-height:1.6;">
                    Skorzystaj z <strong>kuponu -10% rabatu</strong> na całe zamówienie:
                </p>

                <div style="margin:25px 0;">
                    <span style="display:inline-block;background:#fff4f5;padding:14px 28px;font-size:22px;
                                font-weight:bold;letter-spacing:2px;border-radius:6px;border:2px dashed #8C383C;color:#8C383C;">
                        <?= esc_html($coupon_code_percentage) ?>
                    </span>
                </div>

                <p style="font-size:16px;line-height:1.6;">
                    Oraz <strong>kupon stały 50 zł</strong>:
                </p>

                <div style="margin:25px 0;">
                    <span style="display:inline-block;background:#fff4f5;padding:14px 28px;font-size:22px;
                                font-weight:bold;letter-spacing:2px;border-radius:6px;border:2px dashed #8C383C;color:#8C383C;">
                        <?= esc_html($coupon_fixed_price_code) ?>
                    </span>
                </div>

                <p style="font-size:15px;color:#333;margin-top:10px;">
                    Kupony są gotowe do użycia. Miłych zakupów!
                </p>

                <a href="https://cremini.com.pl" style="background:#8C383C;color:#fff;padding:12px 24px;
                border-radius:4px;text-decoration:none;font-weight:bold;display:inline-block;margin-top:22px;">
                Zrób zakupy teraz
                </a>

                <p style="font-size:12px;color:#666;text-align:center;margin-top:30px;line-height:1.5;">
                    Jeśli nie chcesz otrzymywać więcej wiadomości,<br>
                    <a href="<?= esc_url($unsubscribe_url) ?>" style="color:#8C383C;">Unsubscribe</a>
                </p>
            </div>
        </div>

        <?php
        return ob_get_clean();
    }

    private function get_unsubscribe_footer( $coupon_id ) {
        $url = $this->get_unsubscribe_url( $coupon_id );

        return '
            <br><br>
            <hr style="margin-top:30px;border:0;border-top:1px solid #ddd;">

            <p style="font-size:12px;color:#666;text-align:center;margin-top:20px;line-height:1.5;">
                Jeśli nie chcesz otrzymywać więcej wiadomości,
                kliknij tutaj aby się wypisać:<br>
                <a href="' . esc_url($url) . '" style="color:#8C383C;">Unsubscribe</a>
            </p>

            <p style="font-size:0;opacity:0;height:0;">
                List-Unsubscribe: <' . esc_url($url) . '>
            </p>
        ';
    }

    private function get_unsubscribe_url(int $coupon_id): string {
        $token = get_post_meta($coupon_id, '_unsubscribe_token', true);

        if ($token) {
            return home_url('/unsubscribe-coupon/?token=' . $token);
        }

        $token = wp_generate_password(20, false);
        update_post_meta($coupon_id, '_unsubscribe_token', $token);

        return home_url('/unsubscribe-coupon/?token=' . $token);
    }
}
