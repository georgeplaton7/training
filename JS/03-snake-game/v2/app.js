
const MAX_GRID_SIZE = 40;
let SNAKE_SPEED_PER_SEC = 3;

const mainGrid = document.querySelector("#mainGrid");

let snakePosition = [];
let foodPosition = {x: 0, y: 0};
let nextDirection = {x: 1, y: 0};
const DIRS = {
    ArrowUp: {x: 0, y: -1}, ArrowDown: {x: 0, y: 1},
    ArrowLeft: {x: -1, y: 0}, ArrowRight: {x: 1, y: 0},
};

let lastRenderTime = 0;
let gridSize = MAX_GRID_SIZE;
let isRunning = false;

const startBtn = document.getElementById('startBtn');
const scoreEl = document.getElementById('score');

prepareGame();
startBtn.addEventListener('click', startGame);

function startGame() {
    startBtn.disabled = true;
    startBtn.textContent = 'Playing...';
    isRunning = true;
    SNAKE_SPEED_PER_SEC = 3;
    window.requestAnimationFrame(gameLoop);
}

function gameLoop(currentTime) {
    if (!isRunning) return;

    window.requestAnimationFrame(gameLoop);

    const secondsSinceLastRender = (currentTime - lastRenderTime) / 1000;
    if (secondsSinceLastRender < (1 / SNAKE_SPEED_PER_SEC)) return;

    lastRenderTime = currentTime;
    updateSnakePos();
    renderSnake();
}

function prepareGame() {
    generateGrid();

    const midX = Math.floor(gridSize / 2);
    const midY = Math.floor(gridSize / 2);

    snakePosition = [
        {x: midX - 1, y: midY},
        {x: midX, y: midY},
        {x: midX + 1, y: midY}, // head always last
    ];
    generateRandomFood();
    renderSnake();

    document.addEventListener("keydown", handleKeyInput);
}

function handleKeyInput(event) {
    const dir = DIRS[event.key];
    if (!dir) return;
    event.preventDefault();
    if (dir.x + nextDirection.x === 0 && dir.y + nextDirection.y === 0) return;
    nextDirection = dir;
}

function generateGrid() {
    gridSize = getRandomInt(30, MAX_GRID_SIZE);
    mainGrid.style.setProperty("--rows", gridSize);

    let html = '';
    for (let y = 0; y < gridSize; y++) {
        for (let x = 0; x < gridSize; x++) {
            html += `<div class="cell" data-y="${y}" data-x="${x}"></div>`;
        }
    }
    mainGrid.innerHTML = html;
}

function updateSnakePos() {
    const head = snakePosition[snakePosition.length - 1];
    const newHead = { x: head.x + nextDirection.x, y: head.y + nextDirection.y };

    // Wall collision
    if (newHead.x >= gridSize || newHead.x < 0 ||
        newHead.y >= gridSize || newHead.y < 0) {
        gameOver();
        return;
    }

    // Self collision (check before pushing new head)
    if (isInSnakePos(newHead.x, newHead.y)) {
        gameOver();
        return;
    }

    snakePosition.push(newHead);

    // Check if we ate food (head === food position) — if yes, don't remove tail (snake grows)
    if (newHead.x === foodPosition.x && newHead.y === foodPosition.y) {
        generateRandomFood();
        SNAKE_SPEED_PER_SEC += 1;
        scoreEl.textContent = snakePosition.length - 3;
    } else {
        snakePosition.shift(); // remove tail — keep same length
    }
}

function generateRandomFood() {
    getCell(foodPosition.x, foodPosition.y)?.classList?.remove("food");

    let x, y;
    do {
        x = getRandomInt(0, gridSize - 1);
        y = getRandomInt(0, gridSize - 1);
    } while (isInSnakePos(x, y));

    foodPosition = {x, y};
    getCell(x, y)?.classList.add("food");
}

function isInSnakePos(x, y) {
    return snakePosition.some(seg => seg.x === x && seg.y === y);
}

function gameOver() {
    isRunning = false;
    alert("Game Over! Score: " + (snakePosition.length - 3));
    startBtn.disabled = false;
    startBtn.textContent = 'Play Again';
    prepareGame();
}

function renderSnake() {
    document.querySelectorAll(".snakeHead, .snakeBody").forEach(el => {
        el.classList.remove("snakeHead", "snakeBody");
    });

    snakePosition.forEach((seg, idx) => {
        const cell = getCell(seg.x, seg.y);
        if (!cell) return;
        if (idx === snakePosition.length - 1) {
            cell.classList.add("snakeHead");
        } else {
            cell.classList.add("snakeBody");
        }
    });
}

// Utils
function getRandomInt(min, max) {
    return Math.floor(Math.random() * (max - min + 1) + min);
}

function getCell(x, y) {
    return document.querySelector(`[data-x="${x}"][data-y="${y}"]`);
}
