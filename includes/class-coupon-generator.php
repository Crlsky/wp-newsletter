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

        if (is_wp_error($coupon_id)) {
            $this->logger->error('Nie udało się utworzyć kuponu: wp_insert_post zwróciło błąd.', [
                'email' => $email,
                'coupon_key' => $couponKey,
                'error' => $coupon_id->get_error_message(),
                'error_data' => $coupon_id->get_error_data(),
            ]);

            throw new RuntimeException('Nie udało się utworzyć kuponu.');
        }

        if (!is_int($coupon_id) || $coupon_id <= 0) {
            $this->logger->error('Nie udało się utworzyć kuponu: nieprawidłowe ID zwrócone przez wp_insert_post.', [
                'email' => $email,
                'coupon_key' => $couponKey,
                'coupon_id' => $coupon_id,
            ]);

            throw new RuntimeException('Nie udało się utworzyć kuponu: otrzymano nieprawidłowe ID posta.');
        }

        $meta_updated = update_post_meta($coupon_id, '_generated_for_email_' . $couponKey, $email);
        if ($meta_updated === false) {
            $this->logger->error('Nie udało się zapisać meta `_generated_for_email_...` dla kuponu.', [
                'email' => $email,
                'coupon_key' => $couponKey,
                'coupon_id' => $coupon_id,
            ]);

            throw new RuntimeException('Nie udało się zapisać danych kuponu.');
        }

        $shared_meta_updated = update_post_meta($coupon_id, '_generated_for_email', $email);
        if ($shared_meta_updated === false) {
            $this->logger->error('Nie udało się zapisać wspólnego meta `_generated_for_email` dla kuponu.', [
                'email' => $email,
                'coupon_key' => $couponKey,
                'coupon_id' => $coupon_id,
            ]);

            throw new RuntimeException('Nie udało się zapisać danych kuponu.');
        }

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
