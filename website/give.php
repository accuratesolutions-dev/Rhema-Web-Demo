<?php
/**
 * Online giving through Paystack.
 *  POST give.php?action=init     -> creates a pending gift and returns checkout details
 *  GET  give.php?action=verify   -> asks Paystack whether the payment succeeded
 *  POST give.php?action=webhook  -> Paystack server-to-server confirmation (set this URL in your Paystack dashboard)
 */
require __DIR__ . '/includes/bootstrap.php';

$action = $_GET['action'] ?? '';
$secret = setting('paystack_secret');

function paystack_verify(string $ref, string $secret): ?array
{
    $ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($ref));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ["Authorization: Bearer $secret"]]);
    $res = curl_exec($ch);
    curl_close($ch);
    $json = $res ? json_decode($res, true) : null;
    return is_array($json) ? $json : null;
}

function mark_paid(array $gift, array $data): void
{
    if ((int) $data['amount'] < (int) $gift['amount_kobo']) return; // never accept less than was pledged
    q("UPDATE gifts SET status = 'success', amount_kobo = ?, note = ? WHERE id = ? AND status != 'success'",
        [(int) $data['amount'], 'Paid via ' . ($data['channel'] ?? 'Paystack'), $gift['id']]);
}

if ($action === 'init') {
    if (!is_post()) json_out(['ok' => false, 'error' => 'Bad request'], 405);
    check_csrf();
    $pk = setting('paystack_public');
    if (!$pk || !$secret) json_out(['ok' => false, 'error' => 'Online giving is not switched on yet. Please use the bank transfer details.'], 422);
    if (!throttle('give', 10, 600)) json_out(['ok' => false, 'error' => 'Please wait a few minutes and try again.'], 429);
    $amount = (int) round((float) post('amount'));
    $email = post('email');
    $funds = lines('funds') ?: ['Offering'];
    $fund = in_array(post('fund'), $funds, true) ? post('fund') : $funds[0];
    if ($amount < 100) json_out(['ok' => false, 'error' => 'The smallest online gift is ₦100.'], 422);
    if ($amount > 10000000) json_out(['ok' => false, 'error' => 'For gifts above ₦10 million, please use bank transfer.'], 422);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Please enter your email so Paystack can send your receipt.'], 422);
    $ref = 'RBC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    insert('gifts', ['reference' => $ref, 'name' => mb_substr(post('name'), 0, 80), 'email' => $email, 'amount_kobo' => $amount * 100, 'fund' => $fund, 'method' => 'paystack']);
    json_out(['ok' => true, 'key' => $pk, 'email' => $email, 'amount' => $amount * 100, 'reference' => $ref, 'fund' => $fund]);
}

if ($action === 'verify') {
    $ref = (string) ($_GET['reference'] ?? '');
    $gift = row('SELECT * FROM gifts WHERE reference = ?', [$ref]);
    if (!$gift || !$secret) json_out(['ok' => false, 'error' => 'We could not find that payment.'], 404);
    if ($gift['status'] !== 'success') {
        $res = paystack_verify($ref, $secret);
        if (($res['data']['status'] ?? '') === 'success') mark_paid($gift, $res['data']);
        elseif (in_array($res['data']['status'] ?? '', ['failed', 'abandoned', 'reversed'], true)) q("UPDATE gifts SET status = 'failed' WHERE id = ?", [$gift['id']]);
        $gift = row('SELECT * FROM gifts WHERE id = ?', [$gift['id']]);
    }
    if ($gift['status'] === 'success') json_out(['ok' => true, 'message' => 'Thank you! Your gift of ' . naira((int) $gift['amount_kobo']) . ' to ' . $gift['fund'] . ' was received. God bless you.']);
    json_out(['ok' => false, 'error' => 'The payment did not go through. You have not been charged.'], 402);
}

if ($action === 'webhook') {
    $body = file_get_contents('php://input') ?: '';
    $sig = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
    if (!$secret || !hash_equals(hash_hmac('sha512', $body, $secret), $sig)) { http_response_code(401); exit; }
    $event = json_decode($body, true);
    if (($event['event'] ?? '') === 'charge.success') {
        $gift = row('SELECT * FROM gifts WHERE reference = ?', [$event['data']['reference'] ?? '']);
        if ($gift) mark_paid($gift, $event['data']);
    }
    http_response_code(200);
    exit;
}

redirect('index.php#give');
