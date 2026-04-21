<?php

declare(strict_types=1);

function getAllPayments(PDO $db): array
{
    return $db->query("
        SELECT p.*, p.total_cents AS totalCents, i.number AS invoiceNumber
        FROM payments p
        JOIN invoices i ON p.invoice_id = i.id
        ORDER BY p.paid_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

function createPayment(PDO $db, array $data): array
{
    $invoiceID = (int) ($data['invoice_id'] ?? 0);
    $amountCents = (int) ($data['total_cents'] ?? 0);
    $method = trim($data['payment_method'] ?? 'BANK');
    $reference = trim($data['reference'] ?? '');

    if ($invoiceID === 0) {
        return ['error' => 'Invoice is required'];
    }
    if ($amountCents <= 0) {
        return ['error' => 'Amount must be greater than 0'];
    }

    $db->beginTransaction();
    try {
        // Insert payment
        $stmt = $db->prepare('INSERT INTO payments (invoice_id, total_cents, payment_method, reference) VALUES (?, ?, ?, ?)');
        $stmt->execute([$invoiceID, $amountCents, $method, $reference]);
        $paymentID = (int) $db->lastInsertId();

        // Check if invoice is fully paid → auto-update status
        $stmt = $db->prepare('SELECT i.total_cents, COALESCE(SUM(p.total_cents), 0) AS paidCents
            FROM invoices i
            LEFT JOIN payments p ON p.invoice_id = i.id
            WHERE i.id = ?
            GROUP BY i.id');
        $stmt->execute([$invoiceID]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($invoice && (int) $invoice['paidCents'] >= (int) $invoice['total_cents']) {
            $stmt = $db->prepare("UPDATE invoices SET status = 'PAID' WHERE id = ?");
            $stmt->execute([$invoiceID]);
        }

        $db->commit();
        return ['id' => $paymentID, 'status' => 'CREATED'];
    } catch (\Throwable $e) {
        $db->rollBack();
        error_log('Failed to create payment: ' . $e->getMessage());
        return ['error' => 'Failed to record payment'];
    }
}
