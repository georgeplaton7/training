/**
 * ### 03 - Snake Game
 * Classic snake game with arrow key controls.
 * - Snake moves on a grid, grows when eating food
 * - Random food placement after each eat
 * - Collision detection (walls + self)
 * - Score counter, increasing speed as score grows
 * - **Stretch:** High score persistence (localStorage), pause/resume
 */

const GRID_DIMENSION = 15;
const BASE_SPEED = 200;
const SPEED_INCREASE = 10;
const MIN_SPEED = 60;

let gameArea = document.getElementById("gameArea");
let instructions = document.getElementById("instructions");
let scoreEl = document.getElementById("score");
let highScoreEl = document.getElementById("highScore");
let startAgainBtn = document.getElementById("startAgainBtn");

let snakePosition = [];
let direction = { i: 0, j: 1 }; // start moving right
let nextDirection = { i: 0, j: 1 };
let food = { i: 0, j: 0 };
let score = 0;
let highScore = parseInt(localStorage.getItem("snakeHighScore") || "0", 10);
let gameLoopId = null;
let running = false;

function prepareGameArea() {
    gameArea.style.gridTemplateColumns = `repeat(${GRID_DIMENSION}, 1fr)`;
    gameArea.style.gridTemplateRows = `repeat(${GRID_DIMENSION}, 1fr)`;
    gameArea.style.width = `${GRID_DIMENSION * 27}px`;
    gameArea.style.height = `${GRID_DIMENSION * 27}px`;

    let html = '';
    for (let i = 0; i < GRID_DIMENSION; i++) {
        for (let j = 0; j < GRID_DIMENSION; j++) {
            html += `<div class="gridCell" data-i="${i}" data-j="${j}"></div>`;
        }
    }
    gameArea.innerHTML = html;
}

function startGame() {
    stopGame();
    prepareGameArea();

    // Init snake in the middle, 3 segments long, moving right
    const midI = Math.floor(GRID_DIMENSION / 2);
    const midJ = Math.floor(GRID_DIMENSION / 2);
    snakePosition = [
        { i: midI, j: midJ - 2 },
        { i: midI, j: midJ - 1 },
        { i: midI, j: midJ }, // head
    ];
    direction = { i: 0, j: 1 };
    nextDirection = { i: 0, j: 1 };
    score = 0;
    updateScore();

    renderSnake();
    generateRandomFood();
    instructions.textContent = "Use arrow keys to move. Press Space to pause.";
    running = true;
    scheduleLoop();
}

function stopGame() {
    // IT clears the interval
    if (gameLoopId) {
        clearTimeout(gameLoopId);
        gameLoopId = null;
    }
    running = false;
}

function scheduleLoop() {
    const speed = Math.max(MIN_SPEED, BASE_SPEED - score * SPEED_INCREASE);
    gameLoopId = setTimeout(gameLoop, speed);
}

function gameLoop() {
    if (!running) return;

    direction = nextDirection;
    const head = snakePosition[snakePosition.length - 1]; // always the last
    const newHead = { i: head.i + direction.i, j: head.j + direction.j };

    // Wall collision
    if (newHead.i < 0 || newHead.i >= GRID_DIMENSION || newHead.j < 0 || newHead.j >= GRID_DIMENSION) {
        gameOver();
        return;
    }

    // Self collision (any element from the array if it hits the head)
    if (snakePosition.some(seg => seg.i === newHead.i && seg.j === newHead.j)) {
        gameOver();
        return;
    }

    // Move snake: add new head
    snakePosition.push(newHead);

    // Check food
    if (newHead.i === food.i && newHead.j === food.j) {
        // Grow: don't remove tail
        score++;
        updateScore();
        generateRandomFood();
    } else {
        // Remove tail
        const tail = snakePosition.shift();
        getCell(tail.i, tail.j)?.classList.remove("snakeBody", "snakeHead");
    }

    renderSnake();
    scheduleLoop();
}

function renderSnake() {
    // Clear all snake classes
    gameArea.querySelectorAll(".snakeHead, .snakeBody").forEach(el => {
        el.classList.remove("snakeHead", "snakeBody");
    });

    // Re-render all positions
    snakePosition.forEach((seg, idx) => {
        const cell = getCell(seg.i, seg.j);
        if (!cell) return;
        if (idx === snakePosition.length - 1) {
            cell.classList.add("snakeHead");
        } else {
            cell.classList.add("snakeBody");
        }
    });
}

function gameOver() {
    stopGame();
    if (score > highScore) {
        highScore = score;
        localStorage.setItem("snakeHighScore", String(highScore));
        highScoreEl.textContent = highScore;
        instructions.textContent = `Game Over! New high score: ${score}! Press "Start game" to play again.`;
    } else {
        instructions.textContent = `Game Over! Score: ${score}. Press "Start game" to play again.`;
    }
}

function updateScore() {
    scoreEl.textContent = score;
    highScoreEl.textContent = highScore;
}

function togglePause() {
    if (!running && !gameLoopId) return; // game hasn't started or is over
    if (running) {
        running = false;
        clearTimeout(gameLoopId);
        gameLoopId = null;
        instructions.textContent = "Paused. Press Space to resume.";
    } else {
        running = true;
        instructions.textContent = "";
        scheduleLoop();
    }
}

// Keyboard controls
document.addEventListener("keydown", (e) => {
    if (e.key === " ") {
        e.preventDefault();
        togglePause();
        return;
    }

    const moves = {
        ArrowUp:    { i: -1, j:  0 },
        ArrowDown:  { i:  1, j:  0 },
        ArrowLeft:  { i:  0, j: -1 },
        ArrowRight: { i:  0, j:  1 },
    };

    if (moves[e.key]) {
        e.preventDefault();
        const m = moves[e.key];
        // Prevent reversing into yourself
        if (m.i + direction.i !== 0 || m.j + direction.j !== 0) {
            nextDirection = m;
        }
    }
});

function generateRandomFood() {
    let existingFood = getCell(food.i, food.j);
    if (existingFood) {
        existingFood.classList.remove("snakeFood");
    }

    let randI, randJ;
    do {
        randI = getRandom(0, GRID_DIMENSION - 1);
        randJ = getRandom(0, GRID_DIMENSION - 1);
    } while (snakePosition.some(seg => seg.i === randI && seg.j === randJ));

    food = { i: randI, j: randJ };
    getCell(randI, randJ).classList.add("snakeFood");
}

function getRandom(min, max) {
    return Math.floor(Math.random() * (max - min + 1)) + min;
}

function getCell(i, j) {
    return gameArea.querySelector(`[data-i="${i}"][data-j="${j}"]`);
}

// Wire up start button
startAgainBtn.addEventListener("click", startGame);

// Initial render
prepareGameArea();
updateScore();
instructions.textContent = 'Press "Start game" to begin.';
