
const LOGIN_KEY = "LOGIN_KEY";
const API_BASE = "http://localhost:8000/proxy.php";
const PARTNER_NAME = "applicant";
// Replace with your own partner credentials before running.
const PARTNER_PASSWORD = "REPLACE_WITH_PARTNER_PASSWORD";

const loginElem = document.getElementById("login");
const transactionsPageElem = document.getElementById("transactionsPage");
const loadingElem = document.getElementById("loading");
const loginForm = document.getElementById("loginForm");
const loginUsername = document.getElementById("username");
const loginPassword = document.getElementById("password");
const loginBtn = document.getElementById("loginBtn");

let auth = null;

loginUsername.addEventListener("input", updateLoginBtn);
loginPassword.addEventListener("input", updateLoginBtn);

checkLogin();

/**
 * We will check if we are logged in already (by getting the token from localstorage)
 */
function checkLogin() {
    showLoading();
    hide(loginElem);
    const crtAuth = getAuth();
    if(crtAuth == null) {
        console.log("Not logged in");
        show(loginElem);
        loginForm.addEventListener("submit", (event) => {
            event.preventDefault();
            submitLogin();
        })
    } else {
        console.log("Already logged in")
        hide(loginElem);
        show(transactionsPageElem);
    }
    hideLoading();
}

function submitLogin() {
    const formData = new FormData(loginForm);
    const formDataObj = Object.fromEntries(formData);
    formDataObj["partnerName"] = PARTNER_NAME;
    formDataObj["partnerPassword"] = PARTNER_PASSWORD;
    formDataObj["partnerUserID"] = formDataObj["username"];
    formDataObj["partnerUserSecret"] = formDataObj["password"];

    delete formDataObj["username"];
    delete formDataObj["password"];

    fetch(API_BASE + "?command=Authenticate", {
        method: "POST",
        body: new URLSearchParams(formDataObj),
    }).then((response) => {
        console.log("Response", response);

    }).catch((error) => {
        console.error("Error logging in...");
    })
}

function updateLoginBtn() {
    loginBtn.disabled = !loginUsername.value.trim() || !loginPassword.value.trim();
}

function show(element) {
    element.classList.remove("hidden");
    element.classList.add("visible");
}

function showLoading() {
    show(loadingElem)
}

function hideLoading() {
    hide(loadingElem);
}

function hide(element) {
    element.classList.remove("visible");
    element.classList.add("hidden");
}

function getAuth() {
    const value = localStorage.getItem(LOGIN_KEY);
    if(value) {
        return JSON.parse(value);
    }
    return null;
}

function setAuth(auth) {
    localStorage.setItem(LOGIN_KEY, JSON.stringify(auth));
}