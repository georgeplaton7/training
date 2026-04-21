
const GUESS_LENGTH = 6;
const MAX_ERRORS = 6;

const hangman = document.querySelector("#hangman");
const keyboard = document.querySelector(".keyboard");
const letters = document.querySelector(".letters");
const canvas = document.querySelector("#canvas");

const words = "Lorem Ipsum is simply dummy text of the printing and typesetting industry Lorem Ipsum has been the industrys standard dummy text ever since the 1500s when an unknown printer took a galley of type and scrambled it to make a type specimen book It has survived not only five centuries but also the leap into electronic typesetting remaining essentially unchanged It was popularised in the 1960s with the release of Letraset sheets containing Lorem Ipsum passages and more recently with desktop publishing software like Aldus PageMaker including versions of Lorem Ipsum";
const alphabet = "abcdefghijklmnopqrstuvwxyz".split("");
let wordToGuess = "";
let remainingToGuess = [];
let letterPatterns = [];
let errors = 0;

let canvasCtx = canvas.getContext("2d");

prepareGame();

function prepareGame() {
    // Prepare the word to guess
    const options = words.split(" ").filter(word => {
        return word.length >= GUESS_LENGTH;
    });
    wordToGuess = (options[getRandomInt(0, options.length - 1)]).toLowerCase().split("");
    remainingToGuess = [...wordToGuess];
    console.log("wordToGuess", wordToGuess);
    console.log("remainingToGuess", remainingToGuess);

    displayHangman();
    displayLettersPattern();
    displayKeyboard();
}

function displayKeyboard() {
    let alphabetLettersHtml = "";
    for(let i = 0; i < alphabet.length; i++) {
        const letter = alphabet[i];
        alphabetLettersHtml += `<div class="letter" data-letter="${letter}">${letter}</div>`;
    }
    keyboard.innerHTML = alphabetLettersHtml;

    document.querySelectorAll(".letter").forEach(letter => {
        letter.addEventListener("click", handleLetterClick);
    })
}

function handleLetterClick(event) {
    const obj = event.currentTarget;
    obj.classList.add("visited");
    const letter = obj.dataset.letter.toLowerCase();
    const letterIndex = remainingToGuess.indexOf(letter);
    if(letterIndex !== -1) {
        letterPatterns[letterIndex].textContent = remainingToGuess[letterIndex];
        remainingToGuess.splice(letterIndex, 1);
        letterPatterns.splice(letterIndex, 1);
        if(remainingToGuess.length === 0) {
            alert("Congratulations, you won!")
        }
    } else {
        // one mistake
        stages[errors]();
        errors++;
        if(errors >= MAX_ERRORS) {
            alert("Game over!");
        }
    }
}

function displayLettersPattern() {
    let htmlLetters = "";
    for(let i = 0; i < wordToGuess.length; i++) {
        htmlLetters += `<span class="letter-pattern" data-i="${i}">_</span>`;
    }
    letters.innerHTML = htmlLetters;

    document.querySelectorAll(".letter-pattern").forEach(letter => {
        letterPatterns.push(letter);
    });
    return htmlLetters;
}

function displayHangman() {
    canvasCtx.lineWidth = 3;
    canvasCtx.strokeStyle = '#333';
    drawLine(20, 350, 120, 350);   // base (horizontal, bottom)
    drawLine(50, 350, 50, 30);     // pole (vertical, up)
    drawLine(50, 30, 180, 30);     // beam (horizontal, right)
    drawLine(180, 30, 180, 70);    // rope (vertical, down)
}

function drawLine(x1, y1, x2, y2) {
    canvasCtx.beginPath();
    canvasCtx.moveTo(x1, y1);
    canvasCtx.lineTo(x2, y2);
    canvasCtx.stroke();
}

const stages = [
    () => canvasCtx.fillRect(168, 70, 24, 24),    // head
    () => canvasCtx.fillRect(177, 94, 6, 60),     // body
    () => drawLine(177, 110, 155, 130),            // left arm
    () => drawLine(183, 110, 205, 130),            // right arm
    () => drawLine(177, 154, 160, 200),            // left leg
    () => drawLine(183, 154, 200, 200),            // right leg
];

function getRandomInt(min, max) {
    return Math.floor(Math.random() * (max - min + 1)) + min;
}