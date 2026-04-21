/**
 * ### 02 - Tic-Tac-Toe
 * Build a 2-player tic-tac-toe game on a 3x3 grid.
 * - Alternating X/O turns with visual indicator of whose turn it is
 * - Win detection (rows, columns, diagonals) + draw detection
 * - Display winner message, highlight winning line
 * - Reset/new game button
 * - **Stretch:** Simple AI opponent (random moves, or block-winning-move logic)
 */

const GRID_DIMENSION = 3;
const Player = Object.freeze({
    X: 'X',
    O: 'O'
});
const ERROR_LEVEL = Object.freeze({
    ERROR: 'ERROR',
    WARNING: 'WARNING',
    SUCCESS: 'SUCCESS'
});

let results = [];

let activePlayer= Player.X; // Alternative 'X' and '0'
let gameOver = false;

const gameAreaElement = document.getElementById("gameArea");
const instructionsTextElement = document.getElementById("instructions");


prepareGameArea();

function prepareGameArea() {
    results = [];
    gameOver = false;
    activePlayer = Player.X;
    let html = '';
    for (let i = 0; i < GRID_DIMENSION; i++) {
        results[i] = [];
        for (let j = 0; j < GRID_DIMENSION; j++) {
            html += `<div class="gridCell" data-i="${i}" data-j="${j}"></div>`;
            results[i][j] = 0;
        }
    }
    gameAreaElement.innerHTML = html;

    // Prepare the grid cells listeners
    const gridCells = document.getElementsByClassName("gridCell");
    for(let i = 0;i < gridCells.length; i++) {
        const crtCell = gridCells[i];
        crtCell.addEventListener('click', () => {
            if(gameOver) return;
            if(crtCell.textContent.length === 0) {
                showInstructions("", ERROR_LEVEL.SUCCESS);
                const row = Number(crtCell.dataset.i);
                const col = Number(crtCell.dataset.j);

                crtCell.textContent = activePlayer;
                results[row][col] = activePlayer;
                if(!didIWin(activePlayer, row, col)) {
                    togglePlayer();
                }
            } else {
                showInstructions("Position already occupied", ERROR_LEVEL.ERROR);
                showCellOccupiedError(crtCell);
            }
        })
    }
}

function didIWin(crtPlayer, row, col) {
    // Check row
    let cells = [];
    for(let j = 0; j < GRID_DIMENSION; j++) cells.push([row, j]);
    if(checkLine(cells, crtPlayer)) return true;

    // Check column
    cells = [];
    for(let i = 0; i < GRID_DIMENSION; i++) cells.push([i, col]);
    if(checkLine(cells, crtPlayer)) return true;

    // Check diagonal \
    if(row === col) {
        cells = [];
        for(let i = 0; i < GRID_DIMENSION; i++) cells.push([i, i]);
        if(checkLine(cells, crtPlayer)) return true;
    }

    // Check diagonal /
    if(row + col === GRID_DIMENSION - 1) {
        cells = [];
        for(let i = 0; i < GRID_DIMENSION; i++) cells.push([i, GRID_DIMENSION - 1 - i]);
        if(checkLine(cells, crtPlayer)) return true;
    }

    return false;
}

function checkLine(cells, crtPlayer) {
    const won = cells.every(([r, c]) => results[r][c] === crtPlayer);
    if(won) {
        gameOver = true;
        showInstructions(crtPlayer + " :You have won!", ERROR_LEVEL.SUCCESS);
        highlightCells(cells);
    }
    return won;
}

function highlightCells(cells) {
    cells.forEach(([r, c]) => {
        const cell = document.querySelector(`.gridCell[data-i="${r}"][data-j="${c}"]`);
        if(cell) cell.classList.add('gridCellWin');
    });
}

function togglePlayer() {
    if(activePlayer === Player.X) {
        activePlayer = Player.O;
        showInstructions("Player O turn", ERROR_LEVEL.SUCCESS);
    } else {
        activePlayer = Player.X;
        showInstructions("Player X turn", ERROR_LEVEL.SUCCESS);
    }
}

function showInstructions(value, errorLevel) {
    instructionsTextElement.style.color = getErrorLevelColour(errorLevel);
    instructionsTextElement.textContent = value;
}

function showCellOccupiedError(cellElement) {
    cellElement.classList.remove('gridCellError');

    // force reflow so animation can restart if user clicks again quickly
    void cellElement.offsetWidth;

    cellElement.classList.add('gridCellError');

    setTimeout(() => {
        cellElement.classList.remove('gridCellError');
    }, 300);
}

function getErrorLevelColour(errorLevel) {
    switch (errorLevel) {
        case ERROR_LEVEL.ERROR: return 'red';
        case ERROR_LEVEL.WARNING: return 'yellow';
        case ERROR_LEVEL.SUCCESS: return 'green';
        default: return "black";
    }
}

