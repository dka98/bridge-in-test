<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class ResendService
{
    private const API_URL = 'https://api.resend.com/emails';

    public function send(string $to, string $subject, string $html): bool
    {
        $apiKey = env('RESEND_API_KEY');
        if (empty($apiKey)) {
            Log::warning('Resend: RESEND_API_KEY not set, skipping email');
            return false;
        }

        $from = env('MAIL_FROM', 'onboarding@resend.dev');

        $payload = json_encode([
            'from' => $from,
            'to' => [$to],
            'subject' => $subject,
            'html' => $html,
        ]);

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $apiKey,
                ]),
                'content' => $payload,
                'ignore_errors' => true,
            ],
        ]);

        $response = @file_get_contents(self::API_URL, false, $context);

        if ($response === false) {
            Log::error('Resend: request failed', ['to' => $to, 'subject' => $subject]);
            return false;
        }

        $data = json_decode($response, true);
        $status = $http_response_header[0] ?? '';

        if (strpos($status, '201') === false && strpos($status, '200') === false) {
            Log::warning('Resend: non-success response', [
                'status' => $status,
                'body' => $data,
                'to' => $to,
            ]);
            return false;
        }

        return true;
    }
}
