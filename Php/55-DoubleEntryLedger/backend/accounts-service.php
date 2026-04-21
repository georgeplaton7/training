<?php
declare(strict_types=1);

/**
 * List every account with its depth in the tree and whether it's a leaf.
 * Leaf accounts = accounts with no children; only leaves can be posted to.
 * Categories (roots + intermediate parents) are returned with is_leaf=false
 * so the frontend can disable them in the dropdown but still show hierarchy.
 */
function listAccounts(PDO $db): array
{
    $sql = "
        WITH RECURSIVE
        /* 1. Walk the tree for ordering + depth (existing behavior). */
        account_tree AS (
            SELECT id, parent_id, code, name, account_type, normal_balance, is_active,
                   0 AS depth,
                   CAST(code AS CHAR(500)) AS path
            FROM accounts
            WHERE parent_id IS NULL

            UNION ALL

            SELECT a.id, a.parent_id, a.code, a.name, a.account_type, a.normal_balance, a.is_active,
                   at.depth + 1,
                   CONCAT(at.path, '.', a.code)
            FROM accounts a
            INNER JOIN account_tree at ON a.parent_id = at.id
        ),
        /* 2. For every account, list all of its descendants INCLUDING itself.
              Lets us roll up a category's balance from its leaves in one GROUP BY. */
        descendants AS (
            SELECT id AS root_id, id AS descendant_id
            FROM accounts
            UNION ALL
            SELECT d.root_id, a.id
            FROM accounts a
            INNER JOIN descendants d ON a.parent_id = d.descendant_id
        ),
        /* 3. Sum debits & credits across each account's subtree.
              Only POSTED entries count toward balances (DRAFT/VOIDED are excluded). */
        account_totals AS (
            SELECT d.root_id,
                   COALESCE(SUM(CASE WHEN e.status = 'POSTED' THEN l.debit_amount_cents  ELSE 0 END), 0) AS total_debit_cents,
                   COALESCE(SUM(CASE WHEN e.status = 'POSTED' THEN l.credit_amount_cents ELSE 0 END), 0) AS total_credit_cents
            FROM descendants d
            LEFT JOIN ledger_entry_lines l ON l.account_id = d.descendant_id
            LEFT JOIN ledger_entries     e ON e.id         = l.entry_id
            GROUP BY d.root_id
        )
        SELECT t.id,
               t.parent_id,
               t.code,
               t.name,
               t.account_type,
               t.normal_balance,
               CAST(t.is_active AS UNSIGNED) AS is_active,
               t.depth,
               NOT EXISTS (SELECT 1 FROM accounts c WHERE c.parent_id = t.id) AS is_leaf,
               COALESCE(at.total_debit_cents,  0) AS total_debit_cents,
               COALESCE(at.total_credit_cents, 0) AS total_credit_cents,
               /* Flip sign by normal_balance so 'positive' always means a normal balance:
                  assets+expenses are debit-normal; liabilities+equity+revenue are credit-normal. */
               CASE WHEN t.normal_balance = 'DEBIT'
                    THEN COALESCE(at.total_debit_cents,  0) - COALESCE(at.total_credit_cents, 0)
                    ELSE COALESCE(at.total_credit_cents, 0) - COALESCE(at.total_debit_cents,  0)
               END AS balance_cents
        FROM account_tree t
        LEFT JOIN account_totals at ON at.root_id = t.id
        WHERE t.is_active = 1
        ORDER BY t.path
    ";

    $rows = $db->query($sql)->fetchAll();

    // Cast so the JSON is clean (no '1'/'0' strings or stringified bigints)
    foreach ($rows as &$r) {
        $r['id']                 = (int) $r['id'];
        $r['parent_id']          = $r['parent_id'] !== null ? (int) $r['parent_id'] : null;
        $r['depth']              = (int) $r['depth'];
        $r['is_active']          = (bool) $r['is_active'];
        $r['is_leaf']            = (bool) $r['is_leaf'];
        $r['total_debit_cents']  = (int) $r['total_debit_cents'];
        $r['total_credit_cents'] = (int) $r['total_credit_cents'];
        $r['balance_cents']      = (int) $r['balance_cents'];
    }
    return $rows;
}
