<?php
declare(strict_types=1);

/**
 * Entry points — one per entity. Each is a thin adapter that delegates the
 * shared upload/parse scaffolding to runCsvImport() and provides the
 * per-entity batch function that knows how to insert into its table.
 * @throws Throwable
 */

function importAccounts(PDO $db, array $body): array
{
    return runCsvImport($db, fn(PDO $db, array $rows) => batchImportAccounts($db, $rows));
}

function importLedgerEntries(PDO $db, array $body): array
{
    return runCsvImport($db, fn(PDO $db, array $rows) => batchImportLedgerEntries($db, $rows));
}

function importLedgerEntryLines(PDO $db, array $body): array
{
    return runCsvImport($db, fn(PDO $db, array $rows) => batchImportLedgerEntryLines($db, $rows));
}

/**
 * Shared CSV-import scaffolding: validate $_FILES, parse to rows, hand off to $batchFn.
 * Every per-entity import endpoint funnels through this.
 */
function runCsvImport(PDO $db, callable $batchFn): array
{
    $file = $_FILES['importFile'] ?? null;
    if (!$file) {
        error_log('ERROR: $_FILES["importFile"] is null. Keys: ' . implode(', ', array_keys($_FILES)));
        return ['error' => "No file found in request. Use field name 'importFile'"];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        error_log('ERROR: Upload error code ' . $file['error']);
        return ['error' => 'Upload error code ' . $file['error']];
    }
    if (pathinfo($file['name'] ?? '', PATHINFO_EXTENSION) !== 'csv') {
        return ['error' => 'Only .csv files'];
    }
    if (($file['size'] ?? 0) > 15 * 1024 * 1024) {
        return ['error' => 'Max 15MB'];
    }

    try {
        $rows = csvFileToArray($file);
    } catch (Throwable $err) {
        error_log('CSV parse failed: ' . $err->getMessage());
        return ['error' => 'Failed to parse CSV: ' . $err->getMessage()];
    }

    if (count($rows) === 0) {
        return ['imported' => 0, 'skipped' => 0, 'errors' => ['Empty CSV (no data rows)']];
    }

    try {
        return $batchFn($db, $rows);
    } catch (Throwable $err) {
        error_log('Batch import failed: ' . $err->getMessage());
        return ['error' => 'Import failed: ' . $err->getMessage()];
    }
}

// ────────────────────────────────────────────────────────────────────────────
// Batch importers — one per entity. Prepared statement + transaction + upsert.
// ────────────────────────────────────────────────────────────────────────────

function batchImportAccounts(PDO $db, array $rows): array
{
    $sql = "INSERT INTO accounts (id, parent_id, code, name, account_type, normal_balance)
            VALUES (:id, :parent_id, :code, :name, :account_type, :normal_balance)
            ON DUPLICATE KEY UPDATE
                parent_id      = VALUES(parent_id),
                code           = VALUES(code),
                name           = VALUES(name),
                account_type   = VALUES(account_type),
                normal_balance = VALUES(normal_balance)";
    $stmt = $db->prepare($sql);

    $imported = 0; $skipped = 0; $errors = [];
    $db->beginTransaction();
    try {
        foreach ($rows as $i => $row) {
            if (($row['code'] ?? '') === '' || ($row['name'] ?? '') === '') {
                $skipped++;
                $errors[] = 'Row ' . ($i + 2) . ': missing required code or name';
                continue;
            }
            try {
                $stmt->execute([
                    ':id'             => (int) $row['id'],
                    ':parent_id'      => ($row['parent_id'] ?? '') === '' ? null : (int) $row['parent_id'],
                    ':code'           => $row['code'],
                    ':name'           => $row['name'],
                    ':account_type'   => $row['account_type'],
                    ':normal_balance' => $row['normal_balance'],
                ]);
                $imported++;
            } catch (PDOException $e) {
                $errors[] = 'Row ' . ($i + 2) . ': ' . $e->getMessage();
                $skipped++;
            }
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    return ['imported' => $imported, 'skipped' => $skipped, 'errors' => $errors];
}

function batchImportLedgerEntries(PDO $db, array $rows): array
{
    // status and created_by fall back to their column DEFAULTs; we only seed the 4 CSV columns.
    $sql = "INSERT INTO ledger_entries (id, description, reference, entry_date)
            VALUES (:id, :description, :reference, :entry_date)
            ON DUPLICATE KEY UPDATE
                description = VALUES(description),
                reference   = VALUES(reference),
                entry_date  = VALUES(entry_date)";
    $stmt = $db->prepare($sql);

    $imported = 0; $skipped = 0; $errors = [];
    $db->beginTransaction();
    try {
        foreach ($rows as $i => $row) {
            if (($row['description'] ?? '') === '' || ($row['entry_date'] ?? '') === '') {
                $skipped++;
                $errors[] = 'Row ' . ($i + 2) . ': missing required description or entry_date';
                continue;
            }
            try {
                $stmt->execute([
                    ':id'          => (int) $row['id'],
                    ':description' => $row['description'],
                    ':reference'   => ($row['reference'] ?? '') === '' ? null : $row['reference'],
                    ':entry_date'  => $row['entry_date'],
                ]);
                $imported++;
            } catch (PDOException $e) {
                $errors[] = 'Row ' . ($i + 2) . ': ' . $e->getMessage();
                $skipped++;
            }
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    return ['imported' => $imported, 'skipped' => $skipped, 'errors' => $errors];
}

function batchImportLedgerEntryLines(PDO $db, array $rows): array
{
    // CSV headers: id, entry_id, account_id, debit, credit
    // DB columns:  id, entry_id, account_id, debit_amount_cents, credit_amount_cents
    $sql = "INSERT INTO ledger_entry_lines
                (id, entry_id, account_id, debit_amount_cents, credit_amount_cents, line_order)
            VALUES
                (:id, :entry_id, :account_id, :debit, :credit, :line_order)
            ON DUPLICATE KEY UPDATE
                entry_id            = VALUES(entry_id),
                account_id          = VALUES(account_id),
                debit_amount_cents  = VALUES(debit_amount_cents),
                credit_amount_cents = VALUES(credit_amount_cents),
                line_order          = VALUES(line_order)";
    $stmt = $db->prepare($sql);

    // Derive line_order per entry — first line of entry 42 is 1, next is 2, etc.
    // The seed CSV is already grouped by entry_id in order, so counting as we go works.
    $lineOrderPerEntry = [];
    $imported = 0; $skipped = 0; $errors = [];

    $db->beginTransaction();
    try {
        foreach ($rows as $i => $row) {
            $entryId = (int) ($row['entry_id'] ?? 0);
            $accountId = (int) ($row['account_id'] ?? 0);
            $debit  = (int) ($row['debit']  ?? 0);
            $credit = (int) ($row['credit'] ?? 0);

            if ($entryId === 0 || $accountId === 0) {
                $skipped++;
                $errors[] = 'Row ' . ($i + 2) . ': missing entry_id or account_id';
                continue;
            }
            // Row-level invariant — matches the CHECK constraint in the schema.
            $hasDebit  = $debit  > 0;
            $hasCredit = $credit > 0;
            if ($hasDebit === $hasCredit) {          // both or neither
                $skipped++;
                $errors[] = 'Row ' . ($i + 2) . ': a line must have exactly one side non-zero';
                continue;
            }

            $lineOrderPerEntry[$entryId] = ($lineOrderPerEntry[$entryId] ?? 0) + 1;

            try {
                $stmt->execute([
                    ':id'         => (int) $row['id'],
                    ':entry_id'   => $entryId,
                    ':account_id' => $accountId,
                    ':debit'      => $debit,
                    ':credit'     => $credit,
                    ':line_order' => $lineOrderPerEntry[$entryId],
                ]);
                $imported++;
            } catch (PDOException $e) {
                $errors[] = 'Row ' . ($i + 2) . ': ' . $e->getMessage();
                $skipped++;
            }
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    return ['imported' => $imported, 'skipped' => $skipped, 'errors' => $errors];
}

// ────────────────────────────────────────────────────────────────────────────
// CSV parse helper — security-checked, header-sanitized, width-reconciled.
// ────────────────────────────────────────────────────────────────────────────

/**
 * Parse an uploaded CSV into an array of associative rows.
 * ['column_name' => 'value', ...] per row. All values are strings — cast at insert time.
 *
 * @throws RuntimeException on bad upload, unreadable file, or malformed header.
 */
function csvFileToArray(array $file): array
{
    if (!is_string($file['tmp_name']) || $file['tmp_name'] === '') {
        throw new RuntimeException('Missing uploaded file path');
    }
    if (!is_uploaded_file($file['tmp_name']) || !is_file($file['tmp_name'])) {
        throw new RuntimeException('File did not come from HTTP upload');
    }

    $handle = null;
    try {
        $handle = fopen($file['tmp_name'], 'r');
        if (!$handle) throw new RuntimeException('Cannot open CSV');

        $headers = fgetcsv($handle, 0, ',', '"', '');
        if ($headers === false) return [];

        // Strip UTF-8 BOM from first header (Excel exports start with \xEF\xBB\xBF)
        if (isset($headers[0]) && str_starts_with($headers[0], "\xEF\xBB\xBF")) {
            $headers[0] = substr($headers[0], 3);
        }
        $headers = array_map(
            static fn($h) => is_string($h) ? trim($h) : '',
            $headers
        );

        if (count($headers) === 0)                             throw new RuntimeException('CSV header is empty');
        if (in_array('', $headers, true))                      throw new RuntimeException('CSV has empty header cells');
        if (count($headers) !== count(array_unique($headers))) throw new RuntimeException('CSV has duplicate header names');

        $headerCount = count($headers);
        $rows = [];
        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if ($row === [null] || $row === []) continue;
            if (count($row) < $headerCount) $row = array_pad($row, $headerCount, null);
            if (count($row) > $headerCount) $row = array_slice($row, 0, $headerCount);
            $rows[] = array_combine($headers, $row);
        }
        return $rows;
    } finally {
        if (is_resource($handle)) fclose($handle);
    }
}
