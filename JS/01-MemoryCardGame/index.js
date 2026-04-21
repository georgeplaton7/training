// DOM elements
const rowsInput = document.getElementById("rows");
const columnsInput = document.getElementById("columns");
const timer = document.getElementById("timer");
const startGameBtn = document.getElementById("startGameBtn");
const cardsContainer = document.getElementById("cards");
const statusText = document.getElementById("statusText");
const retriesText = document.getElementById("retriesText");
const viewAllCardsBtn = document.getElementById("viewAllCardsBtn");

// Global variables
let rows = rowsInput.valueAsNumber || 2;
let columns = columnsInput.valueAsNumber || 2;
let timeInSeconds = 60 * 10;
let timerInterval = null;
let started = false;
let retriesCount = 0;
let freezeClicks = false;

let oneClickedValue = null;
let secondClickedValue = null;

let boardGrid = [];

let totalCards = rows * columns;
let totalUniqueCards = totalCards / 2;

// Events
startGameBtn.addEventListener("click", () => {
  started = !started;

  if (started) {
    rows = rowsInput.valueAsNumber || 2;
    columns = columnsInput.valueAsNumber || 2;
    totalCards = rows * columns;
    totalUniqueCards = totalCards / 2;

    if (totalCards % 2 !== 0) {
      statusText.textContent = "Rows × columns must be an even number.";
      started = false;
      return;
    }

    resetGameState();
    resetTimer();
    startTimer();
    initGrid();

    startGameBtn.textContent = "End Game";
    startGameBtn.classList.add("danger");
    retriesText.textContent = "0";
    statusText.textContent = "Game started!";
    viewAllCardsBtn.textContent = "Hide";
  } else {
    endGame();
  }
});

viewAllCardsBtn.addEventListener("click", () => {
  const cards = document.querySelectorAll(".card");

  if (viewAllCardsBtn.textContent === "Hide") {
    cards.forEach((card) => card.classList.add("opaque"));
    viewAllCardsBtn.textContent = "View All";
  } else {
    cards.forEach((card) => card.classList.remove("opaque"));
    viewAllCardsBtn.textContent = "Hide";
  }
});

// Functions
function startTimer() {
  clearInterval(timerInterval);

  timerInterval = setInterval(() => {
    timeInSeconds--;

    const minutes = Math.floor(timeInSeconds / 60);
    const seconds = timeInSeconds % 60;
    timer.textContent = `${minutes} min ${seconds} sec`;

    if (timeInSeconds <= 0) {
      endGame();
      statusText.textContent = "Time is up!";
    }
  }, 1000);
}

function resetTimer() {
  clearInterval(timerInterval);
  timerInterval = null;
  timeInSeconds = 60 * 10;
  timer.textContent = "10 min 0 sec";
}

function resetGameState() {
  retriesCount = 0;
  freezeClicks = false;
  oneClickedValue = null;
  secondClickedValue = null;
  retriesText.textContent = "0";
}

function endGame() {
  started = false;
  resetTimer();
  resetGameState();
  cardsContainer.innerHTML = "";
  startGameBtn.textContent = "Start Game";
  startGameBtn.classList.remove("danger");
  viewAllCardsBtn.textContent = "Hide";
}

function drawCards() {
  cardsContainer.style.display = "grid";
  cardsContainer.style.gridTemplateRows = `repeat(${rows}, 1fr)`;
  cardsContainer.style.gridTemplateColumns = `repeat(${columns}, 1fr)`;
  cardsContainer.innerHTML = "";

  for (let i = 0; i < totalCards; i++) {
    const card = document.createElement("div");
    card.className = "card opaque";
    card.textContent = boardGrid[i];
    card.dataset.index = i;
    card.dataset.secret = boardGrid[i];

    card.addEventListener("click", () => {
      if (
        !started ||
        freezeClicks ||
        card.classList.contains("matched") ||
        card === oneClickedValue ||
        card.classList.contains("active")
      ) {
        return;
      }

      card.classList.add("active");
      card.classList.remove("opaque");

      if (oneClickedValue === null) {
        oneClickedValue = card;
        statusText.textContent = "Choose one more card...";
        return;
      }

      secondClickedValue = card;
      freezeClicks = true;

      if (oneClickedValue.dataset.secret === secondClickedValue.dataset.secret) {
        oneClickedValue.classList.add("matched");
        secondClickedValue.classList.add("matched");

        oneClickedValue.classList.remove("active");
        secondClickedValue.classList.remove("active");

        statusText.textContent = "Congrats, you have a match!";

        oneClickedValue = null;
        secondClickedValue = null;
        freezeClicks = false;

        checkWin();
      } else {
        statusText.textContent = "Try again!";
        retriesCount++;
        retriesText.textContent = retriesCount;

        setTimeout(() => {
          oneClickedValue.classList.remove("active");
          secondClickedValue.classList.remove("active");

          oneClickedValue.classList.add("opaque");
          secondClickedValue.classList.add("opaque");

          oneClickedValue = null;
          secondClickedValue = null;
          freezeClicks = false;
        }, 800);
      }
    });

    cardsContainer.appendChild(card);
  }
}

function checkWin() {
  const matchedCards = document.querySelectorAll(".card.matched");
  if (matchedCards.length === totalCards) {
    statusText.textContent = "You won!";
    clearInterval(timerInterval);
    timerInterval = null;
    started = false;
    startGameBtn.textContent = "Start Game";
    startGameBtn.classList.remove("danger");
  }
}

function initGrid() {
  const halfData = generateRandomUniqueArray(totalUniqueCards);
  boardGrid = shuffle1DArray([...halfData, ...halfData]);
  drawCards();
}

function getRandomInt(min, max) {
  min = Math.ceil(min);
  max = Math.floor(max);
  const countIntegers = max - min + 1;
  return Math.floor(Math.random() * countIntegers) + min;
}

/**
 * @param {number} count
 */
function generateRandomUniqueArray(count) {
  const result = [];
  const start = getRandomInt(1, 1000);

  for (let i = 0; i < count; i++) {
    result.push(start + i);
  }

  return result;
}

function shuffle1DArray(data) {
  const newArr = [...data];

  for (let i = newArr.length - 1; i > 0; i--) {
    const newPos = getRandomInt(0, i);
    [newArr[i], newArr[newPos]] = [newArr[newPos], newArr[i]];
  }

  return newArr;
}