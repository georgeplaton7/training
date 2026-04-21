
const redBtn = document.getElementById('redBtn');
const greenBtn = document.getElementById('greenBtn');
const blueBtn = document.getElementById('blueBtn');
const yellowBtn = document.getElementById('yellowBtn');
const startGameBtn = document.getElementById('startGameBtn');
const statsElem = document.getElementById('stats');

const colorBtnsAvailable = [redBtn, greenBtn, blueBtn, yellowBtn];
let sequenceLength = 1;
let simonSequence = [];
let crtSequenceIndex = 0;
let userSequence = [];
let velocity = 1000;

let isStarted = false;
let isUserTurn = false;

configureBoard();

function configureBoard() {
    startGameBtn.addEventListener('click', startGame);

    redBtn.addEventListener('click', (event) => {
        event.preventDefault();
        handleBtnClick(redBtn, 0);
    }, );
    greenBtn.addEventListener('click', (event) => {
        event.preventDefault();
        handleBtnClick(greenBtn, 1);
    }, );
    blueBtn.addEventListener('click', (event) => {
        event.preventDefault();
        handleBtnClick(blueBtn, 2);
    }, );
    yellowBtn.addEventListener('click', (event) => {
        event.preventDefault();
        handleBtnClick(yellowBtn, 3);
    }, );
}

function startGame() {
    showStatsMsg("Game started!");
    isStarted = true;
    isUserTurn = false;
    startGameBtn.classList.add('hide');
    startGameBtn.classList.remove('show');
    sequenceLength = 1;
    simonSequence = [];
    playRound();
    // do we have a timer?
}

function stopGame() {
    isStarted = false;
    isUserTurn = false;
    // reset values
    sequenceLength = 1;
    simonSequence = [];
    userSequence = [];
    crtSequenceIndex = 0;
    velocity = 1000;
    startGameBtn.classList.remove('hide');
    startGameBtn.classList.add('show');
    setButtonsEnabled(false);
}

function playRound() {
    userSequence = [];
    crtSequenceIndex = 0;
    isUserTurn = false;
    setButtonsEnabled(false);
    simonSequence.push(getRandomInt(0, colorBtnsAvailable.length - 1));
    showStatsMsg("Your score: " + (sequenceLength - 1) + " Simon says...");
    playSequence();
}

function youSaysColorSequence() {
    isUserTurn = true;
    setButtonsEnabled(true);
    showStatsMsg("Your turn now");

}

function handleBtnClick(btn, index) {
    if(!isStarted || !isUserTurn || btn.disabled) {
        return;
    }

    flashButton(btn);
    userSequence.push(index);
    verifyMatch();
}

function verifyMatch() {
    let matches = true;
    for(let i = 0; i < userSequence.length; i++) {
        if(simonSequence[i] !== userSequence[i]) {
            matches = false;
            showStatsMsg("Game over! You lost! Your score: " + (sequenceLength - 1));
            stopGame();
            break;
        }
    }
    if(simonSequence.length === userSequence.length && matches) {
        sequenceLength++;
        showStatsMsg("Good job! Level increased " + sequenceLength);
        velocity -= 50;
        setTimeout(playRound, 600);
    }
}

function playSequence() {
    setTimeout(() => {
        if(crtSequenceIndex < simonSequence.length) {
            const chosenBtn = colorBtnsAvailable[simonSequence[crtSequenceIndex]];
            flashButton(chosenBtn);
            crtSequenceIndex++;
            playSequence();
        } else {
            youSaysColorSequence();
        }
    }, velocity);
}

function flashButton(btn) {
    cleanupActiveBtns();
    btn.classList.add('active');
    setTimeout(() => {
        btn.classList.remove('active');
    }, Math.max(200, velocity / 2));
}

function cleanupActiveBtns() {
    colorBtnsAvailable.forEach(btn => {
        btn.classList.remove('active');
    });
}


function setButtonsEnabled(isEnabled) {
    colorBtnsAvailable.forEach(btn => {
        btn.disabled = !isEnabled;
        if(isEnabled) {
            btn.classList.remove('disabled');
        } else {
            btn.classList.add('disabled');
        }
    });
}

function showStatsMsg(value) {
    statsElem.textContent = `${value}`;
}

function getRandomInt(min, max) {
    return Math.floor(Math.random() * (max - min + 1)) + min;
}
