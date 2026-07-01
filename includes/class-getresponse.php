<?php

class Wpn_GetResponse_Api {
    private const CAMPAIGN_ID = '';
    private const API_KEY = '';
    private const API_URL = 'https://api.getresponse.com/v3/contacts';

    public function __construct(
        private Wpn_Logger $logger = new Wpn_Logger()
    ) {
    }

    public function add_contact(string $email): void {
        $this->logger->debug('Dodawanie kontaktu do GetResponse.', [
            'email' => $email,
        ]);

        $this->send_request('POST', '', [
            'campaign' => [
                'campaignId' => self::CAMPAIGN_ID,
            ],
            'email' => $email,
        ]);
    }

    public function remove_contact(string $email): void {
        $this->logger->debug('Usuwanie kontaktu z GetResponse.', [
            'email' => $email,
        ]);

        $contactId = $this->get_contact_id_by_email($email);

        if (!$contactId) {
            $this->logger->warning('Nie znaleziono kontaktu do usunięcia.', [
                'email' => $email,
            ]);
            return;
        }

        $this->send_request('DELETE', '/' . $contactId);
    }

    public function get_contact_id_by_email(string $email): ?string {
        $response = $this->send_request('GET', '?query[email]=' . urlencode($email));

        if (empty($response) || !is_array($response)) {
            $this->logger->debug('Brak odpowiedzi przy wyszukiwaniu kontaktu.', [
                'email' => $email,
            ]);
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
            CURLOPT_CUSTOMREQUEST   => $method,
            CURLOPT_HTTPHEADER      => $headers,
            CURLOPT_POSTFIELDS      => json_encode($data),
            CURLOPT_RETURNTRANSFER  => true,
            CURLOPT_TIMEOUT         => 10,
        ]);

        $response   = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError  = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            $this->logger->error('Błąd cURL podczas komunikacji z GetResponse.', [
                'method' => $method,
                'endpoint' => $endpoint,
                'error' => $curlError,
            ]);
            return false;
        }

        $this->logger->debug('Odpowiedź GetResponse.', [
            'method' => $method,
            'endpoint' => $endpoint,
            'status_code' => $statusCode,
        ]);

        if ($statusCode >= 200 && $statusCode < 300 && !empty($response)) {
            return json_decode($response, true);
        }

        return true;
    }
}
