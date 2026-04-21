
const PARAGRAPH_LENGTH = 50
const words = "Lorem Ipsum is simply dummy text of the printing and typesetting industry. Lorem Ipsum has been the industry's standard dummy text ever since the 1500s, when an unknown printer took a galley of type and scrambled it to make a type specimen book. It has survived not only five centuries, but also the leap into electronic typesetting, remaining essentially unchanged. It was popularised in the 1960s with the release of Letraset sheets containing Lorem Ipsum passages, and more recently with desktop publishing software like Aldus PageMaker including versions of Lorem Ipsum";

const game = document.querySelector("#game");
const timerElement = document.querySelector("#timer");
const wpmElement = document.querySelector("#wpm");
const accuracyElement = document.querySelector("#accuracy");

let sequence = "";
let crtIndex = 0;
let crtSeconds = 0;
let crtWpm = 0;
let crtMatches = 0;
let crtMisses = 0;
let timerInterval = null;

prepareGame();

function prepareGame() {
    // Prepare a random sequence
    const wordsArray = words.split(" ");
    const start = getRandomInt(0, wordsArray.length - PARAGRAPH_LENGTH);
    const newSequence = wordsArray.slice(start, start + PARAGRAPH_LENGTH);
    sequence = newSequence.join(" "); // join them again with space.

    displaySequence();
    crtIndex = 0;

    // Attach keyboard listeners
    document.addEventListener("keyup", handleTyping);
    highlightCell(crtIndex, "active");
}

function handleTyping(event) {
    const crtKey = event.key;
    console.log("crtKey", crtKey);
    console.log(String.fromCharCode(crtKey));
    if(crtIndex === 0) {
        // Start timer
        timerInterval = setInterval(() => {
            if(crtSeconds >= 60) {
                crtWpm = crtMatches + crtMisses;
                // do an average ??
                crtSeconds = 0;
            }
            crtWpm = Math.floor(crtMatches / 5 / (crtSeconds / 60))
            timerElement.textContent = (crtSeconds++) + " sec";
            wpmElement.textContent = crtWpm;
            accuracyElement.textContent = crtMatches + " matches / " + crtMisses + " misses";
            },
            1000)
    }
    highlightCell(crtIndex, "active");
    const crtWord = sequence[crtIndex];
    if(crtWord.toLowerCase() === crtKey.toLowerCase()) {
        crtMatches++;
        highlightCell(crtIndex, "match");
    } else {
        crtMisses++;
        highlightCell(crtIndex, "mismatch");
    }
    crtIndex++;
    highlightCell(crtIndex, "active");
}



function highlightCell(index, className) {
    const cell = document.querySelectorAll(".game-cell")[index];
    cell.classList.remove("active", "match", "mismatch");
    cell.classList.add(className);
}

function displaySequence() {
    let gameHtml = '';
    for(let i = 0; i < sequence.length; i++) {
        gameHtml += `<span class="game-cell" data-i="${i}">${sequence[i]}</span>`;
    }
    game.innerHTML = gameHtml;
}

function getRandomInt(min, max) {
    return Math.floor(Math.random() * (max - min + 1)) + min;
}