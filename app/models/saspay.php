<?php
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

function saspayConfig(): array
{
    $key = trim((string)getenv('SASPAY_API_KEY'));
    if ($key === '') {
        throw new RuntimeException('Configurez SASPAY_API_KEY dans le fichier .env.');
    }

    $baseUrl = trim((string)getenv('SASPAY_API_BASE_URL'));
    if ($baseUrl === '') {
        $baseUrl = str_starts_with($key, 'sk_test_')
            ? 'https://sandbox-api.saspay.me/api/v1'
            : 'https://api.saspay.me/api/v1';
    }
    $host = strtolower((string)parse_url($baseUrl, PHP_URL_HOST));
    if (!in_array($host, ['api.saspay.me', 'sandbox-api.saspay.me'], true)) {
        throw new RuntimeException('SASPAY_API_BASE_URL doit pointer vers api.saspay.me ou sandbox-api.saspay.me.');
    }

    return ['key' => $key, 'base_url' => rtrim($baseUrl, '/')];
}

function saspayRequest(string $method, string $path, ?array $payload = null): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('L?extension PHP cURL est n?cessaire pour contacter SasPay.');
    }
    $config = saspayConfig();
    $headers = ['Authorization: Bearer ' . $config['key'], 'Accept: application/json'];
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
    ];
    if ($payload !== null) {
        $headers[] = 'Content-Type: application/json';
        $options[CURLOPT_HTTPHEADER] = $headers;
        $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    $curl = curl_init($config['base_url'] . '/' . ltrim($path, '/'));
    curl_setopt_array($curl, $options);
    $body = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    if ($body === false) {
        throw new RuntimeException('SasPay est momentan?ment inaccessible.' . ($error !== '' ? ' ' . $error : ''));
    }
    $data = json_decode((string)$body, true);
    if (!is_array($data)) {
        throw new RuntimeException('SasPay a renvoy? une r?ponse illisible.');
    }
    if ($status < 200 || $status >= 300) {
        $message = $data['message'] ?? $data['detail'] ?? 'La requ?te SasPay a ?chou?.';
        throw new RuntimeException((string)$message);
    }
    return $data;
}

function saspayCreateCheckout(array $payload): array
{
    return saspayRequest('POST', '/checkout-sessions/', $payload);
}

function saspayVerifyCheckout(string $sessionId, array $payment): array
{
    $session = saspayRequest('GET', '/checkout-sessions/' . rawurlencode($sessionId) . '/status/');
    if (($session['status'] ?? '') !== 'PAID') {
        return ['paid' => false, 'transaction' => null];
    }

    $paymentId = trim((string)($session['transaction_id'] ?? ''));
    if ($paymentId === '') {
        throw new RuntimeException('SasPay n?a pas encore associ? la transaction ? cette session.');
    }
    $transaction = saspayRequest('GET', '/payments/' . rawurlencode($paymentId) . '/verify/');
    $paid = ($transaction['status'] ?? '') === 'SUCCESS'
        && strtoupper((string)($transaction['currency'] ?? '')) === 'XOF'
        && number_format((float)($transaction['requested_amount'] ?? 0), 2, '.', '')
            === number_format((float)$payment['amount'], 2, '.', '');

    return ['paid' => $paid, 'transaction' => $transaction];
}

function activatePaidRegistration(PDO $pdo, string $reference, array $transaction): array
{
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare('SELECT p.*,u.role,u.name FROM paiements_inscription p JOIN utilisateurs u ON u.id=p.user_id WHERE p.transaction_id=? FOR UPDATE');
        $query->execute([$reference]);
        $payment = $query->fetch();
        if (!$payment) throw new RuntimeException('Paiement introuvable.');
        if ($payment['payment_status'] === 'paid') {
            $pdo->commit();
            return ['user_id' => (int)$payment['user_id'], 'role' => $payment['role'], 'name' => $payment['name']];
        }
        $amountMatches = number_format((float)($transaction['requested_amount'] ?? 0), 2, '.', '')
            === number_format((float)$payment['amount'], 2, '.', '');
        if (($transaction['status'] ?? '') !== 'SUCCESS' || strtoupper((string)($transaction['currency'] ?? '')) !== 'XOF' || !$amountMatches) {
            throw new RuntimeException('La confirmation SasPay ne correspond pas au montant attendu.');
        }
        if ($payment['role'] === 'seller' && !empty($payment['product_payload'])) {
            $product = json_decode($payment['product_payload'], true, 512, JSON_THROW_ON_ERROR);
            $insert = $pdo->prepare('INSERT INTO produits(seller_id,name,description,price,discount,category,image_url,image_url2,stock,address) VALUES(?,?,?,?,?,?,?,?,?,?)');
            $insert->execute([$payment['user_id'],$product['name'],$product['description'],$product['price'],$product['discount'],$product['category'],$product['image_url'],$product['image_url2'],$product['stock'],$product['address']]);
        }
        $pdo->prepare("UPDATE utilisateurs SET activation_status='active' WHERE id=?")->execute([$payment['user_id']]);
        $method = (string)($transaction['network'] ?? 'SasPay');
        $pdo->prepare("UPDATE paiements_inscription SET payment_status='paid',payment_method=?,provider_transaction_id=?,paid_at=NOW() WHERE id=?")
            ->execute([substr($method, 0, 30), (string)($transaction['id'] ?? ''), $payment['id']]);
        $pdo->commit();
        return ['user_id' => (int)$payment['user_id'], 'role' => $payment['role'], 'name' => $payment['name']];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
