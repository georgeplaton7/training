<?php

declare(strict_types=1);


function getCategoryRanking(PDO $db): array
{
    return $db->query("
    
WITH categoriesSpending AS (                                                                                                                                                                                                                                                                                                    
      SELECT c.id, c.name, c.budget_monthly_cents, c.color,                                                                                                                                                                                                                                                                       
             ABS(SUM(CASE WHEN t.amount_cents < 0 THEN t.amount_cents ELSE 0 END)) AS totalSpent,
             COUNT(t.id) AS txCount,          
             ABS(ROUND(AVG(CASE WHEN t.amount_cents < 0 THEN t.amount_cents END))) AS avgAmount
      FROM categories c                                                                                                                                                                                                                                                                                                           
      LEFT JOIN transactions t ON c.id = t.category_id                                                                                                                                                                                                                                                                            
      GROUP BY c.id, c.name, c.budget_monthly_cents, c.color                                                                                                                                                                                                                                                                      
  )                                                                                                                                                                                                                                                                                                                               
  SELECT name, color, totalSpent, txCount, avgAmount, budget_monthly_cents,
         DENSE_RANK() OVER (ORDER BY totalSpent DESC) AS rnk,                                                                                                                                                                                                                                                                     
         ROUND(totalSpent * 100.0 / NULLIF(budget_monthly_cents, 0), 1) AS budgetUsagePct,
         budget_monthly_cents - totalSpent AS budgetRemaining                                                                                                                                                                                                                                                                     
  FROM categoriesSpending                                                                                                                                                                                                                                                                                                         
  ORDER BY totalSpent DESC
    
    ")->fetchAll(PDO::FETCH_ASSOC);
}

function getDailySpending(PDO $db): array
{
    return $db->query("WITH dailySpent as (
    SELECT 
      DATE_FORMAT(t.submitted_at, '%Y-%m-%d') as txDay,
      SUM(CASE WHEN t.amount_cents > 0 THEN t.amount_cents ELSE 0 END) as moneyReceived,
      SUM(CASE WHEN t.amount_cents < 0 THEN t.amount_cents ELSE 0 END) as moneySpent
      
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    GROUP BY txDay
) 
SELECT 
  txDay, moneyReceived,  moneySpent,
  AVG(moneySpent) OVER(ORDER BY txDay ROWS BETWEEN 6 PRECEDING AND CURRENT ROW) as weekAverage,
  SUM(moneySpent) OVER(ORDER BY txDay) as totalSpent
FROM dailySpent")->fetchAll(PDO::FETCH_ASSOC);

}

function batchImportCategories(PDO $db, array $batchData): array
{
    try {
        $db->beginTransaction();
        $stmt = $db->prepare("INSERT INTO categories(name, budget_monthly_cents, color) VALUES(?, ?, ?)");

        $rowCount = 0;
        foreach($batchData as $row) {
            $stmt->execute([$row["name"], $row["budget_monthly_cents"], $row["color"]]);
            $rowCount++;
        }
        $db->commit();

        return ['rowsImported' => $rowCount, 'status' => 'success'];
    } catch (\Throwable $e) {
        $db->rollBack();
        error_log('Failed to import categories: ' . $e->getMessage());
        return ['error' => 'Failed to import categories: ' . $e->getMessage()];
    }
}

function getAllCategories(PDO $db): array
{
    return $db->query("SELECT * FROM categories ORDER BY created_at")->fetchAll(PDO::FETCH_ASSOC);
}