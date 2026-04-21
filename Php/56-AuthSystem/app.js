
const URL = "http://localhost:8000/backend/api.php"

const loginForm = document.querySelector("#loginForm");
const loginFormBtn = document.querySelector("#loginFormBtn");
const currentUserHtml = document.querySelector("#currentUser");
const authenticatedContainer = document.querySelector("#authenticatedContainer");

let csrfToken = localStorage.getItem('csrfToken');
let crtUser = null;

preparePage();

function preparePage() {
    loginForm.addEventListener("input", () => {
        loginFormBtn.disabled = !loginForm.checkValidity();
    });
    loginForm.addEventListener("submit", loginUser);

    // Check if already logged in (page refresh)
    if (csrfToken) {
        loadCurrentUser();
    }
}

async function loginUser(event) {
    event.preventDefault();
    const loginData = Object.fromEntries(new FormData(loginForm));
    const result = await apiPost("/api/login", loginData);

    console.log("Login data", loginData);
    if (result?.error) {
        alert(result.error);
        return;
    }

    crtUser = result.user;
    console.log("Logged in as:", crtUser);
    showCurrentUser();
}

async function loadCurrentUser() {
    const result = await apiGet("/api/getCrtUser");
    if (result?.error) {
        // Session expired — clear token, show login
        csrfToken = null;
        localStorage.removeItem('csrfToken');
        return;
    }
    crtUser = result;
    console.log("Restored session:", crtUser);
    showCurrentUser();
}

function showCurrentUser() {
    loginForm.style.display = "none";
    authenticatedContainer.style.display = "block";
    currentUserHtml.innerHTML = `<strong>${crtUser.name}</strong> (${crtUser.email}) — Role: ${crtUser.role}`;
    document.querySelector("#logoutBtn").addEventListener("click", doLogout);

    // Admin panel — show if admin
    if (crtUser.role === 'ADMIN') {
        document.getElementById('adminPanel').style.display = 'block';
        loadAdminUsers();
        loadAuditLog();
    }
}

async function loadAdminUsers() {
    const data = await apiGet('/api/admin/users');
    if (data?.error) { console.error(data.error); return; }
    const el = document.getElementById('usersTable');
    const rows = data.map(u => `<tr>
        <td>${u.id}</td><td>${u.name}</td><td>${u.email}</td>
        <td>${u.role}</td><td>${u.created_at}</td>
    </tr>`).join('');
    el.innerHTML = `<table class="table">
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th></tr></thead>
        <tbody>${rows}</tbody></table>`;
}

async function loadAuditLog() {
    const data = await apiGet('/api/audit-log');
    if (data?.error) { console.error(data.error); return; }
    const el = document.getElementById('auditTable');
    const rows = data.map(a => `<tr>
        <td>${a.userName ?? 'Unknown'}</td><td>${a.userEmail ?? ''}</td>
        <td><span class="badge badge-${a.action.includes('FAILURE') || a.action.includes('REJECTED') ? 'error' : 'success'}">${a.action}</span></td>
        <td>${a.ip_address}</td><td>${a.created_at}</td>
    </tr>`).join('');
    el.innerHTML = `<table class="table">
        <thead><tr><th>User</th><th>Email</th><th>Action</th><th>IP</th><th>Time</th></tr></thead>
        <tbody>${rows}</tbody></table>`;
}

function showLoginForm() {
    loginForm.style.display = "block";
    authenticatedContainer.style.display = "none"; // todo add active class
    currentUserHtml.textContent = "";
}

async function doLogout(event) {
    event.preventDefault();
    await apiPost("/api/logout");
    showLoginForm();
}

// --- API ---

async function apiPost(path, body) {
    return await apiRequest(path, "POST", body);
}

async function apiGet(path) {
    return await apiRequest(path, "GET", null);
}

async function apiRequest(path, method, body) {
    const headers = { "Content-Type": "application/json" };
    if (csrfToken) {
        headers["X-CSRF-Token"] = csrfToken;
    }

    const options = {
        method,
        credentials: 'include',  // sends SESSION_ID cookie
        headers,
    };
    if (body) {
        options.body = JSON.stringify(body);
    }

    try {
        const res = await fetch(URL + path, options);
        const data = await res.json();

        // Save CSRF token if returned (login response)
        if (data.csrfToken) {
            csrfToken = data.csrfToken;
            localStorage.setItem('csrfToken', csrfToken);
        }

        if (!res.ok) {
            console.error("API error:", data);
            return data;  // { error: "..." } — caller checks result.error
        }

        return data;
    } catch (err) {
        console.error("Network error:", err);
        return { error: "Network error" };
    }
}
