import Product from "./Product.js";

const LOGIN_COOKIE = "auth";
const DB_USER_KEY = "user";

const API_BASE = "https://dummyjson.com/";

const loading = document.querySelector("#loading");

// Auth
const loginPage = document.querySelector("#loginPage");
const loginForm = document.querySelector("#loginForm");
const loginSubmitBtn = document.querySelector("#loginSubmitBtn");

// Header
const logoutBtn = document.querySelector("#logoutBtn");
const loggedInUser = document.querySelector("#loggedInUser");

// Products page
const productsPage = document.querySelector("#productsPage");
const addNewProductBtn = document.querySelector("#addNewBtn");
const addProductModalOverlay = document.querySelector("#addProductModalOverlay");
const addProductModal = document.querySelector("#addProductModal");


preparePage();

async function preparePage() {
    // Listeners
    logoutBtn.addEventListener('click', logout);
    loginForm.addEventListener("input", toggleLoginBtn);
    loginSubmitBtn.addEventListener("click", loginUser);
    addNewProductBtn.addEventListener('click', openProductCreateModal);

    await checkIfWeAreLoggedIn();
}


// Display utils

function toggleLoginBtn(event) {
    const formData = Object.fromEntries(new FormData(loginForm));
    loginSubmitBtn.disabled = !(!!formData.username && !!formData.password);
}

function showLoading() {
    show(loading)
}

function hideLoading() {
    hide(loading)
}

function goToLoginPage() {
    show(loginPage)
    hide(productsPage)
}

function goToProductsPage() {
    show(productsPage)
    hide(loginPage)
}

function hide(element) {
    element.classList.add("hidden");
}

function show(element) {
    element.classList.remove("hidden");
}

function displayCrtLoggedInUser(user) {
    loggedInUser.textContent = user?.name;
    show(logoutBtn);
}

// Auth

async function loginUser(event) {
    event.preventDefault();
    const formData = Object.fromEntries(new FormData(loginForm));
    const user = await httpLoginUser(formData.username, formData.password);
    if(user) {
        setToken(LOGIN_COOKIE, user.accessToken);
        displayCrtLoggedInUser(user);
        goToProductsPage();
    }
}

async function checkIfWeAreLoggedIn() {
    console.log("checkIfWeAreLoggedIn");
    showLoading();
    // Take the cookie and see if it works
    const token = getToken(LOGIN_COOKIE);
    if(token) {
        // We are validating the token again by making a request with it.
        const user = await httpGetCrtLoggedInUser(token);
        if(user && user.id) {
            goToProductsPage();
            displayCrtLoggedInUser(user);
        } else {
            goToLoginPage();
        }
    } else {
        goToLoginPage();
    }
    hideLoading();
}

function getToken(name) {
    // Try cookie first, fall back to localStorage (file:// doesn't support cookies)
    const match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
    return match ? match[2] : localStorage.getItem(name);
}

function setToken(name, value, expireInDays = 1) {
    // Store in both cookie and localStorage
    const date = new Date();
    date.setTime(date.getTime() + expireInDays * 24 * 60 * 60 * 1000);
    document.cookie = `${name}=${value}; expires=${date.toUTCString()}; path=/`;
    localStorage.setItem(name, value);
}

function removeToken(name) {
    document.cookie = `${name}=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/`;
    localStorage.removeItem(name);
}

function logout(){
    removeToken(LOGIN_COOKIE);
    localStorage.removeItem(DB_USER_KEY);
    goToLoginPage();
}

// Http

async function httpGetCrtLoggedInUser(token) {
    const res = await fetch(API_BASE + "user/me", {
        method: "GET",
        headers: {
            'Authorization': `Bearer ${token}`
        }
    });
    if(!res.ok) {
        if(res.status === 401) {
            logout();
        }
        console.error("Http failed", res.status);
        return null;
    }
    const user = await res.json();
    if(user && user.id) {
        saveCrtUserInStorage(user);
    }
    return user;
}

async function httpLoginUser(username, password) {
    const res = await fetch(API_BASE + "auth/login", {
        method: 'POST',
        headers: {
            "Content-type": "application/json"
        },
        body: JSON.stringify({
            username: username,
            password: password,
            expiresInMins: 60, // optional, defaults to 60
        })
        });
    if(!res.ok) {
        if(res.status === 401) {
            logout();
        }
        console.error("Error fetching", res.status);
        // todo show error here at login
        return null;
    }
    const data = await res.json();
    if(data && data.accessToken) {
        saveCrtUserInStorage(data);
        return data;
    }
    return null;
}

// Storage

function saveCrtUserInStorage(user) {
    localStorage.setItem(DB_USER_KEY, JSON.stringify(user));
}

function getCrtUserFromStorage() {
    const data = localStorage.getItem(DB_USER_KEY);
    return data ? JSON.parse(data) : null;
}

// Products page

function openProductCreateModal(event) {
    event.preventDefault();


    show(addProductModalOverlay);
}

function closeProductCreateModal() {
    addProductModalOverlay.classList.remove("visible");
}