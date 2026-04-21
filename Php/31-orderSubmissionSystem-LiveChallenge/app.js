
const URL = "http://localhost:8000/backend"

const TABS = {
    "tab1": {
        id: "tab1",
        apiCmd: 'getProducts',
        title: 'Products',
        headers: ['Id', 'Name', 'Description', 'Category', 'Stock', 'Price', 'Created at', 'Actions'],
        columns: row => `
            <td>${row.id}</td>
            <td>${row.name}</td>
            <td>${row.description}</td>
            <td>${row.category}</td>
            <td>${row.stock}</td>
            <td>${centsToDollars(row.price_cents)} ${row.currency}</td>
            <td>${formatDate(row.created_at)}</td>
            <td><button class="button-small buyBtn" data-product-id="${row.id}">Buy</button></td>
        `,
        afterRender: setupBuyButtons,
    },
    "tab2": {
        id: "tab2",
        apiCmd: 'getOrders',
        title: 'Orders',
        headers: ['Id', 'Person', 'Status', 'Product', 'Total Price', 'Created at'],
        columns: row => `
            <td>${row.id}</td>
            <td>${row.name}</td>
            <td>${row.status}</td>
            <td>${row.productName}</td>
            <td>${centsToDollars(row.total_price_cents)} ${row.currency}</td>
            <td>${formatDate(row.created_at)}</td>
        `,
    },
    "tab3": {
        id: "tab3",
        apiCmd: 'getStats',
        title: 'Stats',
        headers: ['Order count', 'Avg order value', 'Total revenue'],
        columns: row => `
            <td>${row.orderCount}</td>
            <td>${centsToDollars(row.avgOrderValue)} ${row.currency}</td>
            <td>${centsToDollars(row.totalRevenue)} ${row.currency}</td>
        `,
    },
    "tab4": {
        id: "tab4",
        apiCmd: 'getTopProducts',
        title: 'Top Products',
        headers: ['Product name', 'Total sold', 'Total revenue'],
        columns: row => `
            <td>${row.productName}</td>
            <td>${row.totalSold}</td>
            <td>${centsToDollars(row.revenue)} ${row.currency}</td>
        `,
    },
    "tab5": {
        id: "tab5",
        apiCmd: 'getCategoryRevenue',
        title: 'Category revenue',
        headers: ['Category', 'Total sold', 'Total revenue'],
        columns: row => `
            <td>${row.categoryName}</td>
            <td>${row.totalSold}</td>
            <td>${centsToDollars(row.revenue)} ${row.currency}</td>
        `,
},
};

// --- TABS ---

prepareTabs();
fetchAndRenderTab(TABS['tab1']);

function prepareTabs() {
    document.querySelectorAll('.tab-header').forEach(tab => {
        tab.addEventListener('click', setCurrentTab);
    });
}

function setCurrentTab(event) {
    const crtTab = event.currentTarget;
    const targetID = crtTab.dataset.tab;

    // Toggle tab headers
    document.querySelectorAll('.tab-header').forEach(tab => {
        tab.classList.remove('active');
    });
    crtTab.classList.add('active');

    // Toggle tab bodies
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    document.getElementById(targetID).classList.add('active');

    // Fetch data for the tab
    if (TABS[targetID]) {
        fetchAndRenderTab(TABS[targetID]);
    }
}

async function fetchAndRenderTab(tabConfig) {
    const data = await apiGet(tabConfig.apiCmd);
    renderTabTable(data, tabConfig);
}

function renderTabTable(data, tabConfig) {
    const container = document.getElementById(tabConfig.id);
    const tableContainer = container.querySelector('.tab-table');
    if (!tableContainer) return;

    if (!data || data.length === 0) {
        tableContainer.innerHTML = '<p>No data found.</p>';
        return;
    }

    const headerRow = tabConfig.headers.map(h => `<th>${h}</th>`).join('');
    const bodyRows = data.map(row => `<tr>${tabConfig.columns(row)}</tr>`).join('');

    tableContainer.innerHTML = `
        <table class="table">
            <thead><tr>${headerRow}</tr></thead>
            <tbody>${bodyRows}</tbody>
        </table>
    `;

    if (tabConfig.afterRender) {
        tabConfig.afterRender();
    }
}

// --- PRODUCTS ---

const addProductForm = document.querySelector('#addProductForm');
const createProductBtn = document.querySelector('#createProductBtn');

createProductBtn.disabled = true;

addProductForm.addEventListener('input', () => {
    createProductBtn.disabled = !addProductForm.checkValidity();
});

addProductForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const formData = new FormData(addProductForm);
    const body = Object.fromEntries(formData);
    await apiPost('createProduct', body);
    addProductForm.reset();
    createProductBtn.disabled = true;
    fetchAndRenderTab(TABS['tab1']);
});

function setupBuyButtons() {
    document.querySelectorAll('.buyBtn').forEach(btn => {
        btn.addEventListener('click', buyProduct);
    });
}

async function buyProduct(event) {
    event.preventDefault();
    const productID = event.currentTarget.dataset.productId;
    await apiPost('createOrder', {
        productId: productID,
        personId: 1,
        quantity: 1,
    });
    fetchAndRenderTab(TABS['tab1']);
}

// --- API ---

async function apiGet(cmd) {
    const response = await fetch(`${URL}/api.php?cmd=${cmd}`);
    return await response.json();
}

async function apiPost(cmd, data) {
    const response = await fetch(`${URL}/api.php?cmd=${cmd}`, {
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

function centsToDollars(value) {
    if (value) {
        return '$' + (value / 100).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }
    return '$0.00';
}

function formatDate(date) {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric', month: 'short', day: 'numeric',
        hour: 'numeric', minute: 'numeric',
    });
}
