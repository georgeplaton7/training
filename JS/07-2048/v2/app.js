
const GRID_SIZE = 4;

const board = document.getElementById('game-area');

const gameData = [];

prepareGame();

function prepareGame() {
    let gridHtml = '';
    for(let i = 0; i < GRID_SIZE; i++) {
        gameData[i] = [];
        for (let j = 0; j < GRID_SIZE; j++) {
            gridHtml += `<div class="game-cell" data-i="${i}" data-j="${j}"></div>`;
        }
    }

    board.innerHTML = gridHtml;

    // Load all data
    document.querySelectorAll('.game-cell').forEach(cell => {
        const i = cell.dataset.i;
        const j = cell.dataset.j;
        gameData[i][j] = {element: cell, value: 0, power: 0, i, j};
    });

    // display the first items
    displayNewRandomCell();
    displayNewRandomCell();

    // Listeners
    document.addEventListener('keyup', handleKeyUp);
}

function handleKeyUp(evt) {
    switch (evt.code) {
        case 'ArrowUp': handleDirection(-1, 0); break;
        case 'ArrowDown': handleDirection(+1, 0); break;
        case 'ArrowLeft': handleDirection(0, -1); break;
        case 'ArrowRight': handleDirection(0, 1); break;
    }
}

function handleDirection(dirX, dirY) {
    const startI = dirX > 0 ? GRID_SIZE - 1 : 0; // Need to start from last row moving backwards
    const stepI = dirX > 0 ? -1 : 1;

    const startJ = dirY > 0 ? GRID_SIZE - 1 : 0; // Need to start from right most one
    const stepJ = dirY > 0 ? -1 : 1;

    for(let i = startI; i >= 0 && i < GRID_SIZE; i += stepI) {
        for(let j = startJ; j >= 0 && j < GRID_SIZE; j += stepJ) {
            const crt = gameData[i][j];
            if(crt.value > 0) {
                processCell(i, j, dirX, dirY);
            }
        }
    }
    displayNewRandomCell();
}

function processCell(x, y, dirX, dirY) {
    const crt = gameData[x][y];
    let newX = x + dirX;
    let newY = y + dirY;
    let lastEmptyX = x;
    let lastEmptyY = y;

    while(newX >= 0 && newX < GRID_SIZE && newY >= 0 && newY < GRID_SIZE) {
        // We need to find the last empty cell in the direction we are moving
        const newCell = gameData[newX][newY];
        if(newCell.value === 0) {
            lastEmptyX = newX;
            lastEmptyY = newY;
        } else if(newCell.value === crt.value) {
            // Merge
            newCell.value *= 2;
            if(newCell.value === 2048) {
                alert("You won!");
                return;
            }
            showCell(newCell);
            resetCell(crt);
            return;
        } else {
            // Hit a different tile, stop going this direction
            break;
        }
        newX += dirX;
        newY += dirY;
    }

    // Now update the lastEmpty, because we have not returned yet
    // Move to furthest empty cell (if it changed)
    if (lastEmptyX !== x || lastEmptyY !== y) {
        const dest = gameData[lastEmptyX][lastEmptyY];
        dest.value = crt.value;
        showCell(dest);
        resetCell(crt);
    }
}

function resetCell(cell) {
    cell.power = 0;
    cell.value = 0;
    cell.element.textContent = '';
    cell.element.style.backgroundColor = '';
}

function displayNewRandomCell() {
    const cell1 = getRandomEmptyCell();
    cell1.value = Math.random() > .5 ? 2: 4;
    cell1.power = Math.log2(cell1.value);
    showCell(cell1);
}

function showCell(cell) {
    cell.power = Math.log2(cell.value);
    cell.element.textContent = cell.value;
    cell.element.style.backgroundColor = `hsl(240, 100%, ${100 - cell.power * 5}%)`;
}

function getRandomEmptyCell() {
    // find empty cells;
    const emptyCells = gameData.flat().filter(cell =>  {
        return cell.value === 0;
    });
    if(emptyCells.length === 0) {
        alert('Game over!');
    }
    return emptyCells[getRandomInt(0, emptyCells.length - 1)];
}

function getRandomInt(min, max) {
    return Math.floor(Math.random() * (max - min + 1) + min);
}

