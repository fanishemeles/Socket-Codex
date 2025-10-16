<?php
// path: app/chapa.php
declare(strict_types=1);

namespace Socket;

/**
 * Lightweight Chapa payment gateway sandbox integration.
 */
class Chapa
{
    private string $publicKey;
    private string $secretKey;

    public function __construct()
    {
        $this->publicKey = getenv('CHAPA_PUBLIC_KEY') ?: '';
        $this->secretKey = getenv('CHAPA_SECRET_KEY') ?: '';
    }

    /**
     * Create a new payment session with Chapa.
     *
     * This stub does not perform an HTTP request. Instead, it returns
     * a payload shaped like the real API to allow the rest of the app to integrate.
     */
    public function initPayment(array $payload): array
    {
        $reference = $payload['tx_ref'] ?? 'SOCKET-' . bin2hex(random_bytes(4));

        return [
            'status' => 'success',
            'message' => 'Sandbox payment initialized.',
            'data' => [
                'reference' => $reference,
                'checkout_url' => 'https://chapa.co/sandbox/checkout/' . $reference,
                'public_key' => $this->publicKey,
            ],
        ];
    }

    /**
     * Verify a payment reference with Chapa.
     *
     * The sandbox simply reports a completed payment for any reference supplied.
     */
    public function verifyPayment(string $reference): array
    {
        return [
            'status' => 'success',
            'message' => 'Sandbox verification complete.',
            'data' => [
                'reference' => $reference,
                'paid' => true,
                'verified_at' => date(DATE_ATOM),
            ],
        ];
    }
}
