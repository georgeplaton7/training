
const grid = document.querySelector('#grid');

const TYPE_EMPTY = 'empty';
const TYPE_BRICK = 'brick';
const TYPE_BOARD = 'board';
const TYPE_BALL = 'ball';

const CLASS_BRICK = "grid-brick";
const CLASS_BOARD = "grid-board";
const CLASS_BALL = "grid-ball";

const gridData = [];
const BOARD_LENGTH = 5;
const BRICK_LENGTH = 3;
const BRICKS_ROWS = 3;

let ballX = 0;
let ballY = 0;
let ballXDir = -1; // up
let ballYDir = 1; // right

let rows = null;
let cols = null;
let boardRow  = null;

prepareGame();

function prepareGame() {
    rows = parseInt(getComputedStyle(grid).getPropertyValue('--grid-rows'));
    cols = parseInt(getComputedStyle(grid).getPropertyValue('--grid-columns'));
    boardRow = rows - 2; // the last 2 rows

    let gridHtml = '';
    for(let i = 0; i < rows; i++) {
        gridData[i] = [];
        for (let j = 0; j < cols; j++) {
            gridHtml += `<div class="grid-cell" data-i="${i}" data-j="${j}"></div>`;
        }
    }
    grid.innerHTML = gridHtml;

    // load elements
    document.querySelectorAll('.grid-cell').forEach(cell => {
       const i = cell.dataset.i;
       const j = cell.dataset.j;
       gridData[i][j] = {element: cell, x: Number(i), y: Number(j), type: TYPE_EMPTY};
    });

    // place the bottom board
    placeBoard();

    // place the ball
    placeBall();

    // place the bricks on first 3 rows
    generateBricks();

    // listeners
    document.addEventListener('keydown', handleKey);

    // start the Ball
    setInterval(() => {moveBall()}, 200);
}

function generateBricks() {
    for(let i = 0; i < BRICKS_ROWS * 2; i+=2) {
        for(let j = 1; j < cols; j += (BRICK_LENGTH + 1)) {
            for(let k = 0; k < BRICK_LENGTH; k += 1) {
                markAs(i, j + k, TYPE_BRICK)
            }
        }
    }
}

function getRandomInt(min, max) {
    return Math.floor(Math.random() * (max - min + 1)) + min;
}

function placeBoard() {
    const startCol = Math.floor((cols - BOARD_LENGTH) / 2);
    for(let j = 0; j < BOARD_LENGTH; j++) {
        markAs(boardRow, startCol + j, TYPE_BOARD);
    }
}

function placeBall() {
    ballY = getRandomInt(0, cols - 1);
    ballX = rows - 10; // start above the board
    markAs(ballX, ballY, TYPE_BALL);
}

function markAs(x, y, type) {
    const crt = gridData[x][y];
    crt.type = type;
    switch (type) {
        case TYPE_BOARD:
            crt.element.classList.add(CLASS_BOARD); break;
        case TYPE_BRICK:
            crt.element.classList.add(CLASS_BRICK); break;
        case TYPE_BALL:
            crt.element.classList.add(CLASS_BALL); break;
        case TYPE_EMPTY:
            crt.element.classList.remove(CLASS_BRICK);
            crt.element.classList.remove(CLASS_BOARD);
            crt.element.classList.remove(CLASS_BALL);
            break;

    }
}

function handleKey(evt) {
    switch(evt.code) {
        case 'ArrowRight': {
            handleBoardMovement(1); break;
        }
        case 'ArrowLeft': {
            handleBoardMovement(-1); break;
        }
    }
}

function handleBoardMovement(dirY) {
    // Find all board cells
    const boardCells = gridData.flat().filter(c => c.type === TYPE_BOARD);
    const allYs = boardCells.map(c => c.y);
    const leftY = Math.min(...allYs);
    const rightY = Math.max(...allYs);

    // Bounds check
    if (dirY > 0 && rightY >= cols - 1) return; // cannot go right
    if (dirY < 0 && leftY <= 0) return; // cannot go left

    const boardRow = boardCells[0].x;

    // Clear old board
    boardCells.forEach(cell => {
        markAs(cell.x, cell.y, TYPE_EMPTY);
    });

    // Redraw new board
    boardCells.forEach(cell => {
        markAs(boardRow, cell.y + dirY, TYPE_BOARD);
    });
}

function moveBall() {
    markAs(ballX, ballY, TYPE_EMPTY);

    let newX = ballX + ballXDir;
    let newY = ballY + ballYDir;

    // Left/right wall bounce
    if (newY < 0) {
        ballYDir = 1;
        newY = 0;
    } else if (newY >= cols) {
        ballYDir = -1;
        newY = cols - 1;
    }

    // Top wall bounce
    if (newX < 0) {
        ballXDir = 1;
        newX = 0;
    }

    // Board bounce (check BEFORE game over)
    const target = gridData[newX] && gridData[newX][newY];
    if (target && target.type === TYPE_BOARD) {
        ballXDir = -1; // bounce up
        newX = ballX + ballXDir;
    }

    // Bottom — game over
    if (newX >= rows) {
        alert("Game over!");
        return;
    }

    // Brick collision
    const hitCell = gridData[newX][newY];
    if (hitCell.type === TYPE_BRICK) {
        hitCell.type = TYPE_EMPTY;
        hitCell.element.classList.remove(CLASS_BRICK);
        ballXDir = -ballXDir;
        newX = ballX + ballXDir;
        if (gridData.flat().every(c => c.type !== TYPE_BRICK)) {
            alert("You win!");
            return;
        }
    }

    // Move ball
    ballX = newX;
    ballY = newY;
    markAs(ballX, ballY, TYPE_BALL);
}
