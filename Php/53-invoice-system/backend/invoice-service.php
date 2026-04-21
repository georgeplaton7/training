<?php

declare(strict_types=1);

function getAllInvoices(PDO $db): array
{
    return $db->query("
        SELECT i.*, c.name AS clientName
        FROM invoices i
        JOIN clients c ON i.client_id = c.id
        ORDER BY i.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

function createInvoice(PDO $db, array $data): array
{
    $clientID = (int) ($data['client_id'] ?? 0);
    $description = trim($data['description'] ?? '');
    $subtotalCents = (int) ($data['total_wo_tax_cents'] ?? 0);
    $taxRate = (float) ($data['tax_rate'] ?? 0.19);
    $dueDate = trim($data['due_date'] ?? '');

    if ($clientID === 0) {
        return ['error' => 'Client is required'];
    }
    if ($subtotalCents <= 0) {
        return ['error' => 'Subtotal must be greater than 0'];
    }
    if ($dueDate === '') {
        return ['error' => 'Due date is required'];
    }

    // Auto-calculate tax and total
    $taxAmountCents = (int) round($subtotalCents * $taxRate);
    $totalCents = $subtotalCents + $taxAmountCents;

    // Auto-generate invoice number
    $maxID = (int) $db->query('SELECT COALESCE(MAX(id), 0) FROM invoices')->fetchColumn();
    $invoiceNumber = sprintf('INV-%03d', $maxID + 1);

    try {
        $stmt = $db->prepare('INSERT INTO invoices (client_id, number, status, total_cents, total_wo_tax_cents, tax_rate, tax_amount_cents, due_date, description)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$clientID, $invoiceNumber, 'DRAFT', $totalCents, $subtotalCents, $taxRate, $taxAmountCents, $dueDate, $description]);
        return ['id' => (int) $db->lastInsertId(), 'number' => $invoiceNumber, 'status' => 'CREATED'];
    } catch (\Throwable $e) {
        error_log('Failed to create invoice: ' . $e->getMessage());
        return ['error' => 'Failed to create invoice'];
    }
}
