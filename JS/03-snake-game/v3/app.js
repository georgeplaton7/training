
const GRID_SIZE = 50;
const mainGrid = document.querySelector("#mainGrid");
const scoreHtml = document.querySelector("#score");
const startGameBtn = document.querySelector("#startGameBtn");

let gridSize = 0;
let nextDirection = {x: 1, y: 0};
let snakePosition = [];
let foodPosition = [];

let isStarted = false;

let lastRenderTime = null
let SNAKE_SPEED_PER_SEC = 3;
let score = 0;

prepareGame();

function prepareGame() {
    initGrid();

    const midX = Math.floor(gridSize / 2);
    const midY = Math.floor(gridSize / 2);

    snakePosition = [
        {x : midX - 1, y: midY},
        {x : midX, y: midY},
        {x : midX + 1, y: midY}, // head
    ]
    generateRandomFood();
    startGameBtn.addEventListener("click", startGame);
    document.addEventListener("keyup", moveSnake);
}

function startGame(event) {
    event.preventDefault();
    startGameBtn.textContent = "Playing...";
    startGameBtn.disabled = true;
    isStarted = true;
    window.requestAnimationFrame(gameLoop);
}

function moveSnake(event) {
    event.preventDefault();
    const key = event.key;
    console.log("key", key);
    if(key === "ArrowUp" && nextDirection.y !== +1) {
        nextDirection = {x: 0, y: -1};
    }
    if(key === "ArrowDown" && nextDirection.y !== -1) {
        nextDirection = {x: 0, y: +1};
    }
    if(key === "ArrowRight" && nextDirection.x !== -1) {
        nextDirection = {x: +1, y: 0};
    }
    if(key === "ArrowLeft" && nextDirection.x !== +1) {
        nextDirection = {x: -1, y: 0};
    }

    console.log("Next direction", nextDirection);
}

function initGrid() {
    gridSize = getRandomInt(20, GRID_SIZE);
    mainGrid.style.setProperty("--rows", gridSize);

    let mainGridHtml = '';
    for(let i = 0; i < gridSize; i++) {
        for(let j = 0; j < gridSize; j++) {
            mainGridHtml += `<div class="cell" data-y="${i}" data-x="${j}"></div>  `;
        }
    }
    mainGrid.innerHTML = mainGridHtml;
}

function gameLoop(currentTime) {
    if(!isStarted) {
        return;
    }
    window.requestAnimationFrame(gameLoop);

    const secsSinceLastTime = (currentTime - lastRenderTime) / 1000;
    if(secsSinceLastTime < 1 / SNAKE_SPEED_PER_SEC) {
        return;
    }

    lastRenderTime = currentTime;

    updateSnakePosition();
    renderSnake();
}

function renderSnake() {
    document.querySelectorAll(".snakeHead").forEach(cell => {
        cell.classList.remove("snakeHead");
    })
    document.querySelectorAll(".snakeBody").forEach(cell => {
        cell.classList.remove("snakeBody");
    })

    for(let i = 0; i < snakePosition.length; i++) {
        const crt = snakePosition[i];
        if(i === snakePosition.length - 1) {
            getCell(crt.x, crt.y)?.classList?.add("snakeHead");
        } else {
            getCell(crt.x, crt.y)?.classList?.add("snakeBody");
        }
    }

    scoreHtml.textContent = "Score: " + score;
}

function updateSnakePosition() {
    const snakeHead = snakePosition[snakePosition.length - 1];
    const snakeNewHead = {x: snakeHead.x + nextDirection.x, y: snakeHead.y + nextDirection.y };

    snakePosition.push(snakeNewHead);
    // Check if we hit food
    if(snakeNewHead.x === foodPosition.x && snakeNewHead.y === foodPosition.y) {
        // Snake grows
        generateRandomFood();
        score++;
        SNAKE_SPEED_PER_SEC++;
    } else {
        snakePosition.shift(); // remove tail
    }

    // Check if we hit wall
    if(snakeNewHead.x >= gridSize || snakeNewHead.x < 0 || snakeNewHead.y >= gridSize || snakeNewHead.y < 0) {
        gameOver();
    }

    // Check if we hit ourselves
    let snakeWithoutHead = [...snakePosition];
    snakeWithoutHead.pop();
    const weHitOurselves = snakeWithoutHead.some(crt => {
        return crt.x === snakeNewHead.x && crt.y === snakeNewHead.y
    });
    if(weHitOurselves) {
        gameOver();
    }
}

function gameOver() {
    isStarted = false;
    alert("You lost! Score: " + score);
    startGameBtn.textContent = "Start game";
}

function generateRandomFood() {
    getCell(foodPosition.x, foodPosition.y)?.classList?.remove("food");

    let foodX, foodY = 0;
    do{
        foodX = getRandomInt(0, gridSize);
        foodY = getRandomInt(0, gridSize);

    } while(isInSnakePos(foodX, foodY));

    getCell(foodX, foodY).classList.add("food");
    foodPosition.x = foodX;
    foodPosition.y = foodY;
}

function isInSnakePos(x, y) {
    return snakePosition.some(pos => {
        return pos.x === x && pos.y === y
    });
}

// Utils
function getRandomInt(min, max) {
    return Math.floor(Math.random() * (max - min) + min);
}

function getCell(x, y) {
    return document.querySelector(`[data-x="${x}"][data-y="${y}"]`);
}

