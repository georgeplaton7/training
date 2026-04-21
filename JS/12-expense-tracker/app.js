
const EXPENSE_STORAGE_KEY = 'expense-items';
const EXPENSIFY_URL = 'http://localhost:3001';

const showTxModalBtn = document.querySelector("#show-tx-modal-btn");
const modalOverlay = document.querySelector(".modal-overlay");
const addTxForm = document.querySelector("#add-tx-form");
const addTxFormBtn = document.querySelector("#add-tx-form-btn");
const cancelTxFormBtn = document.querySelector("#cancel-tx-form-btn");
const table = document.querySelector("#tx-table-body");
const tableBody = document.querySelector("#tx-table-body");
const stats = document.querySelector("#stats");

let expenseItems = [];
let draggedId = null;

preparePage();

function preparePage() {
    // Listeners
    showTxModalBtn.addEventListener('click', showTxModal);
    document.addEventListener('keyup', (event) => {
        if (event.key === 'Escape') {
            hideTxModal();
        }
    });
    cancelTxFormBtn.addEventListener('click', hideTxModal);
    addTxFormBtn.addEventListener('click', saveTxForm);
    addTxForm.addEventListener('input', () => {
        const data = Object.fromEntries(new FormData(addTxForm));
        addTxFormBtn.disabled = !data.name || !data.amount || !data.description;
    })

    renderTable();
    enabledDraggingRows();
}

function enabledDraggingRows() {
    document.querySelectorAll(".tx-row").forEach(row => {
        row.draggable = true;
        row.addEventListener("dragstart", (event) => {
            draggedId = row.dataset.id;
            console.log("dragstart", draggedId);
        })
        row.addEventListener("dragover", (event) => {
            event.preventDefault();
            console.log("dragover", draggedId);
        })
        row.addEventListener("drop", (event) => {
            event.preventDefault();
            const fromItem = expenseItems.filter(it => it.id === Number(draggedId))[0];
            const toItemId = event.currentTarget?.dataset?.id;
            const fromItemIndex = expenseItems.indexOf(fromItem);

            const toItem = expenseItems.filter(it => it.id === Number(toItemId))[0];
            const toItemIndex = expenseItems.indexOf(toItem);
            console.log("Drop", event.currentTarget, fromItem, toItem);

            if (!!toItem && !!fromItem) {
                // Swap them
                const temp = {...expenseItems[toItemIndex]};
                expenseItems[toItemIndex] = expenseItems[fromItemIndex];
                expenseItems[fromItemIndex] = temp;
                saveAllTx();
                renderTable();
            }
        })

    })
}

function saveTxForm(event) {
    event.preventDefault();
    const data = Object.fromEntries(new FormData(addTxForm));
    data.amount = Number(data.amount);
    if(!!data.name && data.name.length > 0 && !!data.description && !!data.amount){
        saveTx(data);
        hideTxModal();
        renderTable();
    }
}

function saveTx(data) {
    console.log("Saving tx", data);
    if(data.id) {
        const item = expenseItems.filter(item => Number(item.id) === Number(data.id))[0];
        const oldIndex = expenseItems.indexOf(item);
        expenseItems[oldIndex] = item;
    } else {
        data.id = new Date().getTime();
        expenseItems.push(data);
    }
    saveAllTx();
}

function saveAllTx() {
    localStorage.setItem(EXPENSE_STORAGE_KEY, JSON.stringify(expenseItems));
    // Save all in expensify API
    expenseItems.forEach(item => saveInApi(item));
    document.querySelectorAll("button.delete-tx-btn").forEach(btn => {
        btn.addEventListener('click', deleteTx);
    })
}

function saveInApi(expense) {
    fetch(EXPENSIFY_URL, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify(expense)
    })
    .then(async (data) => {
        console.log("Saved in API", await data.json());
    }).catch(err => {
        console.error("Error saving in API", err);
    })
}

function readTxs() {
    const data = localStorage.getItem(EXPENSE_STORAGE_KEY);
    if(data && Object.keys(data).length > 0) {
        expenseItems = JSON.parse(data);
        console.log("Read txs", expenseItems);
    }
}

function updateStats() {
    const totalValue = expenseItems.reduce((sum, item) => sum + item.amount, 0);
    const totalIncome = expenseItems.filter(item => item.amount > 0).reduce((sum, item) => sum + item.amount, 0);
    const totalOutcome = expenseItems.filter(item => item.amount < 0).reduce((sum, item) => sum + item.amount, 0);
    stats.innerHTML = `Total: <span class="${totalValue > 0 ? 'amount-positive': 'amount-negative'}">${totalValue}</span> | 
    Income: <span class="amount-positive">${totalIncome}</span> | 
    Spend: <span class="amount-negative">${totalOutcome}</span>`;
}

function renderTable() {
    readTxs();
    updateStats();

    let tableHtml = '';
    for (let i = 0; i < expenseItems.length; i++) {
        const item = expenseItems[i];
        tableHtml += `<tr class="tx-row" draggable="true" data-id="${item.id}">
            <td>${item.name}</td>
            <td>${item.description}</td>
            <td class="${item.amount > 0 ? 'amount-positive': 'amount-negative'}">${item.amount}</td>
            <td>${item.type}</td>
            ${getActionsRow(item)}
        </tr>`
    }
    tableBody.innerHTML = tableHtml;

    document.querySelectorAll("button.delete-tx-btn").forEach(btn => {
        btn.addEventListener('click', deleteTx);
    })
    document.querySelectorAll("button.edit-tx-btn").forEach(btn => {
        btn.addEventListener('click', editTx);
    })
    enabledDraggingRows();
}

function deleteTx(event) {
    const id = event.currentTarget?.dataset.id;
    const item = expenseItems.filter(item => Number(item.id) === Number(id))[0];
    const index = expenseItems.indexOf(item);
    expenseItems.splice(index, 1);
    saveAllTx();
    // show a toast?
    renderTable();
    alert("Deleted successfully.");
}

function editTx(event) {
    const id = event.currentTarget?.dataset.id;
    const item = expenseItems.filter(item => Number(item.id) === Number(id))[0];

    console.log("Item to edit", item);

    showTxModal();
    document.querySelector("#name").value = item.name;
    document.querySelector("#description").value = item.description;
    document.querySelector("#amount").value = item.amount;
    document.querySelector("#type").value = item.type;
}

function getActionsRow(item) {
    return `
        <td>
            <div>
                <button class="edit-tx-btn btn" data-id="${item?.id}" class="btn">Edit</button>
                <button class="delete-tx-btn btn" data-id="${item?.id}" class="btn">Delete</button>
            </div>
        </td>
    `
}

function showTxModal(event = null) {
    if(event) {
        event.preventDefault();
    }
    modalOverlay.classList.remove("hidden");
    modalOverlay.addEventListener('click', hideTxModal);

    // Clear the fields
    document.querySelector("#name").value = "";
    document.querySelector("#description").value = "";
    document.querySelector("#amount").value = 0;
    document.querySelector("#type").value = 'cash';
}

function hideTxModal(e) {
    if(!e || e.target === modalOverlay || e.target === cancelTxFormBtn) {
        modalOverlay.classList.add("hidden");
    }
}