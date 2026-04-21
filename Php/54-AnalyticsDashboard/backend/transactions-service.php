<?php

declare(strict_types=1);


function getAllTransactions(PDO $db): array
{
    return $db->query("SELECT t.id, 
                                    a.name as accountName, 
                                    c.name as category, 
                                    t.description, 
                                    t.amount_cents, 
                                    t.submitted_at, 
                                    t.created_at
                             FROM transactions t 
                             JOIN accounts a ON t.account_id = a.id
                             JOIN categories c ON t.category_id = c.id
            
         ORDER BY created_at")->fetchAll(PDO::FETCH_ASSOC);
}

function getAllTransactionsByFilters(PDO $db, array $filters): array
{
    $where = [];
    $params = [];
    if(!empty($filters["account_id"])) {
        $where[] = "t.account_id = ?";
        $params[] = (int) $filters["account_id"];
    }
    if(!empty($filters["category_id"])) {
        $where[] = "t.category_id = ?";
        $params[] = (int) $filters["category_id"];
    }
    if(!empty($filters["from"])) {
        $where[] = "t.submitted_at >= ?";
        $params[] = $filters["from"];
    }
    if(!empty($filters["to"])) {
        $where[] = "t.submitted_at <= ?";
        $params[] = $filters["to"];
    }

    $sql = "SELECT t.*, c.name as categoryName, a.name as accountName
            FROM transactions t
            JOIN categories c ON t.category_id = c.id
            JOIN accounts a ON t.account_id = a.id
    ";
    if(!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    $sql .= " ORDER BY t.submitted_at DESC ";

    $limit = (int) min((int) ($filters["limit"] ?? 20), 100);
    $page = (int) max((int) ($filters["page"] ?? 1), 1);
    $offset = ($page - 1) * $limit;
    $sql .= " LIMIT {$limit} OFFSET {$offset}";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Will import all data as batch
 *
 *  transactions: id, account_id INTEGER (FK), category_id INTEGER (FK), description TEXT,
 *  amount_cents INTEGER (cents, negative=expense, positive=income), submitted_at TEXT, created_at TEXT
 *
 * @param PDO $db
 * @param array $batchData
 * @return string[]
 */
function batchImportTransactions(PDO $db, array $batchData): array
{
    try {
        $db->beginTransaction();

        $stmt = $db->prepare("INSERT INTO transactions(account_id, category_id, description, amount_cents, submitted_at)
                                    VALUES (?, ?, ?, ?, ?)");
        $rowCount = 0;
        foreach ($batchData as $row) {
            $stmt->execute([
                $row['account_id'],
                $row['category_id'],
                $row['description'],
                $row['amount_cents'],
                $row['date'] ?? $row['submitted_at'] ?? date('Y-m-d'),
            ]);
            $rowCount++;
        }
        $db->commit();
        return ['rowsImported' => $rowCount, 'status' => 'success'];
    } catch (\Throwable $err) {
        $db->rollBack();
        error_log('Failed to batch import transactions: ' . $err->getMessage());
        return ['error' => 'Failed to batch import: ' . $err->getMessage()];
    }
}

