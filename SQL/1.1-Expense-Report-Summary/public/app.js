
const URL = "http://localhost:8000/backend"

prepareTabs();

const TABS = {
    "tab1": {
        id: "tab1",
        apiCmd: 'getExpenseReports',
        title: 'Expenses Report summary',
        headers: ["Report title", "Employee name", "Status", "Total amount $"],
        columns: row => `
                    <td>${row.title}</td>
                    <td>${row.name}</td>
                    <td>${row.status}</td>
                    <td>${centsToDollars(row.totalCents)}</td>
                `
    },
    "tab2": {
        id: "tab2",
        apiCmd: 'getCategorySpending',
        title: 'Category spending',
        headers: ["Category", "Total amount $"],
        columns: row => `
                    <td>${row.category}</td>
                    <td>${centsToDollars(row.totalCents)}</td>
                `
    },
    "tab3": {
        id: "tab3",
        apiCmd: 'getDepartmentEmployees',
        title: 'Department employees',
        headers: ["Department", "Total employees"],
        columns: row => `
                    <td>${row.department}</td>
                    <td>${row.totalEmployees}</td>
                `
    },
    "tab4": {
        id: "tab4",
        apiCmd: 'getHighValueTx',
        title: 'High value tx (>500$)',
        headers: ["Merchant", "Category", "Employee", "Total amount $"],
        columns: row => `
                    <td>${row.merchant}</td>
                    <td>${row.category}</td>
                    <td>${row.employee}</td>
                    <td>${centsToDollars(row.totalCents) + " " + row.currency}</td>
                `
    },
    "tab5": {
        id: "tab5",
        apiCmd: 'getReportsByStatus',
        title: 'Reports by status',
        headers: ["Report", "Status", "Count"],
        columns: row => `
                    <td>${row.name}</td>
                    <td>${row.status}</td>
                    <td>${row.totalCount}</td>
                `
    },
    "tab6": {
        id: "tab6",
        apiCmd: 'getMissingReceipts',
        title: 'Missing receipts',
        headers: ["Employee name", "Merchant", "Policy name", "Total $"],
        columns: row => `
                    <td>${row.employeeName}</td>
                    <td>${row.merchant}</td>
                    <td>${row.policyName}</td>
                    <td>${centsToDollars(row.totalCents) + " " + row.currency}</td>
                `
    },
    "tab7": {
        id: "tab7",
        apiCmd: 'getManagerApprovalAudit',
        title: 'Manager approval audit',
        headers: ["Report", "Submitter", "Approver", "Submitter Manager"],
        columns: row => `
                    <td>${row.report}</td>
                    <td>${row.submitterName}</td>
                    <td>${row.approverName}</td>
                    <td>${row.managerName}</td>
                `
    },
    "tab8": {
        id: "tab8",
        apiCmd: 'getTopSpendersByDepartment',
        title: 'Top Spenders by department',
        headers: ["Department", "Employee name", "Total $"],
        columns: row => `
                    <td>${row.department}</td>
                    <td>${row.employeeName}</td>
                    <td>${centsToDollars(row.totalCents)}</td>
                `
    },
    "tab9": {
        id: "tab9",
        apiCmd: 'getUnmatchedCardTransactions',
        title: 'Unmatched Card Transactions',
        headers: ["Cardholder name", "Card last four", "Merchant", "How many days", "Total $"],
        columns: row => `
                    <td>${row.cardholderName}</td>
                    <td>${row.cardLastFour}</td>
                    <td>${row.merchant}</td>
                    <td>${row.daysAgo}</td>
                    <td>${centsToDollars(row.totalCents)}</td>
                `
    },
    "tab10": {
        id: "tab10",
        apiCmd: 'getPolicyViolationsTx',
        title: 'Policy Violating Transactions',
        headers: ["Employee name", "Merchant", "Transaction amount $", "Policy name", "Policy limit $"],
        columns: row => `
                    <td>${row.employeeName}</td>
                    <td>${row.merchant}</td>
                    <td>${centsToDollars(row.transactionAmount)}</td>
                    <td>${row.policyName}</td>
                    <td>${centsToDollars(row.policyLimit)}</td>
                `
    },
    "tab11": {
        id: "tab11",
        apiCmd: 'getMonthlyExpenseTrend',
        title: 'Monthly Expense Trend',
        headers: ["Month", "Count tx", "Avg tx amount $"],
        columns: row => `
                    <td>${row.txMonth}</td>
                    <td>${row.countTx}</td>
                    <td>${centsToDollars(row.avgTxAmount)}</td>
                `
    },
    "tab12": {
        id: "tab12",
        apiCmd: 'getSlowApprovals',
        title: 'Slow Approvals',
        headers: ["Report title", "Submitter name", "Approver name", 'Submitted date', 'Approved date', 'Count Days'],
        columns: row => `
                    <td>${row.reportTitle}</td>
                    <td>${row.submitterName}</td>
                    <td>${row.approverName}</td>
                    <td>${row.submittedDate}</td>
                    <td>${row.approvedDate}</td>
                    <td>${row.countDays}</td>
                `
    },
    "tab13": {
        id: "tab13",
        apiCmd: 'getDepartmentBudgetAnalysis',
        title: 'Department Budget Analysis',
        headers: ["Number of employees", "Total expenses",
            "Total reimbursed amount", 'Approved (not yet reimbursed)'],
        columns: row => `
                    <td>${row.totalEmployees}</td>
                    <td>${row.totalExpenses}</td>
                    <td>${centsToDollars(row.totalReimbursedAmount)}</td>
                    <td>${centsToDollars(row.outstandingAmount)}</td>
                `
    },
    "tab14": {
        id: "tab14",
        apiCmd: 'getRepeatMerchants',
        title: 'Repeat Merchants',
        headers: ["Merchant", "Employees", "Total $", "Transactions"],
        columns: row => `
                    <td>${row.merchantName}</td>
                    <td>${row.countEmployees}</td>
                    <td>${row.totalDollars}</td>
                    <td>${row.countTransactions}</td>
                `
    },
    "tab15": {
        id: "tab15",
        apiCmd: 'getReimbursementTurnaround',
        title: 'Reimbursement Turnaround',
        headers: ["Method", "Avg Days"],
        columns: row => `
                    <td>${row.method}</td>
                    <td>${Number(row.avgDays).toFixed(1)}</td>
                `
    },
    "tab16": {
        id: "tab16",
        apiCmd: 'getRunningExpenseTotal',
        title: 'Running Expense Total',
        headers: ["Employee", "Date", "Merchant", "Amount $", "Cumulative $"],
        columns: row => `
                    <td>${row.employeeName}</td>
                    <td>${row.createdAt}</td>
                    <td>${row.merchant}</td>
                    <td>${centsToDollars(row.amountCents)}</td>
                    <td>${centsToDollars(row.cumulativeTotal)}</td>
                `
    },
    "tab17": {
        id: "tab17",
        apiCmd: 'getRankEmployeesBySpending',
        title: 'Rank Employees by Spending',
        headers: ["Department", "Employee", "Total $", "Rank"],
        columns: row => `
                    <td>${row.department}</td>
                    <td>${row.employeeName}</td>
                    <td>${centsToDollars(row.totalCents)}</td>
                    <td>${row.deptRank}</td>
                `
    },
    "tab18": {
        id: "tab18",
        apiCmd: 'getExpenseVsSalaryRatio',
        title: 'Expense vs Salary Ratio',
        headers: ["Employee", "Department", "Salary $", "Expenses $", "Ratio %"],
        columns: row => `
                    <td>${row.employeeName}</td>
                    <td>${row.department}</td>
                    <td>${Number(row.salaryDollars).toLocaleString()}</td>
                    <td>${Number(row.totalExpensesDollars).toLocaleString()}</td>
                    <td>${row.ratioPercent}%</td>
                `
    },
    "tab19": {
        id: "tab19",
        apiCmd: 'getConsecutiveSubmissionStreaks',
        title: 'Consecutive Submission Streaks',
        headers: ["Employee", "Streak Start", "Streak Length"],
        columns: row => `
                    <td>${row.employeeName}</td>
                    <td>${row.streakStart}</td>
                    <td>${row.streakLength} months</td>
                `
    },
    "tab20": {
        id: "tab20",
        apiCmd: 'getMonthOverMonthChange',
        title: 'Month-over-Month Change',
        headers: ["Month", "Spending $", "Previous $", "Change %"],
        columns: row => `
                    <td>${row.month}</td>
                    <td>${centsToDollars(row.totalSpending)}</td>
                    <td>${row.previousMonthSpending ? centsToDollars(row.previousMonthSpending) : '—'}</td>
                    <td>${row.percentChange !== null ? row.percentChange + '%' : '—'}</td>
                `
    },
    "tab21": {
        id: "tab21",
        apiCmd: 'getAutoApprovalEligibility',
        title: 'Auto-Approval Eligibility',
        headers: ["Report", "Employee", "Policy", "Max Tx $", "Threshold $", "Auto-Approve?"],
        columns: row => `
                    <td>${row.reportTitle}</td>
                    <td>${row.employeeName}</td>
                    <td>${row.policyName}</td>
                    <td>${centsToDollars(row.maxTxAmount)}</td>
                    <td>${centsToDollars(row.autoApproveThreshold)}</td>
                    <td>${row.canAutoApprove === 1 || row.canAutoApprove === '1' ? 'Yes' : 'No'}</td>
                `
    },
    "tab22": {
        id: "tab22",
        apiCmd: 'getDuplicateDetection',
        title: 'Duplicate Detection',
        headers: ["Tx #1", "Tx #2", "Employee", "Merchant", "Amount $", "Date 1", "Date 2", "Gap"],
        columns: row => `
                    <td>${row.txID1}</td>
                    <td>${row.txID2}</td>
                    <td>${row.employeeName}</td>
                    <td>${row.merchant}</td>
                    <td>${centsToDollars(row.amountCents)}</td>
                    <td>${row.date1}</td>
                    <td>${row.date2}</td>
                    <td>${row.dayGap} days</td>
                `
    }
}

fetchAndRenderTab(TABS["tab1"]);

function prepareTabs() {
    document.querySelectorAll(".tab-title").forEach(tab => {
        tab.addEventListener("click", setCurrentTab)
    })
}

function setCurrentTab(event) {
    const crtTab = event.currentTarget;
    const targetId = crtTab.dataset.tab;
    const targetBodyId = targetId + "-body";
    console.log("Setting current tab to:" + targetId);

    // Toggle tab headers
    document.querySelectorAll(".tab-title").forEach(tab => {
        tab.classList.remove("active");
    });
    crtTab.classList.add("active");

    // Toggle tab bodies
    document.querySelectorAll(".tab-content").forEach(content => {
        content.classList.remove("active");
    });
    document.getElementById(targetBodyId).classList.add("active");

    fetchAndRenderTab(TABS[targetId]);
}

async function fetchAndRenderTab(tabConfig) {
    const data = await fetchData(tabConfig.apiCmd);
    renderTabTable(data, tabConfig)
}

async function fetchData(cmd) {
    const response = await fetch(`${URL}/api.php?cmd=${cmd}`);
    return await response.json();
}

function renderTabTable(data, tabConfig) {
    console.log("renderTabTable", data);
    const tableBodyHtml = document.getElementById(tabConfig.id + "-body");

    const headerRow = tabConfig.headers.map(h => `<th>${h}</th>`).join('');
    const bodyRows = data.map(row => `<tr>${tabConfig.columns(row)}</tr>`).join('');

    tableBodyHtml.innerHTML = `
          <table class="table">                                                                                                                                                                                                                                                                               
              <thead><tr>${headerRow}</tr></thead>                
              <tbody>${bodyRows}</tbody>
          </table>                                                                                                                                                                                                                                                                                            
      `;
}


// Utils
function centsToDollars(value) {
    if(value) {
        return (value / 100).toLocaleString("en-US", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }
    return 0;
}