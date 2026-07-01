<?php

class Wpn_GetResponse_Api {
    private const CAMPAIGN_ID = '';
    private const API_KEY = '';
    private const API_URL = 'https://api.getresponse.com/v3/contacts';

    public function add_contact(string $email): void { 
        $this->send_request('POST', '', [
            'campaign' => [
                'campaignId' => self::CAMPAIGN_ID,
            ],
            'email' => $email,
        ]);

        return;
    }

    public function remove_contact(string $email): void {
        $contactId = $this->get_contact_id_by_email($email);

        if (!$contactId) {
            return;
        }

        $this->send_request('DELETE', '/' . $contactId);

        return;
    }

    public function get_contact_id_by_email(string $email): ?string {
        $response = $this->send_request('GET', '?query[email]=' . urlencode($email));
        if (empty($response) || !is_array($response)) {
            return null;
        } 

        foreach ($response as $contact) {
            if (($contact['campaign']['campaignId'] ?? null) === self::CAMPAIGN_ID) {
                return $contact['contactId'] ?? null;
            }
        }

        return null;
    }

    private function send_request(string $method, string $endpoint, array $data = []): bool|array {
        $headers = [
            'Content-Type: application/json',
            'X-Auth-Token: api-key ' . self::API_KEY,
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => self::API_URL . $endpoint,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => json_encode($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);

        $response     = curl_exec($ch);
        $statusCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError    = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            file_put_contents( __DIR__.'/getresponse_error.log', date('Y-m-d H:i:s') . ' - ' . $endpoint . $method . $curlError . PHP_EOL, FILE_APPEND );
            return false;
        }

        file_put_contents( __DIR__.'/getresponse_debug.log', date('Y-m-d H:i:s') . ' - ' . $endpoint . $method . $statusCode . PHP_EOL, FILE_APPEND );

        if ($statusCode >= 200 && $statusCode < 300 && !empty($response)) {
            return json_decode($response, true);
        }

        return true;
    }
}
