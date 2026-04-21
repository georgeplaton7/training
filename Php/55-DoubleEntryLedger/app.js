const URL = 'http://localhost:8000/backend/api.php';

const form            = document.querySelector('#entryForm');
const linesBody       = document.querySelector('#linesBody');
const addLineBtn      = document.querySelector('#addLineBtn');
const resetBtn        = document.querySelector('#resetBtn');
const postBtn         = document.querySelector('#postBtn');
const totalDebitEl    = document.querySelector('#totalDebit');
const totalCreditEl   = document.querySelector('#totalCredit');
const balanceEl       = document.querySelector('#balanceIndicator');
const resultEl        = document.querySelector('#result');
const dateInput       = form.querySelector('input[name="entry_date"]');
const descInput       = form.querySelector('input[name="description"]');
const accountsTree    = document.querySelector('#accountsTree');
const accountsCount   = document.querySelector('#accountsCount');

let accounts = [];   // loaded once at boot: [{id, code, name, is_leaf}, ...]

init();

async function init() {
    dateInput.value = new Date().toISOString().slice(0, 10);

    accounts = await loadAccounts();
    if (!accounts.length) {
        showResult('error', 'No accounts found. Import accounts.csv first.');
        return;
    }

    renderAccountsTree(accounts);
    addLine();
    addLine();

    form.addEventListener('input', onFormChange);
    form.addEventListener('submit', onSubmit);
    addLineBtn.addEventListener('click', () => { addLine(); recompute(); });
    resetBtn.addEventListener('click', onReset);

    recompute();
}

// ─── Lines rendering ────────────────────────────────────────────

function addLine() {
    const tr = document.createElement('tr');
    tr.className = 'line-row';
    tr.innerHTML = `
        <td class="col-num"></td>
        <td class="col-account">
            <select name="account_id" required>
                <option value="">— Select account —</option>
                ${accounts.map(accountOption).join('')}
            </select>
        </td>
        <td class="col-amount">
            <input type="number" name="debit" min="0" step="0.01" placeholder="0.00">
        </td>
        <td class="col-amount">
            <input type="number" name="credit" min="0" step="0.01" placeholder="0.00">
        </td>
        <td class="col-remove">
            <button type="button" class="remove-btn" title="Remove line">×</button>
        </td>
    `;

    // "one side only" — typing in debit clears credit, and vice versa
    const debitIn  = tr.querySelector('input[name="debit"]');
    const creditIn = tr.querySelector('input[name="credit"]');
    debitIn.addEventListener('input',  () => { if (parseFloat(debitIn.value)  > 0) creditIn.value = ''; });
    creditIn.addEventListener('input', () => { if (parseFloat(creditIn.value) > 0) debitIn.value  = ''; });

    tr.querySelector('.remove-btn').addEventListener('click', () => {
        if (linesBody.children.length <= 2) return;  // keep minimum 2 lines
        tr.remove();
        renumberAndToggleRemove();
        recompute();
    });

    linesBody.appendChild(tr);
    renumberAndToggleRemove();
}

function accountOption(a) {
    const disabled = a.is_leaf ? '' : 'disabled';
    const indent = '&nbsp;&nbsp;'.repeat(a.depth || 0);
    return `<option value="${a.id}" ${disabled}>${indent}${a.code} — ${escapeHtml(a.name)}</option>`;
}

function renumberAndToggleRemove() {
    const rows = [...linesBody.children];
    const canRemove = rows.length > 2;
    rows.forEach((tr, i) => {
        tr.querySelector('.col-num').textContent = i + 1;
        tr.querySelector('.remove-btn').disabled = !canRemove;
    });
}

// ─── Totals + balance indicator ─────────────────────────────────

function onFormChange() { recompute(); }

function recompute() {
    const rows = readRows();
    const totalDebit  = rows.reduce((s, r) => s + r.debitCents,  0);
    const totalCredit = rows.reduce((s, r) => s + r.creditCents, 0);

    totalDebitEl.textContent  = formatDollars(totalDebit);
    totalCreditEl.textContent = formatDollars(totalCredit);

    const diff = totalDebit - totalCredit;
    const hasAmounts = totalDebit > 0 || totalCredit > 0;

    balanceEl.classList.remove('balanced', 'unbalanced');
    if (!hasAmounts) {
        balanceEl.textContent = 'Enter amounts';
    } else if (diff === 0) {
        balanceEl.classList.add('balanced');
        balanceEl.textContent = '✓ Balanced';
    } else {
        balanceEl.classList.add('unbalanced');
        balanceEl.textContent = `Unbalanced by ${formatDollars(Math.abs(diff))} (${diff > 0 ? 'debits exceed credits' : 'credits exceed debits'})`;
    }

    // Post button: valid iff balanced, amounts present, description + date set, every line has an account
    const hasDesc    = descInput.value.trim().length > 0;
    const hasDate    = dateInput.value.length > 0;
    const allAccts   = rows.every(r => r.accountId > 0);
    const oneSideOk  = rows.every(r => (r.debitCents > 0) !== (r.creditCents > 0));
    postBtn.disabled = !(hasAmounts && diff === 0 && hasDesc && hasDate && allAccts && oneSideOk);
}

function readRows() {
    return [...linesBody.children].map(tr => {
        const accountId  = parseInt(tr.querySelector('select[name="account_id"]').value, 10) || 0;
        const debitDec   = parseFloat(tr.querySelector('input[name="debit"]').value)  || 0;
        const creditDec  = parseFloat(tr.querySelector('input[name="credit"]').value) || 0;
        return {
            accountId,
            debitCents:  Math.round(debitDec  * 100),
            creditCents: Math.round(creditDec * 100),
        };
    });
}

// ─── Submit ─────────────────────────────────────────────────────

async function onSubmit(e) {
    e.preventDefault();
    postBtn.disabled = true;

    const payload = {
        description: descInput.value.trim(),
        reference:   form.querySelector('input[name="reference"]').value.trim() || null,
        entry_date:  dateInput.value,
        lines: readRows().map(r => ({
            account_id: r.accountId,
            debit:      r.debitCents,
            credit:     r.creditCents,
        })),
    };

    try {
        const res = await fetch(URL + '/api/ledger-entries', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (data.error) {
            showResult('error', data.error);
            recompute();  // re-enable button
            return;
        }
        showResult('success', `Entry #${data.id} posted — ${payload.lines.length} lines, ${formatDollars(payload.lines.reduce((s, l) => s + l.debit, 0))} each side.`);
        resetForm();
        // Re-fetch balances so the sidebar reflects this entry's impact.
        accounts = await loadAccounts();
        renderAccountsTree(accounts);
    } catch (err) {
        showResult('error', 'Network error: ' + err.message);
        recompute();
    }
}

function onReset() {
    if (!confirm('Discard this entry?')) return;
    resetForm();
}

function resetForm() {
    form.reset();
    linesBody.innerHTML = '';
    dateInput.value = new Date().toISOString().slice(0, 10);
    addLine();
    addLine();
    recompute();
}

// ─── Chart of Accounts sidebar ──────────────────────────────────

function renderAccountsTree(accounts) {
    const leafCount = accounts.filter(a => a.is_leaf).length;
    accountsCount.textContent = leafCount;

    accountsTree.innerHTML = accounts.map(a => {
        const kind = a.is_leaf ? 'leaf' : 'category';
        const indent = a.depth * 12;                    // px per depth level
        const cents = a.balance_cents || 0;
        const balanceClass = cents === 0 ? 'zero' : (cents < 0 ? 'negative' : 'positive');
        const balanceText = cents === 0 ? '—' : formatDollars(Math.abs(cents));
        const signPrefix = cents < 0 ? '-' : '';
        return `
            <li class="${kind} type-${a.account_type}" style="padding-left:${indent + 6}px">
                <span class="account-type-marker"></span>
                <span class="account-code">${a.code}</span>
                <span class="account-name">${escapeHtml(a.name)}</span>
                <span class="account-balance ${balanceClass}">${signPrefix}${balanceText}</span>
            </li>
        `;
    }).join('');
}

// ─── Helpers ────────────────────────────────────────────────────

async function loadAccounts() {
    try {
        const res = await fetch(URL + '/api/accounts');
        const data = await res.json();
        if (data.error) { showResult('error', data.error); return []; }
        return data;
    } catch (err) {
        showResult('error', 'Failed to load accounts: ' + err.message);
        return [];
    }
}

function formatDollars(cents) {
    const dollars = cents / 100;
    return dollars.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function showResult(kind, message) {
    resultEl.hidden = false;
    resultEl.className = 'result ' + kind;
    resultEl.textContent = message;
}

function escapeHtml(s) {
    return String(s)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
