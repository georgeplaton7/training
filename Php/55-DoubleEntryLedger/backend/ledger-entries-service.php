<?php
declare(strict_types=1);


enum LEDGER_ENTRY_STATUS: string
{
    case DRAFT = "DRAFT";
    case POSTED = "POSTED";
    case VOIDED = "VOIDED";
}


/**
 * Validate and create a journal entry with N balanced lines.
 *
 * Expected body:
 *   {
 *     "description": "Paid February rent",
 *     "reference":   "CHK-1002" | null,
 *     "entry_date":  "2026-02-01",
 *     "lines": [
 *       { "account_id": 21, "debit": 250000, "credit": 0 },
 *       { "account_id":  7, "debit": 0,      "credit": 250000 }
 *     ]
 *   }
 *
 * Amounts are integers in cents. All validation happens in this function;
 * the actual DB INSERT is delegated to insertLedgerEntryWithLines() which
 * you'll implement.
 */
function createLedgerEntry(PDO $db, array $body): array
{
    // ── 1. Shape ────────────────────────────────────────────────
    $description = trim((string) ($body['description'] ?? ''));
    $reference   = isset($body['reference']) && $body['reference'] !== '' ? (string) $body['reference'] : null;
    $entryDate   = (string) ($body['entry_date'] ?? '');
    $lines       = $body['lines'] ?? null;

    if ($description === '')               return ['error' => 'description is required'];
    if (strlen($description) > 500)        return ['error' => 'description too long (max 500)'];
    if ($entryDate === '')                 return ['error' => 'entry_date is required'];

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $entryDate)) {
        return ['error' => 'entry_date must be YYYY-MM-DD'];
    }

    if (!is_array($lines) || count($lines) < 2) {
        return ['error' => 'At least 2 lines required (one debit + one credit)'];
    }

    // ── 2. Per-line shape + row invariant ──────────────────────
    $accountIds = [];
    foreach ($lines as $i => $line) {
        $lineNum = $i + 1;
        if (!is_array($line)) return ['error' => "Line {$lineNum}: not an object"];

        $accountId = $line['account_id'] ?? null;
        $debit     = $line['debit']      ?? null;
        $credit    = $line['credit']     ?? null;

        if (!is_int($accountId) || $accountId <= 0) {
            return ['error' => "Line {$lineNum}: account_id must be a positive integer"];
        }
        if (!is_int($debit)  || $debit  < 0) return ['error' => "Line {$lineNum}: debit must be a non-negative integer (cents)"];
        if (!is_int($credit) || $credit < 0) return ['error' => "Line {$lineNum}: credit must be a non-negative integer (cents)"];

        // Exactly one side non-zero — matches the CHECK constraint in the schema
        $hasDebit  = $debit  > 0;
        $hasCredit = $credit > 0;
        if ($hasDebit === $hasCredit) {
            return ['error' => "Line {$lineNum}: exactly one of debit or credit must be > 0"];
        }

        $accountIds[] = $accountId;
    }

    // ── 3. Account existence + leaf check (one query, not N) ───
    $uniqueIds = array_values(array_unique($accountIds));
    $placeholders = implode(',', array_fill(0, count($uniqueIds), '?'));

    $stmt = $db->prepare("
        SELECT a.id,
               NOT EXISTS (SELECT 1 FROM accounts c WHERE c.parent_id = a.id) AS is_leaf,
               a.is_active
        FROM accounts a
        WHERE a.id IN ({$placeholders})
    ");
    $stmt->execute($uniqueIds);
    $found = $stmt->fetchAll();

    $byId = [];
    foreach ($found as $row) $byId[(int) $row['id']] = $row;

    foreach ($uniqueIds as $id) {
        if (!isset($byId[$id]))                 return ['error' => "Account {$id} does not exist"];
        if (!$byId[$id]['is_active'])           return ['error' => "Account {$id} is inactive"];
        if (!(int) $byId[$id]['is_leaf'])       return ['error' => "Account {$id} is a category — post to a leaf account"];
    }

    // ── 4. Balance invariant ───────────────────────────────────
    $totalDebit  = array_sum(array_column($lines, 'debit'));
    $totalCredit = array_sum(array_column($lines, 'credit'));
    if ($totalDebit !== $totalCredit) {
        return [
            'error' => "Entry does not balance: debits {$totalDebit}¢, credits {$totalCredit}¢, "
                     . 'off by ' . abs($totalDebit - $totalCredit) . '¢',
        ];
    }

    // ── 5. Hand off to DB insert ───────────────────────────────
    try {
        $entryId = insertLedgerEntryWithLines($db, [
            'description' => $description,
            'reference'   => $reference,
            'entry_date'  => $entryDate,
            'lines'       => $lines,
        ]);
    } catch (Throwable $e) {
        error_log('Ledger entry insert failed: ' . $e->getMessage());
        return ['error' => 'Failed to save entry: ' . $e->getMessage()];
    }

    return [
        'id'           => $entryId,
        'description'  => $description,
        'entry_date'   => $entryDate,
        'total_cents'  => $totalDebit,
        'line_count'   => count($lines),
    ];
}

/**
 *
 * Insert 1 row into `ledger_entries` and N rows into `ledger_entry_lines`
 * atomically. Return the new ledger_entries.id.
 *
 *   $db->beginTransaction()
 *   INSERT INTO ledger_entries (description, reference, entry_date)
 *   $entryId = (int) $db->lastInsertId()
 *   foreach ($lines as $i => $line)
 *     INSERT INTO ledger_entry_lines (entry_id, account_id, debit_amount_cents, credit_amount_cents, line_order)
 *   $db->commit()
 *
 * Rethrow on any error — the caller has the outer try/catch.
 */
function insertLedgerEntryWithLines(PDO $db, array $entry): int
{
    $db->beginTransaction();
    try {
        $entryStmt = $db->prepare(
            "INSERT INTO ledger_entries (description, reference, entry_date, status, created_by)
             VALUES (?, ?, ?, ?, ?)"
        );
        $entryStmt->execute([
            $entry["description"],
            $entry["reference"],
            $entry["entry_date"],
            LEDGER_ENTRY_STATUS::POSTED->value,
            "system",
        ]);
        $entryId = (int) $db->lastInsertId();

        // Prepare once, execute N times
        $lineStmt = $db->prepare(
            "INSERT INTO ledger_entry_lines
                (entry_id, account_id, description, debit_amount_cents, credit_amount_cents, line_order)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        foreach ($entry["lines"] as $i => $line) {
            $lineStmt->execute([
                $entryId,
                $line["account_id"],
                $line["description"] ?? null,
                $line["debit"],
                $line["credit"],
                $i + 1,                              // 1-indexed to match seed convention
            ]);
        }

        $db->commit();
        return $entryId;
    } catch (Throwable $err) {
        if ($db->inTransaction()) $db->rollBack();
        error_log("insertLedgerEntryWithLines failed: " . $err->getMessage());
        throw $err;                                  // let createLedgerEntry() format the response
    }
}
