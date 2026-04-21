
GRID_DIMENSION_ROW = 5;
GRID_DIMENSION_COL = 5;

const game = document.getElementById("game");
const stats = document.getElementById("stats");
const timer = document.getElementById("header-timer");

const moles = {x: 0, y:0}
let crtMole = null;
let molesHit = 0;
let molesMisses = 0;
let gameSeconds = 30;
let molePopUpInterval = null;
let timerInterval = null;

prepareGame();

function prepareGame() {
    let htmlContent = '';
    for(let i = 0;  i< GRID_DIMENSION_ROW; i++) {
        for(let j = 0; j < GRID_DIMENSION_COL; j++) {
            htmlContent += `<div class='game-cell' data-x="${i}" data-y="${j}"></div>`
        }
    }

    game.innerHTML = htmlContent;
    game.style.gridTemplateRows =  `repeat(${GRID_DIMENSION_ROW}, 1fr)`;
    game.style.gridTemplateColumns =  `repeat(${GRID_DIMENSION_COL}, 1fr)`;
    // We are calculating the width of each grid cell
    game.style.width = `${GRID_DIMENSION_ROW * 31}px`;
    game.style.height = `${GRID_DIMENSION_COL * 31}px`;

    startTimer();
    prepareMoles();
    showStats();
    prepareClicks();
}

function stopGame() {
    clearInterval(molePopUpInterval);
    clearInterval(timerInterval)
}

function startTimer() {
    timerInterval = setInterval(() => {
        timer.textContent = gameSeconds + " secs";
        gameSeconds--;
        if(gameSeconds <= 0) {
            // stop the game.
            stopGame();
        }
    }, 1000);
}

function prepareClicks() {
    document.querySelectorAll('.game-cell').forEach(cell => {
        cell.addEventListener('click', (event) => {
            console.log("clicked", event);
            const element = event.currentTarget;
            const x = Number(element.dataset.x);
            const y = Number(element.dataset.y);

            
            if (x === moles.x && y === moles.y) {
                element.classList.add('hit');
                molesHit++;
            }
            showStats();
        })
    })
}

function showStats() {
    stats.textContent = 'Moles hit: ' + molesHit + ", Moles misses:" +  molesMisses ;
}

function prepareMoles() {
    molePopUpInterval = setInterval(() => {
        popRandomMole();
    }, 1000);
}

function popRandomMole(index) {
    // Hide previous mole
    if(crtMole === null) {
        crtMole = getGridCell(moles.x, moles.y);
    }
    crtMole.classList.remove("mole");
    if(!crtMole.classList.contains('hit')) {
        molesMisses++;
    }
    crtMole.classList.remove("hit");

    // Show the new mole
    moles.x = getRandom(0, GRID_DIMENSION_ROW - 1);
    moles.y = getRandom(0, GRID_DIMENSION_COL - 1);
    crtMole = getGridCell(moles.x, moles.y);
    crtMole.classList.add("mole");

    showStats();
}

function getGridCell(x, y) {
    return document.querySelector(`[data-x="${x}"][data-y="${y}"]`);
}

/**
 * Will return the random from min to max inclusive
 * @param {Wi} min  - must not be null
 * @param {*} max   - must not be null
 * @returns 
 */
function getRandom(min, max) {
    return Math.floor(Math.random() * (max - min +1)) + min;
}