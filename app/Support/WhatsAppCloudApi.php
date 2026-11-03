<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class WhatsAppCloudApi
{
    public function configurationError(): ?string
    {
        if (! filled($this->accessToken())) {
            return 'Falta configurar WHATSAPP_ACCESS_TOKEN en el archivo .env.';
        }

        if (! filled($this->phoneNumberId())) {
            return 'Falta configurar WHATSAPP_PHONE_NUMBER_ID en el archivo .env.';
        }

        return null;
    }

    public function sendTextMessage(string $recipient, string $message): array
    {
        if ($error = $this->configurationError()) {
            throw new RuntimeException($error);
        }

        $response = Http::acceptJson()
            ->asJson()
            ->withToken($this->accessToken())
            ->post($this->messagesEndpoint(), [
                'messaging_product' => 'whatsapp',
                'to' => $this->normalizeRecipient($recipient),
                'type' => 'text',
                'text' => [
                    'preview_url' => false,
                    'body' => trim($message),
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException($this->extractErrorMessage($response->json()));
        }

        return $response->json();
    }

    private function messagesEndpoint(): string
    {
        return sprintf(
            'https://graph.facebook.com/%s/%s/messages',
            $this->graphVersion(),
            $this->phoneNumberId()
        );
    }

    private function normalizeRecipient(string $recipient): string
    {
        $digits = preg_replace('/\D+/', '', $recipient) ?? '';

        if ($digits === '') {
            throw new RuntimeException('Ingresa un numero de WhatsApp valido.');
        }

        if (strlen($digits) === 9) {
            $countryCode = preg_replace('/\D+/', '', $this->defaultCountryCode()) ?? '';
            $digits = $countryCode . $digits;
        }

        if (strlen($digits) < 11 || strlen($digits) > 15) {
            throw new RuntimeException('El numero de WhatsApp debe estar en formato internacional valido.');
        }

        return $digits;
    }

    private function extractErrorMessage(mixed $payload): string
    {
        $message = data_get($payload, 'error.message');

        if (filled($message)) {
            return (string) $message;
        }

        return 'Meta no pudo enviar el mensaje de WhatsApp.';
    }

    private function accessToken(): ?string
    {
        return config('services.whatsapp.access_token');
    }

    private function phoneNumberId(): ?string
    {
        return config('services.whatsapp.phone_number_id');
    }

    private function graphVersion(): string
    {
        return (string) config('services.whatsapp.graph_version', 'v25.0');
    }

    private function defaultCountryCode(): string
    {
        return (string) config('services.whatsapp.default_country_code', '51');
    }
}
