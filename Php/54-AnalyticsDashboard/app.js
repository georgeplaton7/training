

const URL = "http://localhost:8000/backend/api.php?cmd=";

const TABLES = {
    "accountsContainer": {
        htmlId: "accountsContainer",
        title: "Accounts",
        apiCmd: "getAccounts",
        tableHeaders: ["Name", "Type", "Balance $", "Created At"],
        tableRows: (row) => `
                    <td>${row?.name}</td>
                    <td>${row?.type}</td>
                    <td>${centsToDollars(row?.balance_cents)}$</td>
                    <td>${formatDate(row?.created_at)}</td>
                    `
    },
    "categoriesContainer": {
        htmlId: "categoriesContainer",
        title: "Categories",
        apiCmd: "getCategories",
        tableHeaders: ["Name", "Color", "Budget Monthly $", "Created At"],
        tableRows: (row) => `
                    <td>${row?.name}</td>
                    <td>${row?.color}</td>
                    <td>${centsToDollars(row?.budget_monthly_cents)}$</td>
                    <td>${formatDate(row?.created_at)}</td>
                    `
    },
    "transactionsContainer": {
        htmlId: "transactionsContainer",
        title: "Transactions",
        apiCmd: "getTransactions",
        tableHeaders: ["Account Name", "Category", "Description", "Amount $", "Submitted At", "Created At"],
        tableRows: (row) => `
                    <td>${row?.accountName}</td>
                    <td>${row?.category}</td>
                    <td>${row?.description}</td>
                    <td>${centsToDollars(row?.amount_cents)}$</td>
                    <td>${formatDate(row?.submitted_at)}</td>
                    <td>${formatDate(row?.created_at)}</td>
                    `
    },
    "runningBalancePerAccount": {
        htmlId: "runningBalancePerAccount",
        title: "Running balance per account",
        apiCmd: "getRunningBalancePerAccount",
        tableHeaders: ["Account", "Category", "Description", "Amount", "Date", "Running Balance"],
        tableRows: (row) => `
                    <td>${row?.accountName}</td>
                    <td>${row?.category}</td>
                    <td>${row?.description}</td>
                    <td class="${row?.amount_cents >= 0 ? 'positive' : 'negative'}">${centsToDollars(row?.amount_cents)}</td>
                    <td>${formatDate(row?.submitted_at)}</td>
                    <td>${centsToDollars(row?.runningBalance)}</td>
                    `
    },
    "monthlyTrends": {
        htmlId: "monthlyTrends",
        title: "Monthly Trends",
        apiCmd: "getMonthlyTrends",
        tableHeaders: ["Month", "Income", "Expenses", "Prev Income", "Prev Expenses", "Income Chg", "Expense Chg", "Income %", "Expense %"],
        tableRows: (row) => `
                    <td>${row?.month}</td>
                    <td class="positive">${centsToDollars(row?.income)}</td>
                    <td class="negative">${centsToDollars(row?.expense)}</td>
                    <td>${row?.prev_month_income ? centsToDollars(row.prev_month_income) : '—'}</td>
                    <td>${row?.prev_month_expense ? centsToDollars(row.prev_month_expense) : '—'}</td>
                    <td class="${row?.income_change >= 0 ? 'positive' : 'negative'}">${row?.income_change !== null ? centsToDollars(row.income_change) : '—'}</td>
                    <td class="${row?.expense_change >= 0 ? 'negative' : 'positive'}">${row?.expense_change !== null ? centsToDollars(row.expense_change) : '—'}</td>
                    <td>${row?.income_change_pct !== null ? row.income_change_pct + '%' : '—'}</td>
                    <td>${row?.expense_change_pct !== null ? row.expense_change_pct + '%' : '—'}</td>
                    `
    },
    "topSpendingStreaks": {
        htmlId: "topSpendingStreaks",
        title: "Top Spending Streaks (>$50/day)",
        apiCmd: "getTopSpendingStreaks",
        tableHeaders: ["Start", "End", "Days", "Total Spent"],
        tableRows: (row) => `
                    <td>${row?.startDay}</td>
                    <td>${row?.endDay}</td>
                    <td>${row?.lengthStreak} days</td>
                    <td class="negative">${centsToDollars(row?.totalSpent)}</td>
                    `
    },
    "budgetVsActual": {
        htmlId: "budgetVsActual",
        title: "Budget vs Actual",
        apiCmd: "getBudgetVsActual",
        tableHeaders: ["#", "Category", "Month", "Budget", "Actual", "Variance", "Usage %"],
        tableRows: (row) => {
            const over = row?.variance < 0;
            return `
                    <td>${row?.monthSeq}</td>
                    <td>${row?.name}</td>
                    <td>${row?.txMonth}</td>
                    <td>${centsToDollars(row?.budget)}</td>
                    <td>${centsToDollars(row?.actualSpent)}</td>
                    <td class="${over ? 'over-budget' : 'positive'}">${centsToDollars(row?.variance)}</td>
                    <td class="${row?.percentageUsed > 100 ? 'over-budget' : ''}">${row?.percentageUsed ?? '—'}%</td>
                    `;
        }
    },
    "dailySpending": {
        htmlId: "dailySpending",
        title: "Daily Spending",
        apiCmd: "getDailySpending",
        tableHeaders: ["Date", "Received", "Spent", "7-Day Avg", "Cumulative Spent"],
        tableRows: (row) => `
                    <td>${row?.txDay}</td>
                    <td class="positive">${centsToDollars(row?.moneyReceived)}</td>
                    <td class="negative">${centsToDollars(row?.moneySpent)}</td>
                    <td>${centsToDollars(row?.weekAverage)}</td>
                    <td>${centsToDollars(row?.totalSpent)}</td>
                    `
    },
    "categoryRanking": {
        htmlId: "categoryRanking",
        title: "Category Ranking",
        apiCmd: "getCategoryRanking",
        tableHeaders: ["Rank", "Category", "Total Spent", "Tx Count", "Avg Amount", "Budget", "Usage %", "Remaining"],
        tableRows: (row) => `
                    <td>${row?.rnk <= 3 ? ['🥇','🥈','🥉'][row.rnk - 1] : row.rnk}</td>
                    <td><span class="badge" style="background:${row?.color}">${row?.name}</span></td>
                    <td>${centsToDollars(row?.totalSpent)}</td>
                    <td>${row?.txCount}</td>
                    <td>${centsToDollars(row?.avgAmount)}</td>
                    <td>${centsToDollars(row?.budget_monthly_cents)}</td>
                    <td class="${row?.budgetUsagePct > 100 ? 'over-budget' : ''}">${row?.budgetUsagePct ?? '—'}%</td>
                    <td class="${row?.budgetRemaining < 0 ? 'over-budget' : 'positive'}">${centsToDollars(row?.budgetRemaining)}</td>
                    `
    }

}


preparePage();
setupPagination();
fetchAndRenderSummary();
fetchAndRender(TABLES["accountsContainer"]);

// --- Pagination for Transactions ---
let currentPage = 1;
const PAGE_SIZE = 20;

function setupPagination() {
    document.getElementById('prevPage').addEventListener('click', () => {
        if (currentPage > 1) { currentPage--; loadTransactionsPage(); }
    });
    document.getElementById('nextPage').addEventListener('click', () => {
        currentPage++; loadTransactionsPage();
    });
}

async function loadTransactionsPage() {
    const config = TABLES['transactionsContainer'];
    const data = await apiGet(`${config.apiCmd}&page=${currentPage}&limit=${PAGE_SIZE}`);
    const el = document.querySelector('#transactionsContainer > .tab-table');

    if (!data?.length) {
        el.innerHTML = '<p>No data.</p>';
    } else {
        const hdr = config.tableHeaders.map(h => `<th>${h}</th>`).join('');
        const rows = data.map(r => `<tr>${config.tableRows(r)}</tr>`).join('');
        el.innerHTML = `<table class="table"><thead><tr>${hdr}</tr></thead><tbody>${rows}</tbody></table>`;
    }

    document.getElementById('pageInfo').textContent = `Page ${currentPage}`;
    document.getElementById('prevPage').disabled = currentPage <= 1;
    document.getElementById('nextPage').disabled = !data || data.length < PAGE_SIZE;
}

async function fetchAndRenderSummary() {
    const data = await apiGet('getAnalyticsSummary');
    if (!data || data.length === 0) return;
    const s = data[0];
    const net = (s.totalIncome || 0) + (s.totalExpense || 0);
    document.getElementById('statCards').innerHTML = `
        <div class="stat-card">
            <div class="label">Total Income</div>
            <div class="value positive">${centsToDollars(s.totalIncome)}</div>
        </div>
        <div class="stat-card">
            <div class="label">Total Expenses</div>
            <div class="value negative">${centsToDollars(s.totalExpense)}</div>
        </div>
        <div class="stat-card">
            <div class="label">Net</div>
            <div class="value ${net >= 0 ? 'positive' : 'negative'}">${centsToDollars(net)}</div>
        </div>
        <div class="stat-card">
            <div class="label">This Month</div>
            <div class="value negative">${centsToDollars(s.thisMonthExpense)}</div>
        </div>
        <div class="stat-card">
            <div class="label">Last Month</div>
            <div class="value negative">${centsToDollars(s.lastMonthExpense)}</div>
        </div>
    `;
}

function preparePage() {
    document.querySelectorAll(".tab-header").forEach(tab => {
        tab.addEventListener("click", setActiveTab);
    })

}

function setActiveTab(event) {
    const tab = event.currentTarget;
    const htmlId = tab.dataset.tab;

    document.querySelectorAll(".tab-header").forEach(tab => {
        tab.classList.remove("active");
    })

    tab.classList.add("active");

    document.querySelectorAll(".tab-content").forEach(tab => {
        tab.classList.remove("active");
    })

    const htmlElem = document.querySelector("#" + htmlId);
    htmlElem.classList.add("active");

    if (htmlId === 'transactionsContainer') {
        currentPage = 1;  // reset to page 1 on tab switch
        loadTransactionsPage();
    } else {
        fetchAndRender(TABLES[htmlId]);
    }
}

async function fetchAndRender(tableConfig) {
    const data = await apiGet(tableConfig.apiCmd);
    renderTable(tableConfig, data);
}

async function apiGet(apiCmd) {
    const data = await fetch(URL + apiCmd);
    if(!data.ok) {
        console.error("Failed to get data from backend:" + apiCmd);
        return null;
    }
    return await data.json();
}

function renderTable(tableConfig, data) {
    const htmlContainer = document.getElementById(tableConfig.htmlId);
    if(!data || data.length === 0) {
        htmlContainer.innerHTML = "<p>No data to show</p>";
        return;
    }

    const tableHeaders = tableConfig.tableHeaders.map(h => `<th>${h}</th>`).join("");
    const tableRows = data.map(row => `<tr>${tableConfig.tableRows(row)}</tr>`).join("");

    let htmlTable = `
        <div class="container">
        <h3>${tableConfig.title}</h3>
        <table class="table">
            <thead><tr>${tableHeaders}</tr></thead>
            <tbody>${tableRows}</tbody>
         </table>
    </div>`;
    htmlContainer.innerHTML = htmlTable;
}

function centsToDollars(value) {
    if(value) {
        return (value / 100).toLocaleString("en-US", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        })
    }
    return 0;
}

function formatDate(date) {
    if(date) {
        return new Date(date).toLocaleString("en-US", {year: "numeric", month: "numeric",
            day: "numeric", hour: "numeric", minute: "numeric"});
    }
    return "";
}