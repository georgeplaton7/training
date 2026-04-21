
const GRID_SIZE = 4;
const gameArea = document.querySelector('#game-area');

const gameData = []

prepareGame();

function prepareGame() {
    let boardCellsHtml = '';
    for(let i = 0; i < GRID_SIZE; i++) {
        gameData[i] = [];
        for(let j = 0; j < GRID_SIZE; j++) {
            boardCellsHtml += `<div class="game-cell" data-i="${i}" data-j="${j}"></div>`;
        }
    }
    gameArea.innerHTML = boardCellsHtml;

    // Now fetch all cells, we gonna cache them
    document.querySelectorAll('.game-cell').forEach(cell => {
        const i = cell.dataset.i;
        const j = cell.dataset.j;
        const crt = {
            value: 0,
            power: 0,
            element: cell,
            i, j
        };
        gameData[i][j] = crt;
    });

    // keyboard listeners
    document.addEventListener('keyup', (e) => {
        switch (e.code) {
            case 'ArrowUp':
                handleArrowUp(); break;
            case 'ArrowDown':
                handleArrowDown(); break;
            case 'ArrowLeft':
                handleArrowLeft(); break;
            case 'ArrowRight':
                handleArrowRight();
                break;
        }
    })

    // Initial show 2 random cards (max 2 or 4)
    showRandomEmptyCell();
    showRandomEmptyCell();
}

function handleArrow(dirX, dirY) {
    const startI = dirX > 0 ? GRID_SIZE - 1 : 0; // start with last
    const stepI  = dirX > 0 ? -1 : 1; // decrease or increase
    const startJ = dirY > 0 ? GRID_SIZE - 1 : 0; // start with last
    const stepJ  = dirY > 0 ? -1 : 1; // decrease or increase

    // stay within margins
    for(let i = startI; i >= 0 && i < GRID_SIZE; i += stepI) {
        for(let j = startJ; j >= 0 && j < GRID_SIZE; j += stepJ) {
            const crt = gameData[i][j];
            if(crt.value > 0) {
                moveAndTryToMerge(i, j, dirX, dirY);
            }
        }
    }
    // After everyone moved, we nede to find an empty cell and showit
    showRandomEmptyCell();
}

function moveAndTryToMerge(crtX, crtY, dirX, dirY) {
    const original = gameData[crtX][crtY];
    let lastEmptyX = crtX; // just collect the last empty position
    let lastEmptyY = crtY; // just collect the last empty position
    let newX = crtX + dirX;
    let newY = crtY + dirY;

    // Walk in direction, find furthest empty cell
    while(newX >= 0 && newX < GRID_SIZE && newY >= 0 && newY < GRID_SIZE) {
        const target = gameData[newX][newY];
        if (target.value === 0) {
            lastEmptyX = newX;
            lastEmptyY = newY;
        } else if (target.value === original.value) {
            // Merge
            target.value *= 2;
            showCell(target);
            resetCell(original);
            return;
        } else {
            // Hit a different tile, stop
            break;
        }
        newX += dirX;
        newY += dirY;
    }

    // Move to furthest empty cell (if it changed)
    if (lastEmptyX !== crtX || lastEmptyY !== crtY) {
        const dest = gameData[lastEmptyX][lastEmptyY];
        dest.value = original.value;
        showCell(dest);
        resetCell(original);
    }
}

function handleArrowUp() {
    handleArrow(-1, 0);
}

function handleArrowDown() {
    handleArrow(+1, 0);
}

function handleArrowRight() {
    handleArrow(0, +1);
}

function handleArrowLeft() {
    handleArrow(0, -1);
}

function getRandomEmptyCell() {
    // We need to look at the tiles which are not yet covered (> 0)
    const availableCells = gameData.flat().filter((row) => { return row.value === 0 });
    return availableCells[getRandomInt(0, availableCells.length - 1)];
}

function showRandomEmptyCell() {
    const cell = getRandomEmptyCell();
    cell.value = Math.random() > 0.5 ? 2 : 4;
    console.log("Last empty cell", cell)
    cell.element.style.color = 'red';
    setTimeout(() => {
        cell.element.style.color = '';
    }, 1000);
    showCell(cell);
}

function showCell(cell) {
    cell.power = Math.log2(cell.value);
    cell.element.textContent = cell.value;
    cell.element.style.backgroundColor = `hsl(240, 100%, ${100 - cell.power * 5}%)`;
}

function resetCell(cell) {
    cell.power = 0;
    cell.value = 0;
    cell.element.textContent = '';
    cell.element.style.backgroundColor = '';
}

function getRandomInt(min, max) {
    return Math.floor(Math.random() * (max - min + 1)) + min;
}