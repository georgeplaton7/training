const MAX_MINES = 10;

const board = document.querySelector('.board');
const startBtn = document.querySelector('#start');
const revealBtn = document.querySelector('#reveal');
const rows = parseInt(getComputedStyle(board).getPropertyValue('--grid-rows'));
const cols = parseInt(getComputedStyle(board).getPropertyValue('--grid-columns'));

const boardData = [];

class BoardCell {
    constructor(x, y, cell) {
        this.x = x;
        this.y = y;
        this.cell = cell;
        this._isMine = false;
        this._isMarked = false;
        this._countAround = 0;
    }

    set isMine(value) {
        this._isMine = value;
        this.cell.classList.toggle('mine', value);
    }
    get isMine() { return this._isMine; }

    mark() {
        this._isMarked = !this._isMarked;
        this.cell.classList.toggle('marked', this._isMarked);
    }
    get isMarked() { return this._isMarked; }

    set countAround(value) {
        this._countAround = value;
    }
    get countAround() { return this._countAround; }

    revealAll() {
        this.cell.textContent = this.isMine ? '💣' : (this.countAround > 0 ? this.countAround : '');
    }
}

prepareGame();

revealBtn.addEventListener('click', revealAll)

function prepareGame() {
    let boardHtml = '';
    // we will create each cell with its random data
    for(let i = 0; i < rows; i++) {
        boardData[i] = [];
        for(let j = 0; j < cols; j++) {
            boardHtml += `<div class="board-cell" data-i="${i}" data-j="${j}"></div>`;
            boardData[i][j] = null;
        }
    }
    board.innerHTML = boardHtml;

    // cache DOM references and create BoardCell instances
    document.querySelectorAll('.board-cell').forEach(cell => {
        const x = cell.dataset.i;
        const y = cell.dataset.j;
        boardData[x][y] = new BoardCell(x, y, cell);

        cell.addEventListener('click', cellClicked);
        cell.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            console.log("Right click on", e.currentTarget);
            const crtCell = e.currentTarget;
            boardData[crtCell.dataset.i][crtCell.dataset.j].mark();
        });
    });

    // place mines randomly
    let crtMines = 0;
    while (crtMines < MAX_MINES) {
        const x = getRandom(0, rows - 1);
        const y = getRandom(0, cols - 1);
        if (!boardData[x][y].isMine) {
            boardData[x][y].isMine = true;
            crtMines++;
            // todo we need to update neighbours countAround now
            updateNeighborsMine(x, y);
        }
    }

    console.log(boardData);
}

function cellClicked(e) {
    const targetCell = e.currentTarget;
    const crtCell = boardData[targetCell.dataset.i][targetCell.dataset.j];
    if(crtCell.isMine) {
        revealAll();
        alert("Game over!");
    } else if(crtCell.countAround > 0) {
        crtCell.textContent = crtCell.countAround;
    } else if(crtCell.countAround === 0) {
        // Reveal all with zero..
        // todo..
        crtCell.textContent = crtCell.countAround;
        // go to neighbours;
        visitEmptyNeighbors(targetCell.dataset.i, targetCell.dataset.j);
    }
}

function visitEmptyNeighbors(x, y) {
    for (let di = -1; di <= 1; di++) {
        for (let dj = -1; dj <= 1; dj++) {
            if (di === 0 && dj === 0) continue; // skip self
            const ni = x + di;
            const nj = y + dj;
            if (ni >= 0 && ni < rows && nj >= 0 && nj < cols) {
                let cell = boardData[ni][nj].cell;
                cell.textContent = boardData[ni][nj].countAround > 0 ? boardData[ni][nj].countAround : '';
                if (boardData[ni][nj].countAround === 0) {
                    visitEmptyNeighbors(ni, nj);
                }
            }
        }
    }
}

function updateNeighborsMine(x, y) {
    for (let di = -1; di <= 1; di++) {
        for (let dj = -1; dj <= 1; dj++) {
            if (di === 0 && dj === 0) continue; // skip self
            const ni = x + di;
            const nj = y + dj;
            if (ni >= 0 && ni < rows && nj >= 0 && nj < cols) {
                boardData[ni][nj].countAround++;
            }
        }
    }
}

function revealAll() {
    document.querySelectorAll('.board-cell').forEach(cell => {
        const x = cell.dataset.i;
        const y = cell.dataset.j;
        boardData[x][y].revealAll();
    });
}

function getRandom(min, max) {
    return Math.floor(Math.random() * (max - min + 1)) + min;
}