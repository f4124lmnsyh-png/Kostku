<?php
/**
 * KostKu WhatsApp Cloud API integration.
 * Credentials must be configured as server environment variables, never in source control.
 */
function kostkuWhatsAppNormalizePhone(string $phone): string
{
    $digits = preg_replace('/\\D+/', '', $phone) ?? '';
    if (str_starts_with($digits, '0')) $digits = '62' . substr($digits, 1);
    if (str_starts_with($digits, '8')) $digits = '62' . $digits;
    return $digits;
}

/**
 * Sends an approved WhatsApp template. The number and order of body parameters
 * must exactly match the approved template in WhatsApp Manager.
 */
function kostkuWhatsAppSend(PDO $pdo, string $to, string $template, array $parameters, string $event): bool
{
    $to = kostkuWhatsAppNormalizePhone($to);
    $token = getenv('WHATSAPP_ACCESS_TOKEN') ?: '';
    $phoneId = getenv('WHATSAPP_PHONE_NUMBER_ID') ?: '';
    $version = getenv('WHATSAPP_GRAPH_VERSION') ?: '';
    $language = getenv('WHATSAPP_TEMPLATE_LANGUAGE') ?: 'id';

    if ($to === '' || $token === '' || $phoneId === '' || $version === '' || !function_exists('curl_init')) {
        error_log('[KostKu WhatsApp] Not sent: recipient/configuration/cURL is missing. Event=' . $event);
        return false;
    }

    $insert = $pdo->prepare("INSERT INTO whatsapp_message_logs(event_key,recipient,template_name,status) VALUES(?,?,?,'sending')");
    $insert->execute([$event, $to, $template]);
    $logId = (int)$pdo->lastInsertId();

    $bodyParameters = [];
    foreach ($parameters as $value) {
        $bodyParameters[] = ['type' => 'text', 'text' => (string)$value];
    }
    $payload = [
        'messaging_product' => 'whatsapp',
        'to' => $to,
        'type' => 'template',
        'template' => [
            'name' => $template,
            'language' => ['code' => $language],
            'components' => [[
                'type' => 'body',
                'parameters' => $bodyParameters
            ]]
        ]
    ];

    $ch = curl_init('https://graph.facebook.com/' . rawurlencode($version) . '/' . rawurlencode($phoneId) . '/messages');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 25
    ]);
    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    $ok = $response !== false && $httpCode >= 200 && $httpCode < 300;
    $safeResponse = $response === false ? $curlError : (string)$response;
    $update = $pdo->prepare('UPDATE whatsapp_message_logs SET status=?,http_code=?,response_body=? WHERE id=?');
    $update->execute([$ok ? 'accepted' : 'failed', $httpCode ?: null, mb_substr($safeResponse, 0, 6000), $logId]);

    if (!$ok) error_log('[KostKu WhatsApp] API failure HTTP ' . $httpCode . ': ' . $safeResponse);
    return $ok;
}
