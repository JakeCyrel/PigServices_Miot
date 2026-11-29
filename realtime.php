<?php

function realtime_config(): ?array
{
    $config = [
        'app_id' => getenv('PUSHER_APP_ID') ?: '',
        'key' => getenv('PUSHER_APP_KEY') ?: '',
        'secret' => getenv('PUSHER_APP_SECRET') ?: '',
        'cluster' => getenv('PUSHER_APP_CLUSTER') ?: '',
    ];

    if (in_array('', $config, true)) {
        return null;
    }

    if (!ctype_digit($config['app_id']) || !preg_match('/\A[a-z0-9-]+\z/i', $config['cluster'])) {
        error_log('Pusher configuration is invalid.');
        return null;
    }

    return $config;
}

function realtime_publish(string $channel, string $event, array $data): bool
{
    $config = realtime_config();
    if ($config === null) {
        return false;
    }

    if (!function_exists('curl_init')) {
        error_log('Pusher event was not sent because the PHP cURL extension is unavailable.');
        return false;
    }

    $encodedData = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($encodedData === false) {
        error_log('Pusher event data could not be encoded as JSON.');
        return false;
    }

    $body = json_encode([
        'name' => $event,
        'channels' => [$channel],
        'data' => $encodedData,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($body === false) {
        error_log('Pusher event request could not be encoded as JSON.');
        return false;
    }

    $path = '/apps/' . $config['app_id'] . '/events';
    $parameters = [
        'auth_key' => $config['key'],
        'auth_timestamp' => (string) time(),
        'auth_version' => '1.0',
        'body_md5' => md5($body),
    ];
    ksort($parameters, SORT_STRING);
    $signingQuery = implode('&', array_map(
        static fn (string $key, string $value): string => strtolower($key) . '=' . $value,
        array_keys($parameters),
        array_values($parameters)
    ));
    $signature = hash_hmac('sha256', "POST\n{$path}\n{$signingQuery}", $config['secret']);
    $parameters['auth_signature'] = $signature;
    $url = 'https://api-' . $config['cluster'] . '.pusher.com' . $path . '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);

    $request = curl_init($url);
    curl_setopt_array($request, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
    ]);
    $response = curl_exec($request);
    $status = (int) curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    $error = curl_error($request);
    curl_close($request);

    if ($response === false || $status < 200 || $status >= 300) {
        error_log('Pusher event delivery failed. HTTP status: ' . $status . ($error !== '' ? '; cURL error: ' . $error : ''));
        return false;
    }

    return true;
}
