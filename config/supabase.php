<?php

function get_supabase_config(): array {
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $envPath = __DIR__ . '/env.php';
    if (!file_exists($envPath)) {
        $examplePath = __DIR__ . '/env.example.php';
        if (file_exists($examplePath)) {
            $config = require $examplePath;
        } else {
            die('Konfigurasi environment tidak ditemukan. Buat file config/env.php terlebih dahulu.');
        }
    } else {
        $config = require $envPath;
    }

    return $config;
}

function supabase_request(string $method, string $endpoint, ?array $data = null, array $extraHeaders = []): array {
    $config = get_supabase_config();
    $baseUrl = rtrim($config['SUPABASE_URL'], '/');
    $serviceKey = $config['SUPABASE_SERVICE_KEY'];

    $url = $baseUrl . '/rest/v1/' . ltrim($endpoint, '/');

    $headers = [
        'apikey: ' . $serviceKey,
        'Content-Type: application/json',
        'Prefer: return=representation',
    ];

    if (!empty($extraHeaders)) {
        $headers = array_merge($headers, $extraHeaders);
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

    if ($data !== null && in_array(strtoupper($method), ['POST', 'PATCH', 'PUT'])) {
        $jsonPayload = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
    }

    $rawResponse = curl_exec($ch);
    $curlErrNo = curl_errno($ch);
    $curlErrMsg = curl_error($ch);
    $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlErrNo !== 0) {
        return [
            'ok'     => false,
            'status' => 0,
            'data'   => null,
            'error'  => 'cURL Connection Error (' . $curlErrNo . '): ' . $curlErrMsg,
        ];
    }

    $responseData = null;
    if ($rawResponse !== false && $rawResponse !== '') {
        $responseData = json_decode($rawResponse, true);
        if ($responseData === null && json_last_error() !== JSON_ERROR_NONE) {
            $responseData = $rawResponse;
        }
    }

    $isOk = ($httpStatus >= 200 && $httpStatus < 300);
    $errorMessage = null;

    if (!$isOk) {
        if (is_array($responseData)) {
            $errorMessage = $responseData['message'] ?? $responseData['error'] ?? $responseData['msg'] ?? json_encode($responseData);
            if (isset($responseData['hint']) && !empty($responseData['hint'])) {
                $errorMessage .= ' (Hint: ' . $responseData['hint'] . ')';
            }
            if (isset($responseData['details']) && !empty($responseData['details'])) {
                $errorMessage .= ' - ' . $responseData['details'];
            }
        } elseif (is_string($responseData) && !empty($responseData)) {
            $errorMessage = $responseData;
        } else {
            $errorMessage = 'Permintaan HTTP gagal dengan status ' . $httpStatus;
        }
    }

    return [
        'ok'     => $isOk,
        'status' => $httpStatus,
        'data'   => $responseData,
        'error'  => $errorMessage,
    ];
}

function supabase_rpc(string $funcName, array $params = []): array {
    $config = get_supabase_config();
    $baseUrl = rtrim($config['SUPABASE_URL'], '/');
    $serviceKey = $config['SUPABASE_SERVICE_KEY'];

    $url = $baseUrl . '/rest/v1/rpc/' . ltrim($funcName, '/');

    $headers = [
        'apikey: ' . $serviceKey,
        'Content-Type: application/json',
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

    $rawResponse = curl_exec($ch);
    $curlErrNo = curl_errno($ch);
    $curlErrMsg = curl_error($ch);
    $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlErrNo !== 0) {
        return [
            'ok'     => false,
            'status' => 0,
            'data'   => null,
            'error'  => 'cURL Connection Error (' . $curlErrNo . '): ' . $curlErrMsg,
        ];
    }

    $responseData = null;
    if ($rawResponse !== false && $rawResponse !== '') {
        $responseData = json_decode($rawResponse, true);
        if ($responseData === null && json_last_error() !== JSON_ERROR_NONE) {
            $responseData = $rawResponse;
        }
    }

    $isOk = ($httpStatus >= 200 && $httpStatus < 300);
    $errorMessage = null;

    if (!$isOk) {
        if (is_array($responseData)) {
            $errorMessage = $responseData['message'] ?? $responseData['error'] ?? $responseData['msg'] ?? json_encode($responseData);
            if (isset($responseData['hint']) && !empty($responseData['hint'])) {
                $errorMessage .= ' (Hint: ' . $responseData['hint'] . ')';
            }
            if (isset($responseData['details']) && !empty($responseData['details'])) {
                $errorMessage .= ' - ' . $responseData['details'];
            }
        } elseif (is_string($responseData) && !empty($responseData)) {
            $errorMessage = $responseData;
        } else {
            $errorMessage = 'RPC execution failed with HTTP code ' . $httpStatus;
        }
    }

    return [
        'ok'     => $isOk,
        'status' => $httpStatus,
        'data'   => $responseData,
        'error'  => $errorMessage,
    ];
}