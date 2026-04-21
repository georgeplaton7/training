
let startBtn = document.getElementById('startBtn');
let stats = document.getElementById('stats');

let colors = ["red", "green", "blue", "yellow"];
let sequence = [];
let mySequence = [];
let panels = {};
let velocity = 1000;
let score = 0;

startBtn.addEventListener('click', startGame)

setupGame();

function setupGame() {
    document.querySelectorAll('.panel').forEach(panel => {
        panel.addEventListener('click', (event) => {
            event.preventDefault();
            panelClicked(event.currentTarget)
        })
        panels[panel.dataset.id] = panel;
    })
}

async function startGame() {
    toggleCardsAvailability();
    startBtn.style.display = 'none';
    playRound();
}

async function playRound() {
    toggleCardsAvailability();
    const nextCard = getRandomInt(0, 3);
    sequence.push(nextCard);
    console.log("play round. New sequence", sequence);
    console.log("next card", nextCard);
    // go through all cards and flash them one by one.
    for(let card of sequence) {
        await flashCard(card);
    }
    toggleCardsAvailability();
    mySequence = [...sequence]; // my sequence to guess
}

function showStats(text){
    stats.textContent = text;
}

function panelClicked(panel) {
    if (panel.classList.contains('disabled')) return;
    const crtElement = mySequence.shift();
    console.log(`check`, panel.dataset.id, crtElement);
    if(Number(panel.dataset.id) === Number(crtElement)) {
        // correct
        console.log("Correct! keep going on");
        if(mySequence.length === 0) {
            score++;
            showStats("Your score:" + score);
            playRound();
        }
    } else {
        alert("Game over! Your score:" + score);
        startBtn.style.display = 'block';
        toggleCardsAvailability();
    }
}

function getRandomInt(min, max) {
    return Math.floor(Math.random() * (max - min + 1) + min);
}

async function flashCard(cardId) {
    return new Promise(resolve => {
        setTimeout(() => {
            const card = panels[cardId];
            console.log("Flash Card", card.dataset.id);
            if (card) {
                card.classList.add('active');
            }
            setTimeout(() => {
                card.classList.remove('active');
                resolve(true);
            }, 200);
        }, velocity)
    });
}

function toggleCardsAvailability() {
    document.querySelectorAll('.panel').forEach(panel => {
        panel.classList.toggle('disabled');
    });
}