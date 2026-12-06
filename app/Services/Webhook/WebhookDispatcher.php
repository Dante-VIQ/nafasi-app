<?php
// app/Services/Webhook/WebhookDispatcher.php

namespace App\Services\Webhook;

use App\Models\Webhook;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookDispatcher
{
    /**
     * Dispatch a webhook event to all matching webhooks for a tenant.
     */
    public function dispatch(string $tenantId, string $event, array $payload): array
    {
        $webhooks = Webhook::where('tenant_id', $tenantId)
            ->where('event', $event)
            ->where('is_active', true)
            ->get();

        $results = [];
        foreach ($webhooks as $webhook) {
            $results[] = $this->send($webhook, $payload);
        }

        return $results;
    }

    /**
     * Send a single webhook.
     */
    protected function send(Webhook $webhook, array $payload): array
    {
        try {
            // Add timestamp and webhook ID for verification
            $payload['webhook_id'] = $webhook->uuid;
            $payload['timestamp'] = now()->toISOString();

            // Sign payload with HMAC if secret is set
            $headers = ['Content-Type' => 'application/json'];
            if ($webhook->secret) {
                $signature = hash_hmac('sha256', json_encode($payload), $webhook->secret);
                $headers['X-Nafasi-Signature'] = $signature;
            }

            $response = Http::timeout(10)
                ->withHeaders($headers)
                ->post($webhook->url, $payload);

            $webhook->increment('success_count');
            $webhook->update([
                'last_triggered_at' => now(),
                'last_success_at'   => now(),
            ]);

            return [
                'webhook' => $webhook->name,
                'status'  => 'success',
                'code'    => $response->status(),
            ];

        } catch (\Exception $e) {
            $webhook->increment('failure_count');
            $webhook->update(['last_triggered_at' => now()]);

            Log::error('Webhook dispatch failed: ' . $e->getMessage());

            return [
                'webhook' => $webhook->name,
                'status'  => 'failed',
                'error'   => $e->getMessage(),
            ];
        }
    }
}