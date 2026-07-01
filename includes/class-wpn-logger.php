<?php

if (!defined('ABSPATH')) {
    exit;
}

class Wpn_Logger {
    private string $source = 'wp-newsletter';

    private function logger(): ?WC_Logger_Interface {
        if (!function_exists('wc_get_logger')) {
            return null;
        }

        return wc_get_logger();
    }

    public function debug(string $message, array $context = []): void {
        $this->log('debug', $message, $context);
    }

    public function info(string $message, array $context = []): void {
        $this->log('info', $message, $context);
    }

    public function warning(string $message, array $context = []): void {
        $this->log('warning', $message, $context);
    }

    public function error(string $message, array $context = []): void {
        $this->log('error', $message, $context);
    }

    private function log(string $level, string $message, array $context = []): void {
        $logger = $this->logger();

        if (!$logger) {
            error_log('[wp-newsletter][' . $level . '] ' . $message);
            return;
        }

        $context = array_merge(['source' => $this->source], $context);

        if (method_exists($logger, $level)) {
            $logger->{$level}($message, $context);
            return;
        }

        $logger->log($level, $message, $context);
    }
}
