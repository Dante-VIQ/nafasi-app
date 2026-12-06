<?php
// app/Services/Partners/HelplineNotifier.php

namespace App\Services\Partners;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HelplineNotifier
{
    /**
     * Partner helpline definitions.
     * In production, move this to a database table.
     */
    protected const PARTNERS = [
        'suicide_self_harm' => [
            'name'         => 'Befrienders Kenya',
            'phone'        => '+254722178177',
            'sms_enabled'  => true,
            'webhook_url'  => null,  // Add real webhook if available
        ],
        'sexual_assault' => [
            'name'         => 'National GBV Hotline',
            'phone'        => '1195',
            'sms_enabled'  => true,
            'webhook_url'  => null,
        ],
        'violence_abuse' => [
            'name'         => 'Childline Kenya',
            'phone'        => '116',
            'sms_enabled'  => true,
            'webhook_url'  => null,
        ],
        'mental_health_distress' => [
            'name'         => 'Befrienders Kenya',
            'phone'        => '+254722178177',
            'sms_enabled'  => true,
            'webhook_url'  => null,
        ],
    ];

    /**
     * Notify the relevant helpline about a crisis case.
     */
    public function notify(string $crisisType, string $generalArea = null, string $language = 'sw'): bool
    {
        $partner = self::PARTNERS[$crisisType] ?? null;
        if (!$partner) {
            Log::warning('HelplineNotifier: No partner found for ' . $crisisType);
            return false;
        }

        $message = $this->buildMessage($crisisType, $language, $generalArea);

        // Try webhook first (for future integrations)
        if ($partner['webhook_url']) {
            try {
                $response = Http::timeout(10)
                    ->post($partner['webhook_url'], [
                        'crisis_type' => $crisisType,
                        'language'    => $language,
                        'area'        => $generalArea ?? 'Unknown',
                        'anonymous'   => true,
                        'source'      => 'Nafasi',
                    ]);

                Log::info('Helpline webhook sent', ['partner' => $partner['name'], 'status' => $response->status()]);
                return $response->successful();
            } catch (\Exception $e) {
                Log::error('Helpline webhook failed: ' . $e->getMessage());
            }
        }

        

        // Fallback: SMS notification (requires Africa's Talking configured)
        if ($partner['sms_enabled']) {
            try {
                app(\App\Services\SmsService::class)->send(
                    $partner['phone'],
                    $message
                );
                Log::info('Helpline SMS sent', ['partner' => $partner['name']]);
                return true;
            } catch (\Exception $e) {
                Log::error('Helpline SMS failed: ' . $e->getMessage());
            }
        }

        $this->logNotification();
        
        return false;
    }

    /**
     * Build the notification message (anonymized).
     */
    protected function buildMessage(string $crisisType, string $language, ?string $area): string
    {
        $areaText = $area ? " Location: {$area}." : '';
        $languageText = $language === 'sw' ? 'Swahili' : ($language === 'sheng' ? 'Sheng' : 'English');

        return "Nafasi Crisis Alert: {$crisisType}.{$areaText} Language: {$languageText}. Caller is anonymous. Warm handoff requested.";
    }

    protected function logNotification(string $crisisType, string $partnerName, string $language, string $message, string $status): void
{
    \App\Models\HelplineNotification::create([
        'tenant_id'    => tenant()?->id,
        'crisis_type'  => $crisisType,
        'partner_name' => $partnerName,
        'language'     => $language,
        'message'      => $message,
        'status'       => $status,
    ]);
}
}