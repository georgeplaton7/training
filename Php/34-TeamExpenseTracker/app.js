const URL = "http://localhost:8000/backend/api.php?cmd="

const NEXT_ACTION = { DRAFT: 'APPROVE', APPROVED: 'REIMBURSE' };

let expenses = [];

const TABS = {
    "tab1": {
        id: "tab1",
        apiCmd: "getEmployees",
        tableHeaders: ["Name", "Email", "Department", "Role", "Monthly Budget"],
        tableRows: (row) => `
                    <td>${row?.name}</td>
                    <td>${row?.email}</td>
                    <td>${row?.department}</td>
                    <td>${row?.role}</td>
                    <td>${centsToDollars(row?.monthly_budget_cents)}</td>
        `
    },
    "tab2": {
        id: "tab2",
        apiCmd: "getExpenses",
        tableHeaders: ["Employee", "Merchant", "Category", "Amount", "Status", "Date", "Actions"],
        tableRows: (row) => `
                    <td>${row?.employeeName ?? ''}</td>
                    <td>${row?.merchant}</td>
                    <td>${row?.category}</td>
                    <td>${centsToDollars(row?.amount_cents)}</td>
                    <td>${row?.status}</td>
                    <td>${row?.expense_date}</td>
                    <td>${NEXT_ACTION[row.status] ? `<button class="btn-action btn-${NEXT_ACTION[row.status].toLowerCase()}" data-status="${row.status}" data-id="${row.id}">${NEXT_ACTION[row.status]}</button>` : ''}</td>
        `
    },
    "tab3": {
        id: "tab3",
        apiCmd: "getReimbursements",
        tableHeaders: ["Employee", "Merchant", "Amount", "Method", "Processed at"],
        tableRows: (row) => `
                    <td>${row?.employeeName ?? ''}</td>
                    <td>${row?.merchant ?? ''}</td>
                    <td>${centsToDollars(row?.amount_cents)}</td>
                    <td>${row?.method}</td>
                    <td>${row?.processed_at}</td>
        `
    }
}

const createEmployeeForm = document.querySelector("#createEmployeeForm");
const createEmployeeBtn = document.querySelector("#createEmployeeBtn");
const createExpenseForm = document.querySelector("#createExpenseForm");
const createExpenseBtn = document.querySelector("#createExpenseBtn");
const errorContainer = document.querySelector("#errorContainer");
const employeeSelect = document.querySelector("#employeeSelect");


prepareTabs();
preparePage();
fetchAndRenderData("tab1");

function prepareTabs() {
    document.querySelectorAll(".header-tab").forEach(tab => {
        tab.addEventListener("click", setTabActive);
    })
}

function preparePage() {
    // Generic: enable submit button when all required fields are filled
    document.querySelectorAll('form').forEach(form => {
        const btn = document.querySelector(form.dataset.submitBtn);
        if (!btn) return;
        form.addEventListener('input', () => {
            btn.disabled = !form.checkValidity();
        });
    });

    createEmployeeForm.addEventListener('submit', createNewEmployee);
    createExpenseForm.addEventListener('submit', createNewExpense);

    fillEmployeeSelect();
}

function afterRender(tabId) {
    switch (tabId) {
        case "tab1": {
            break;
        }
        case "tab2": {
            initExpenseButtons();
            break;
        }
        case "tab3": {
            break;
        }
        default: {
            console.error("No such tab:" + tabId);
        }
    }
}

function initExpenseButtons() {
    document.querySelectorAll("button.btn-action").forEach(btn => {
        btn.addEventListener("click", processExpense);
    })
}

async function processExpense(event) {
    const btn = event.currentTarget;
    const expenseId = btn.dataset.id;
    const expenseStatus = btn.dataset.status;
    let cmd = expenseStatus === "DRAFT" ? "approveExpense": "reimburseExpense";
    const data = await apiPost(cmd, {
        id: expenseId
    });
    fetchAndRenderData("tab2");
}

async function createNewEmployee(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const formData = Object.fromEntries(new FormData(form));
    const result = await apiPost("createEmployee", formData);
    if(result["error"]) {
        showError(result["error"]);
    } else {
        await fetchAndRenderData("tab1");
    }
}

async function createNewExpense(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const formData = Object.fromEntries(new FormData(form));
    formData.name = formData.description;
    const result = await apiPost("createExpense", formData);
    if (result["error"]) {
        showError(result["error"]);
    } else {
        form.reset();
        const btn = document.querySelector(form.dataset.submitBtn);
        if (btn) btn.disabled = true;
        await fetchAndRenderData("tab2");
    }
}

async function fillEmployeeSelect() {
    const employees = await apiGet("getEmployees");
    if(!employees || employees.length <= 0) {
        console.error("No employees fetched");
        return;
    }
    console.log("Employees", employees);
    let htmlSelect = '';
    for(let i = 0; i < employees.length; i++) {
        const crt = employees[i];
        htmlSelect += `<option value="${crt.id}">${crt.name}</option>`;
    }
    document.querySelector("#employeeSelect").innerHTML = htmlSelect;
}

function showError(error) {
    errorContainer.classList.add("active");
    errorContainer.textContent = error;
    setTimeout(() => {
        errorContainer.textContent = "";
        errorContainer.classList.remove("active");
    }, 3000);
}

async function apiPost(cmd, body) {
    const result = await fetch(URL + cmd, {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify(body)
    });
    if(!result.ok) {
        console.error("Failed to do post request", result.status);
        return await result.json();
    }
    const resultJson = await result.json();
    console.log("Successful post request", resultJson);
    return resultJson;
}

function centsToDollars(val) {
    if (!val) return '$0.00';
    return '$' + (val / 100).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

async function apiGet(cmd) {
    const result = await fetch(URL + cmd);
    if(!result.ok) {
        console.error("Failed to get data via api", result.status);
        return await result.json();
    }
    const resultJson = await result.json();
    console.log("Successfull get result", resultJson);
    return resultJson;
}

async function fetchAndRenderDashboard() {
    const data = await apiGet('getDashboard');
    const el = document.getElementById('dashboard');

    const deptRows = data.spendingByDepartment.map(r => `<tr>
        <td>${r.department}</td><td>${r.expenseCount}</td>
        <td>${centsToDollars(r.totalCents)}</td><td>${centsToDollars(r.avgCents)}</td>
    </tr>`).join('');

    const statusRows = data.statusBreakdown.map(r => `<tr>
        <td>${r.status}</td><td>${r.count}</td><td>${centsToDollars(r.totalCents)}</td>
    </tr>`).join('');

    const merchantRows = data.topMerchants.map(r => `<tr>
        <td>${r.merchant}</td><td>${r.visitCount}</td><td>${centsToDollars(r.totalCents)}</td>
    </tr>`).join('');

    const overBudgetRows = data.overBudgetEmployees.length > 0
        ? data.overBudgetEmployees.map(r => `<tr>
            <td>${r.name}</td><td>${r.department}</td>
            <td>${centsToDollars(r.monthly_budget_cents)}</td>
            <td>${centsToDollars(r.spentCents)}</td>
            <td class="over-budget">${centsToDollars(r.overByCents)}</td>
        </tr>`).join('')
        : '<tr><td colspan="5">All employees within budget</td></tr>';

    el.innerHTML = `
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h3>Spending by Department</h3>
                <table class="table"><thead><tr>
                    <th>Department</th><th>Count</th><th>Total</th><th>Avg</th>
                </tr></thead><tbody>${deptRows}</tbody></table>
            </div>
            <div class="dashboard-card">
                <h3>Status Breakdown</h3>
                <table class="table"><thead><tr>
                    <th>Status</th><th>Count</th><th>Total</th>
                </tr></thead><tbody>${statusRows}</tbody></table>
            </div>
            <div class="dashboard-card">
                <h3>Top 5 Merchants</h3>
                <table class="table"><thead><tr>
                    <th>Merchant</th><th>Visits</th><th>Total</th>
                </tr></thead><tbody>${merchantRows}</tbody></table>
            </div>
            <div class="dashboard-card">
                <h3>Over Budget This Month</h3>
                <table class="table"><thead><tr>
                    <th>Employee</th><th>Dept</th><th>Budget</th><th>Spent</th><th>Over by</th>
                </tr></thead><tbody>${overBudgetRows}</tbody></table>
            </div>
        </div>
    `;
}

async function setTabActive(event) {
    const tab = event.currentTarget;
    const tabId = tab.dataset.tab;
    const tabBody = document.querySelector("#" + tabId);

    document.querySelectorAll(".header-tab").forEach(tab => {
        tab.classList.remove("active");
    })

    tab.classList.add("active");

    // Content
    document.querySelectorAll(".header-content").forEach(tab => {
        tab.classList.remove("active");
    })

    tabBody.classList.add("active");

    if (tabId === 'tab4') {
        await fetchAndRenderDashboard();
    } else {
        await fetchAndRenderData(tabId);
    }
}

async function fetchAndRenderData(tabId) {
    const data = await fetchData(tabId);
    console.log("Got data", data);
    if(tabId === "tab2") {
        expenses = data;
    }
    const tabTableBody = document.querySelector("#" + tabId + " > .header-table-body");

    if(!data || data.length === 0) {
        tabTableBody.innerHTML = "<p>No data to show</p>";
    }

    const apiConfig = TABS[tabId];
    const tableHeaders = apiConfig.tableHeaders.map(h => `<th>${h}</th>`).join("");
    const tableRows = data.map(crt => `<tr>${apiConfig.tableRows(crt)}</tr>`).join("");
    tabTableBody.innerHTML = `<table class="table">
        <thead><tr>${tableHeaders}</tr></thead>
        <tbody>${tableRows}</tbody>
        </table>    
    `;
    afterRender(tabId);
}

async function fetchData(tabId) {
    const data = await fetch(URL + TABS[tabId].apiCmd);
    if(!data.ok) {
        console.error("Failed to fetch data");
        return null;
    }
    return data.json();
}