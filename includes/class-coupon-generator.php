<?php

class Wc_Coupon_Generator {
    
    public function generate(string $email, string $type, int $amount, ?int $limit, int $minimalAmount = 0, string $couponKey = ''): WC_Coupon { 

        file_put_contents( __DIR__.'/generate_coupon_debug.log', date('Y-m-d H:i:s') . ' - ' . $email . ' - ' . $couponKey . PHP_EOL, FILE_APPEND );

        $existing = $this->find_coupon_by_email( $email, $couponKey );

        if (!is_null( $existing )) {
            return $existing;
        }

        file_put_contents( __DIR__.'/generate_coupon_debug.log', date('Y-m-d H:i:s') . ' - tworzenie nowego' . PHP_EOL, FILE_APPEND );

        $coupon_code = wp_generate_password( 10, false );

        $coupon_id = wp_insert_post([
            'post_title'  => $coupon_code,
            'post_type'   => 'shop_coupon',
            'post_status' => 'publish',

        ]);

        update_post_meta( $coupon_id, '_generated_for_email_' . $couponKey, $email );

        $coupon = new WC_Coupon( $coupon_id );

        $coupon->set_code( $coupon_code );
        $coupon->set_discount_type( $type );
        $coupon->set_amount( $amount );
        $coupon->set_usage_limit( $limit );
        $coupon->set_minimum_amount($minimalAmount);
        $coupon->set_individual_use( true );
        $coupon->save();

        return $coupon;
    }

    private function find_coupon_by_email($email, $couponKey) : ?WC_Coupon {
        $args = [
            'post_type'      => 'shop_coupon',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'meta_query'     => [
                [
                    'key'   => '_generated_for_email_' . $couponKey,
                    'value' => $email,
                ]
            ]
        ];

        $query = new WP_Query( $args );

        if (!empty( $query->posts )) {
            return new WC_Coupon( $query->posts[0]->post_title );
        }

        return null;
    }
}
