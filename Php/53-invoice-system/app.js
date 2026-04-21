
const URL = "http://localhost:8000/backend/api.php?cmd="

const TABS = {
    "tab1": {
        id: "tab1",
        apiCmd: "getClients",
        title: "Clients",
        tableHeaders: ["Name", "Email", "Company", "Category"],
        tableRow: (row) => `
                <td>${row?.name}</td>
                <td>${row?.email}</td>
                <td>${row?.company ?? ''}</td>
                <td>${row?.category}</td>
        `
    },
    "tab2": {
        id: "tab2",
        apiCmd: "getInvoices",
        title: "Invoices",
        tableHeaders: ["Invoice #", "Client", "Status", "Subtotal", "Tax", "Total", "Due date"],
        tableRow: (row) => `
                <td>${row?.number}</td>
                <td>${row?.clientName}</td>
                <td><span class="badge badge-${statusColor(row?.status)}">${row?.status}</span></td>
                <td>${centsToDollars(row?.total_wo_tax_cents)}</td>
                <td>${centsToDollars(row?.tax_amount_cents)}</td>
                <td>${centsToDollars(row?.total_cents)}</td>
                <td>${row?.due_date}</td>
        `
    },
    "tab3": {
        id: "tab3",
        apiCmd: "getPayments",
        title: "Payments",
        tableHeaders: ["Invoice #", "Amount", "Method", "Reference", "Paid at"],
        tableRow: (row) => `
                <td>${row?.invoiceNumber}</td>
                <td>${centsToDollars(row?.totalCents)}</td>
                <td>${row?.payment_method}</td>
                <td>${row?.reference ?? ''}</td>
                <td>${row?.paid_at}</td>
        `
    }
};

// --- TABS ---

prepareTabs();
getAndDisplayTab("tab1");

function prepareTabs() {
    document.querySelectorAll(".header-tab").forEach(tab => {
        tab.addEventListener("click", setTabActive);
    });
}

async function setTabActive(event) {
    const htmlTab = event.currentTarget;
    const tabId = htmlTab.dataset.tab;

    document.querySelectorAll(".header-tab").forEach(tab => {
        tab.classList.remove("active");
    });
    htmlTab.classList.add("active");

    document.querySelectorAll(".header-content").forEach(tab => {
        tab.classList.remove("active");
    });
    document.getElementById(tabId).classList.add("active");

    await getAndDisplayTab(tabId);
}

async function getAndDisplayTab(tabId) {
    const tabConfig = TABS[tabId];
    const data = await fetchData(tabConfig.apiCmd);
    renderTabData(data, tabId, tabConfig);

    // Populate dropdowns when switching tabs
    if (tabId === 'tab2') {
        await populateClientDropdown();
    } else if (tabId === 'tab3') {
        await populateInvoiceDropdown();
    }
}

function renderTabData(data, tabId, tabConfig) {
    const tabHtml = document.querySelector("#" + tabId + " > .header-table-body");

    if (!data || data.length === 0) {
        tabHtml.innerHTML = '<p>No data found.</p>';
        return;
    }

    const headerTabs = tabConfig.tableHeaders.map(crt => `<th>${crt}</th>`).join("");
    const tableRows = data.map(crt => `<tr>${tabConfig.tableRow(crt)}</tr>`).join("");
    tabHtml.innerHTML = `<table class="table">
            <thead><tr>${headerTabs}</tr></thead>
            <tbody>${tableRows}</tbody>
    </table>`;
}

// --- FORMS ---

// Create Client
document.getElementById('addClientForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.target;
    const body = Object.fromEntries(new FormData(form));
    await apiPost('createClient', body);
    form.reset();
    getAndDisplayTab('tab1');
});

// Create Invoice
document.getElementById('addInvoiceForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.target;
    const body = Object.fromEntries(new FormData(form));
    await apiPost('createInvoice', body);
    form.reset();
    getAndDisplayTab('tab2');
});

// Record Payment
document.getElementById('addPaymentForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.target;
    const body = Object.fromEntries(new FormData(form));
    await apiPost('createPayment', body);
    form.reset();
    getAndDisplayTab('tab3');
});

// --- DROPDOWNS ---

async function populateClientDropdown() {
    const clients = await fetchData('getClients');
    const select = document.getElementById('clientSelect');
    select.innerHTML = '<option value="">Select client...</option>';
    clients.forEach(c => {
        select.innerHTML += `<option value="${c.id}">${c.name} (${c.company ?? ''})</option>`;
    });
}

async function populateInvoiceDropdown() {
    const invoices = await fetchData('getInvoices');
    const select = document.getElementById('invoiceSelect');
    select.innerHTML = '<option value="">Select invoice...</option>';
    invoices.forEach(inv => {
        select.innerHTML += `<option value="${inv.id}">${inv.number} - ${inv.clientName} (${centsToDollars(inv.total_cents)})</option>`;
    });
}

// --- API ---

async function fetchData(apiCmd) {
    const response = await fetch(URL + apiCmd);
    if (!response.ok) {
        console.error("Failed to make api call", response.status);
        return [];
    }
    return await response.json();
}

async function apiPost(cmd, data) {
    const response = await fetch(URL + cmd, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
    });
    if (!response.ok) {
        console.error('API error:', response.status);
        return null;
    }
    return await response.json();
}

// --- UTILS ---

function centsToDollars(val) {
    if (!val) return '$0.00';
    return '$' + (val / 100).toLocaleString("en-US", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function statusColor(status) {
    switch (status) {
        case 'PAID': return 'success';
        case 'SENT': return 'warning';
        case 'OVERDUE': return 'error';
        default: return 'default';
    }
}
