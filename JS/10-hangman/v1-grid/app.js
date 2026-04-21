
const GUESS_LENGTH = 6;
const MAX_ERRORS = 6;
const GRID_ROWS = 12;
const GRID_COLS = 10;

const hangmanGrid = document.querySelector("#hangman-grid");
const keyboard = document.querySelector(".keyboard");
const letters = document.querySelector(".letters");

const words = "Lorem Ipsum is simply dummy text of the printing and typesetting industry Lorem Ipsum has been the industrys standard dummy text ever since the 1500s when an unknown printer took a galley of type and scrambled it to make a type specimen book It has survived not only five centuries but also the leap into electronic typesetting remaining essentially unchanged It was popularised in the 1960s with the release of Letraset sheets containing Lorem Ipsum passages and more recently with desktop publishing software like Aldus PageMaker including versions of Lorem Ipsum";
const alphabet = "abcdefghijklmnopqrstuvwxyz".split("");
let wordToGuess = "";
let remainingToGuess = [];
let letterPatterns = [];
let errors = 0;

const gridData = [];

prepareGame();

function prepareGame() {
    const options = words.split(" ").filter(word => word.length >= GUESS_LENGTH);
    wordToGuess = (options[getRandomInt(0, options.length - 1)]).toLowerCase().split("");
    remainingToGuess = [...wordToGuess];

    buildHangmanGrid();
    drawGallows();
    displayLettersPattern();
    displayKeyboard();
}

// --- Hangman Grid ---

function buildHangmanGrid() {
    let html = '';
    for (let i = 0; i < GRID_ROWS; i++) {
        gridData[i] = [];
        for (let j = 0; j < GRID_COLS; j++) {
            html += `<div class="hg-cell" data-i="${i}" data-j="${j}"></div>`;
        }
    }
    hangmanGrid.innerHTML = html;

    document.querySelectorAll('.hg-cell').forEach(cell => {
        gridData[cell.dataset.i][cell.dataset.j] = cell;
    });
}

function markCells(coords, className) {
    coords.forEach(([i, j]) => {
        gridData[i][j].classList.add(className);
    });
}

function drawGallows() {
    // base: bottom row
    markCells([[11,0],[11,1],[11,2],[11,3],[11,4],[11,5]], 'gallows');
    // pole: left column going up
    markCells([[1,2],[2,2],[3,2],[4,2],[5,2],[6,2],[7,2],[8,2],[9,2],[10,2]], 'gallows');
    // beam: top row going right
    markCells([[1,2],[1,3],[1,4],[1,5],[1,6]], 'gallows');
    // rope: hanging down
    markCells([[2,6],[3,6]], 'gallows');
}

// Body parts revealed on each wrong guess
const stages = [
    () => markCells([[4,5],[4,6],[4,7]], 'body-part'),                     // head top
    () => markCells([[5,5],[5,7]], 'body-part'),                           // head sides
    () => markCells([[6,6],[7,6],[8,6]], 'body-part'),                     // body
    () => markCells([[7,4],[7,5]], 'body-part'),                           // left arm
    () => markCells([[7,7],[7,8]], 'body-part'),                           // right arm
    () => markCells([[9,5],[10,4],[9,7],[10,8]], 'body-part'),             // legs
];

// --- Keyboard & Letters ---

function displayKeyboard() {
    let html = "";
    for (let i = 0; i < alphabet.length; i++) {
        html += `<div class="letter" data-letter="${alphabet[i]}">${alphabet[i]}</div>`;
    }
    keyboard.innerHTML = html;

    document.querySelectorAll(".letter").forEach(letter => {
        letter.addEventListener("click", handleLetterClick);
    });
}

function handleLetterClick(event) {
    const obj = event.currentTarget;
    obj.classList.add("visited");
    const letter = obj.dataset.letter.toLowerCase();
    let found = false;
    for (let i = remainingToGuess.length - 1; i >= 0; i--) {
        if (remainingToGuess[i] === letter) {
            letterPatterns[i].textContent = remainingToGuess[i];
            remainingToGuess.splice(i, 1);
            letterPatterns.splice(i, 1);
            found = true;
        }
    }
    if (found) {
        if (remainingToGuess.length === 0) {
            alert("Congratulations, you won!");
        }
    } else {
        stages[errors]();
        errors++;
        if (errors >= MAX_ERRORS) {
            alert("Game over! The word was: " + wordToGuess.join(""));
        }
    }
}

function displayLettersPattern() {
    let html = "";
    for (let i = 0; i < wordToGuess.length; i++) {
        html += `<span class="letter-pattern" data-i="${i}">_</span>`;
    }
    letters.innerHTML = html;

    document.querySelectorAll(".letter-pattern").forEach(letter => {
        letterPatterns.push(letter);
    });
}

function getRandomInt(min, max) {
    return Math.floor(Math.random() * (max - min + 1)) + min;
}
