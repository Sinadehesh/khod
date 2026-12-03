<?php
declare(strict_types=1);

// Zarinpal REST v4. Amounts are sent in Rial (store prices are Toman × 10).

function zarinpal_host(): string
{
    return payment_settings()['zarinpal_sandbox'] ? 'https://sandbox.zarinpal.com' : 'https://payment.zarinpal.com';
}

function http_post_json(string $url, array $body): ?array
{
    $payload = json_encode($body, JSON_UNESCAPED_UNICODE);
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
    } else {
        $res = @file_get_contents($url, false, stream_context_create(['http' => [
            'method' => 'POST', 'header' => implode("\r\n", $headers), 'content' => $payload, 'timeout' => 20, 'ignore_errors' => true,
        ]]));
    }
    $d = is_string($res) ? json_decode($res, true) : null;
    return is_array($d) ? $d : null;
}

/** Starts a payment and returns the gateway URL to send the customer to. */
function payment_start(array $order): string
{
    $merchant = trim((string) payment_settings()['zarinpal_merchant']);
    if ($merchant === '') throw new RuntimeException('درگاه پرداخت تنظیم نشده است.');
    $res = http_post_json(zarinpal_host() . '/pg/v4/payment/request.json', [
        'merchant_id' => $merchant,
        'amount' => (int) $order['total'] * 10,
        'callback_url' => base_url() . '/pay/callback?o=' . rawurlencode($order['code']) . '&t=' . $order['token'],
        'description' => 'سفارش ' . $order['code'] . ' - ' . site_info()['name'],
        'metadata' => ['mobile' => $order['phone']],
    ]);
    $code = (int) ($res['data']['code'] ?? 0);
    $authority = (string) ($res['data']['authority'] ?? '');
    if ($code !== 100 || $authority === '') {
        throw new RuntimeException('اتصال به درگاه پرداخت ممکن نشد. لطفاً دوباره تلاش کنید.');
    }
    q('UPDATE orders SET payment_authority = ?, updated_at = ? WHERE id = ?', [$authority, time(), $order['id']]);
    return zarinpal_host() . '/pg/StartPay/' . rawurlencode($authority);
}

/** Verifies the gateway callback. Returns the bank reference on success, null otherwise. */
function payment_verify(array $order, string $authority, string $status): ?string
{
    if ($status !== 'OK' || $authority === '' || !hash_equals((string) $order['payment_authority'], $authority)) return null;
    $res = http_post_json(zarinpal_host() . '/pg/v4/payment/verify.json', [
        'merchant_id' => trim((string) payment_settings()['zarinpal_merchant']),
        'amount' => (int) $order['total'] * 10,
        'authority' => $authority,
    ]);
    $code = (int) ($res['data']['code'] ?? 0);
    return in_array($code, [100, 101], true) ? (string) ($res['data']['ref_id'] ?? '') : null;
}
