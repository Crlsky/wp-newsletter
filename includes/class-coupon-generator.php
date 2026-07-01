<?php

class Wc_Coupon_Generator {
    public function __construct(
        private Wpn_Logger $logger = new Wpn_Logger()
    ) {
    }

    public function generate(string $email, string $type, int $amount, ?int $limit, int $minimalAmount = 0, string $couponKey = ''): WC_Coupon {
        $this->logger->debug('Rozpoczęcie generowania kuponu.', [
            'email' => $email,
            'coupon_key' => $couponKey,
            'type' => $type,
            'amount' => $amount,
            'limit' => $limit,
            'minimal_amount' => $minimalAmount,
        ]);

        $existing = $this->find_coupon_by_email($email, $couponKey);

        if (!is_null($existing)) {
            $this->logger->debug('Znaleziono istniejący kupon.', [
                'email' => $email,
                'coupon_key' => $couponKey,
                'coupon_id' => $existing->get_id(),
            ]);
            return $existing;
        }

        $this->logger->debug('Tworzenie nowego kuponu.', [
            'email' => $email,
            'coupon_key' => $couponKey,
        ]);

        $coupon_code = wp_generate_password(10, false);

        $coupon_id = wp_insert_post([
            'post_title'  => $coupon_code,
            'post_type'   => 'shop_coupon',
            'post_status' => 'publish',
        ]);

        update_post_meta($coupon_id, '_generated_for_email_' . $couponKey, $email);

        $coupon = new WC_Coupon($coupon_id);

        $coupon->set_code($coupon_code);
        $coupon->set_discount_type($type);
        $coupon->set_amount($amount);
        $coupon->set_usage_limit($limit);
        $coupon->set_minimum_amount($minimalAmount);
        $coupon->set_individual_use(true);
        $coupon->save();

        $this->logger->info('Kupon został wygenerowany.', [
            'email' => $email,
            'coupon_key' => $couponKey,
            'coupon_id' => $coupon->get_id(),
        ]);

        return $coupon;
    }

    private function find_coupon_by_email(string $email, string $couponKey): ?WC_Coupon {
        $args = [
            'post_type'      => 'shop_coupon',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => [
                [
                    'key'   => '_generated_for_email_' . $couponKey,
                    'value' => $email,
                ]
            ]
        ];

        $query = new WP_Query($args);

        if (!empty($query->posts)) {
            $coupon_id = (int) $query->posts[0];
            return new WC_Coupon($coupon_id);
        }

        return null;
    }
}
