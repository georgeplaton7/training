<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/services.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

const ROUTE_GET_EXPENSE_REPORTS = 'getExpenseReports';
const ROUTE_GET_CATEGORY_SPENDING = 'getCategorySpending';
const ROUTE_GET_DEPARTMENT_EMPLOYEES = 'getDepartmentEmployees';
const ROUTE_GET_HIGH_VALUE_TX = 'getHighValueTx';
const ROUTE_GET_REPORTS_BY_STATUS = 'getReportsByStatus';
const ROUTE_GET_MISSING_RECEIPTS = 'getMissingReceipts';
const ROUTE_GET_APPROVAL_MANAGER = 'getManagerApprovalAudit';
const ROUTE_GET_TOP_SPENDERS_BY_DEPARTMENT = 'getTopSpendersByDepartment';
const ROUTE_GET_UNMATCHED_CARD_TRANSACTIONS = 'getUnmatchedCardTransactions';
const ROUTE_GET_POLICY_VIOLATIONS_TX = 'getPolicyViolationsTx';
const ROUTE_GET_MONTHLY_EXPENSE_TREND = 'getMonthlyExpenseTrend';
const ROUTE_GET_SLOW_APPROVALS = 'getSlowApprovals';
const ROUTE_GET_DEPARTMENT_BUDGET_ANALYSIS = 'getDepartmentBudgetAnalysis';
const ROUTE_GET_REPEAT_MERCHANTS = 'getRepeatMerchants';
const ROUTE_GET_REIMBURSEMENT_TURNAROUND = 'getReimbursementTurnaround';
const ROUTE_GET_RUNNING_EXPENSE_TOTAL = 'getRunningExpenseTotal';
const ROUTE_GET_RANK_EMPLOYEES_BY_SPENDING = 'getRankEmployeesBySpending';
const ROUTE_GET_EXPENSE_VS_SALARY_RATIO = 'getExpenseVsSalaryRatio';
const ROUTE_GET_CONSECUTIVE_SUBMISSION_STREAKS = 'getConsecutiveSubmissionStreaks';
const ROUTE_GET_MONTH_OVER_MONTH_CHANGE = 'getMonthOverMonthChange';
const ROUTE_GET_AUTO_APPROVAL_ELIGIBILITY = 'getAutoApprovalEligibility';
const ROUTE_GET_DUPLICATE_DETECTION = 'getDuplicateDetection';

// Initial load of the db
$db = initializeDatabase();

// todo - should I make sure we only get GET or POST requests?
$action = $_GET['cmd'] ?? '';

switch ($action) {
    case ROUTE_GET_EXPENSE_REPORTS: {
        $data = getAllExpenseReports($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_CATEGORY_SPENDING: {
        $data = getCategorySpending($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_DEPARTMENT_EMPLOYEES: {
        $data = getDepartmentEmployees($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_HIGH_VALUE_TX: {
        $data = getHighValueTx($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_REPORTS_BY_STATUS: {
        $data = getReportsByStatus($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_MISSING_RECEIPTS: {
        $data = getMissingReceipts($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_APPROVAL_MANAGER: {
        $data = getManagerApprovalAudit($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_TOP_SPENDERS_BY_DEPARTMENT: {
        $data = getTopSpendersByDepartment($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_UNMATCHED_CARD_TRANSACTIONS: {
        $data = getUnmatchedCardTransactions($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_POLICY_VIOLATIONS_TX: {
        $data = getPolicyViolationsTx($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_MONTHLY_EXPENSE_TREND: {
        $data = getMonthlyExpenseTrend($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_SLOW_APPROVALS: {
        $data = getSlowApprovals($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_DEPARTMENT_BUDGET_ANALYSIS: {
        $data = getDepartmentBudgetAnalysis($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_REPEAT_MERCHANTS: {
        $data = getRepeatMerchants($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_REIMBURSEMENT_TURNAROUND: {
        $data = getReimbursementTurnaround($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_RUNNING_EXPENSE_TOTAL: {
        $data = getRunningExpenseTotal($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_RANK_EMPLOYEES_BY_SPENDING: {
        $data = getRankEmployeesBySpending($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_EXPENSE_VS_SALARY_RATIO: {
        $data = getExpenseVsSalaryRatio($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_CONSECUTIVE_SUBMISSION_STREAKS: {
        $data = getConsecutiveSubmissionStreaks($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_MONTH_OVER_MONTH_CHANGE: {
        $data = getMonthOverMonthChange($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_AUTO_APPROVAL_ELIGIBILITY: {
        $data = getAutoApprovalEligibility($db);
        echo json_encode($data);
        break;
    }
    case ROUTE_GET_DUPLICATE_DETECTION: {
        $data = getDuplicateDetection($db);
        echo json_encode($data);
        break;
    }
    default: {
        http_response_code(400);
        echo json_encode(['error' => 'Unknown action']);
    }
}