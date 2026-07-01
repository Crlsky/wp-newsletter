<?php

class Wpn_Mailer {
    public function send_coupon_email(string $email, WC_Coupon $couponFixedPrice, WC_Coupon $couponPercent): void {
        $coupon_id = $couponFixedPrice->get_id();
        $coupon_fixed_price_code = $couponFixedPrice->get_code();
        $coupon_percent_code = $couponPercent->get_code();

        $unsubscribe_url = $this->get_unsubscribe_url($coupon_id);

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: EmpiriaSpa <sklep@empiriaspa.pl>',
            'List-Unsubscribe: <' . $unsubscribe_url . '>',
            'List-Unsubscribe-Post: List-Unsubscribe=One-Click'
        ];

        $html = $this->get_new_coupon_html_from_file($coupon_fixed_price_code, $coupon_percent_code, $unsubscribe_url);

        wp_mail(
            $email,
            'EmpiriaSpa - Dziekujemy za zaufanie!',
            $html,
            $headers
        );
    }

    private function get_new_coupon_html_from_file(string $coupon_fixed_price_code, string $coupon_percent_code, string $unsubscribe_url): string {
        $template_path = __DIR__ . '/../templates/email_template.html';

        if (!file_exists($template_path)) {
            error_log('Nie znaleziono szablonu email: ' . $template_path);
            return $this->get_new_coupon_html($coupon_fixed_price_code, $coupon_percent_code, $unsubscribe_url);
        }

        $template = file_get_contents($template_path);
        $html = str_replace('{{UNSUBSCRIBE_URL}}', $unsubscribe_url, $template);
        $html = str_replace('{{COUPON_CODE}}', $coupon_fixed_price_code, $html);
        $html = str_replace('{{COUPON_PERCENT_CODE}}', $coupon_percent_code, $html);

        return $html;
    }

    private function get_new_coupon_html(string $coupon_fixed_price_code, string $coupon_percent_code, string $unsubscribe_url): string {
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
                    Oto Twój kupon rabatowy
                </h2>

                <p style="font-size:16px;line-height:1.6;">
                    Skorzystaj z <strong>kuponu -10% rabatu</strong>:
                </p>

                <p style="font-size:16px;line-height:1.6;">
                    Oraz <strong>-50 zł jednorazowo na zabieg</strong>:
                </p>

                <div style="margin:25px 0;">
                    <span style="display:inline-block;background:#fff4f5;padding:14px 28px;font-size:22px;
                                font-weight:bold;letter-spacing:2px;border-radius:6px;border:2px dashed #8C383C;color:#8C383C;">
                        <?= esc_html($coupon_fixed_price_code) ?>
                    </span>
                </div>

                <div style="margin:25px 0;">
                    <span style="display:inline-block;background:#fff4f5;padding:14px 28px;font-size:22px;
                                font-weight:bold;letter-spacing:2px;border-radius:6px;border:2px dashed #8C383C;color:#8C383C;">
                        <?= esc_html($coupon_percent_code) ?>
                    </span>
                </div>

                <p style="font-size:15px;color:#333;margin-top:10px;">
                    Kupon jest gotowy do użycia!
                </p>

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
