function mountMarioGame() {
const root = document.getElementById('mario-game');
if (!root || root.dataset.initialized === 'true') return;
const previousKeyDown = document.onkeydown;
const previousKeyUp = document.onkeyup;
const gamespace = root.querySelector('canvas');
if (!gamespace) return;
root.dataset.initialized = 'true';
const context = gamespace.getContext('2d');
let rafm;
let ei;
let cop;
let marp;
const viewportWidth = 430;
const viewportHeight = 844;
const cameraZoom = 0.88;
const cameraTranslateX = viewportWidth * (1 - cameraZoom) / 2;
const cameraTranslateY = viewportHeight * (1 - cameraZoom);
const visibleWorldRight = (viewportWidth - cameraTranslateX) / cameraZoom;
const fitViewport = () => {
    const rootBounds = root.getBoundingClientRect();
    const controls = root.querySelector('#mobile-controls');
    const controlsVisible = controls && getComputedStyle(controls).display !== 'none';
    const controlsTop = controlsVisible ? controls.getBoundingClientRect().top - rootBounds.top : root.clientHeight;
    const playfieldHeight = Math.max(0, controlsTop - (controlsVisible ? 12 : 0));
    const scale = Math.min(root.clientWidth / viewportWidth, playfieldHeight / viewportHeight);
    gamespace.width = viewportWidth;
    gamespace.height = viewportHeight;
    gamespace.style.width = `${viewportWidth * scale}px`;
    gamespace.style.height = `${viewportHeight * scale}px`;
    gamespace.style.top = `${playfieldHeight / 2}px`;
};
fitViewport();
const g = 0.5;
const eg = 0.25;
let booljump = true;
let ci;
let basepos;
const assetBase = root.dataset.assetBase;
const audio = new Audio(`${assetBase}/audio/mariotheme.mp3`);
const coinaudio = new Audio(`${assetBase}/audio/coin.mp3`);
const jumpSound = new Audio(`${assetBase}/audio/jump.mp3`);
const deathSound = new Audio(`${assetBase}/audio/super-mario-death-sound-sound-effect.mp3`);
let isplaying = 0;
let audbut = root.querySelector('#audio');
let gamePaused = false;
let gameRunning = true;
let gameEnded = false;

// Mobile controls
const btnLeft = root.querySelector('#btn-left');
const btnRight = root.querySelector('#btn-right');
const btnJump = root.querySelector('#btn-jump');

// Pause menu
const pauseMenu = root.querySelector('#pause-menu');
const resumeBtn = root.querySelector('#resume-btn');

// Elements
const finalScoreElement = root.querySelector('#final-score');
audbut.addEventListener('click', audioplay);

function audioplay() {
    if (isplaying == 0) {
        audio.play().catch(() => {});
        isplaying = 1;
        audbut.setAttribute('aria-label', root.dataset.audioOff);
        audbut.title = root.dataset.audioOff;
        audbut.setAttribute('aria-pressed', 'true');
    }
    else if (isplaying == 1) {
        audio.pause();
        isplaying = 0;
        audbut.setAttribute('aria-label', root.dataset.audioOn);
        audbut.title = root.dataset.audioOn;
        audbut.setAttribute('aria-pressed', 'false');
    }
}

// Window resize handling
const resizeHandler = () => {
    fitViewport();
};
window.addEventListener('resize', resizeHandler);

// Event listener for Enter key to restart game when game over
const restartOnEnter = (e) => {
    if (gameEnded && e.key === 'Enter') {
        location.reload();
    }
};
document.addEventListener('keydown', restartOnEnter);

class Character {
    constructor() {
        this.velocity = { x: 0, y: 0 };
        this.position = { x: 100, y: 700 };
        this.frame = { x: 0, start: 0, end: 1 };
        this.speed = 0;
        this.charimg = new Image();
        this.charimg.src = `${assetBase}/images/standright.png`;
    }
    removeduplicate() {
        this.speed++;
        if (this.speed % 30 == 0) {
            this.frame.x++;
        }
        if (this.frame.x > this.frame.end) {
            this.frame.x = this.frame.start;
        }
        this.position.x += this.velocity.x;
        this.position.y += this.velocity.y;
        if (this.position.y + this.velocity.y <= gamespace.height) {
            this.velocity.y += g;
        }
        else {
            this.velocity.y = 0;
        }
        context.drawImage(this.charimg, 35 * this.frame.x, 0, 35, 38, this.position.x, this.position.y, 60, 60);
    }
}
let object = new Character();
class Base {
    constructor({ x, y }, width, height) {
        this.position = {
            x, y
        }
        this.width = width;
        this.height = height;
    }
    draw() {
        context.fillRect(this.position.x, this.position.y, this.width, this.height);
        context.fillStyle = "#3c2317";
    }
}
class Coin {
    constructor({ x, y }) {
        this.position = {
            x, y
        }
        this.coinimg = new Image();
        this.coinimg.src = `${assetBase}/images/coin.png`;
    }
    draw() {
        context.drawImage(this.coinimg, 0, 0, 840, 316, this.position.x, this.position.y, 100, 40);
    }
}

class Enemy {
    constructor(x, y, leftBound, rightBound) {
        this.velocity = { x: 2, y: 0 };
        this.position = { x, y };
        this.leftBound = leftBound;
        this.rightBound = rightBound;
        this.enemimg = new Image();
        this.enemimg.src = `${assetBase}/images/enemy.png`;
    }
    draw() {
        context.drawImage(this.enemimg, 0, 0, 275, 220, this.position.x, this.position.y, 50, 50);
        this.position.x += this.velocity.x;

        if (this.position.x <= this.leftBound || this.position.x >= this.rightBound) {
            this.position.x = Math.max(this.leftBound, Math.min(this.position.x, this.rightBound));
            this.velocity.x *= -1;
        }
    }
}

let multibase = [new Base({ x: 0, y: 750 }, 1000, 80), new Base({ x: 1050, y: 675 }, 130, 20), new Base({ x: 1250, y: 575 }, 130, 20), new Base({ x: 1450, y: 750 }, 500, 80), new Base({ x: 2100, y: 675 }, 130, 20), new Base({ x: 2300, y: 720 }, 130, 20)
    , new Base({ x: 2550, y: 675 }, 500, 140), new Base({ x: 3200, y: 720 }, 130, 20), new Base({ x: 3400, y: 750 }, 800, 80), new Base({ x: 4250, y: 675 }, 130, 20), new Base({ x: 4200, y: 475 }, 130, 20), new Base({ x: 4450, y: 575 }, 130, 20),
new Base({ x: 4450, y: 375 }, 130, 20), new Base({ x: 4700, y: 650 }, 130, 20), new Base({ x: 4950, y: 750 }, 800, 80), new Base({ x: 5900, y: 650 }, 130, 20), new Base({ x: 6250, y: 750 }, 70, 80), new Base({ x: 6420, y: 650 }, 70, 20),
new Base({ x: 6650, y: 750 }, 400, 80), new Base({ x: 7200, y: 650 }, 130, 20), new Base({ x: 7450, y: 750 }, 500, 80), new Base({ x: 8100, y: 650 }, 130, 20), new Base({ x: 8430, y: 550 }, 130, 20), new Base({ x: 8700, y: 550 }, 130, 20),
new Base({ x: 8930, y: 450 }, 130, 20), new Base({ x: 9200, y: 650 }, 130, 20), new Base({ x: 9450, y: 750 }, 500, 80), new Base({ x: 10000, y: 650 }, 130, 20), new Base({ x: 10200, y: 550 }, 130, 20), new Base({ x: 10000, y: 450 }, 130, 20)
    , new Base({ x: 10400, y: 650 }, 130, 20), new Base({ x: 10400, y: 450 }, 130, 20), new Base({ x: 10600, y: 550 }, 130, 20), new Base({ x: 11050, y: 750 }, 500, 80), new Base({ x: 11650, y: 600 }, 130, 20), new Base({ x: 11900, y: 700 }, 130, 20),
new Base({ x: 12200, y: 750 }, 500, 80), new Base({ x: 12800, y: 600 }, 130, 20), new Base({ x: 13000, y: 750 }, 130, 20), new Base({ x: 13200, y: 600 }, 130, 20), new Base({ x: 13000, y: 500 }, 130, 20), new Base({ x: 13500, y: 700 }, 130, 20),
new Base({ x: 13800, y: 750 }, 500, 80), new Base({ x: 14600, y: 750 }, 600, 80)];

let coins = [new Coin({ x: 1105, y: 640 }), new Coin({ x: 1305, y: 540 }), new Coin({ x: 2155, y: 640 }), new Coin({ x: 2355, y: 685 }), new Coin({ x: 3255, y: 685 }), new Coin({ x: 4305, y: 640 }),
new Coin({ x: 4255, y: 440 }), new Coin({ x: 4505, y: 540 }), new Coin({ x: 4505, y: 340 }), new Coin({ x: 4755, y: 615 }), new Coin({ x: 5955, y: 615 }), new Coin({ x: 6440, y: 615 }), new Coin({ x: 7255, y: 615 }), new Coin({ x: 7505, y: 715 })
    , new Coin({ x: 8485, y: 515 }), new Coin({ x: 8755, y: 515 }), new Coin({ x: 8985, y: 415 }), new Coin({ x: 9255, y: 615 }), new Coin({ x: 10055, y: 615 }), new Coin({ x: 10255, y: 515 }), new Coin({ x: 10055, y: 415 }), new Coin({ x: 10455, y: 615 }),
new Coin({ x: 10455, y: 415 }), new Coin({ x: 10655, y: 515 }), new Coin({ x: 11705, y: 565 }), new Coin({ x: 11955, y: 665 }), new Coin({ x: 12855, y: 565 }), new Coin({ x: 13055, y: 715 }), new Coin({ x: 13255, y: 565 }), new Coin({ x: 13255, y: 565 }),
new Coin({ x: 13055, y: 465 }), new Coin({ x: 13255, y: 565 }), new Coin({ x: 13555, y: 665 }), new Coin({ x: 13855, y: 715 }), new Coin({ x: 13960, y: 715 })];

let enemies = []
function genenemy() {
    if (gamePaused || !gameRunning) return;

    const candidates = multibase.map((base) => {
        const left = Math.max(base.position.x, object.position.x + 120, visibleWorldRight + 75);
        const right = Math.min(base.position.x + base.width - 50, visibleWorldRight + 180);

        return { base, left, right };
    }).filter(({ right, left }) => right > left);

    if (candidates.length === 0) return;

    const { base, left, right } = candidates[Math.floor(Math.random() * candidates.length)];
    const x = left + Math.random() * (right - left);
    const patrolRadius = 35;
    const patrolLeft = Math.max(base.position.x, x - patrolRadius);
    const patrolRight = Math.min(base.position.x + base.width - 50, x + patrolRadius);

    enemies.push(new Enemy(x, base.position.y - 50, patrolLeft, patrolRight));
}
genenemy();
const enemyInterval = setInterval(genenemy, 5000);
let cameraOffset = 0;

function shiftWorld(distance) {
    multibase.forEach((base) => { base.position.x += distance; });
    coins.forEach((coin) => { if (coin) coin.position.x += distance; });
    enemies.forEach((enemy) => {
        if (!enemy) return;
        enemy.position.x += distance;
        enemy.leftBound += distance;
        enemy.rightBound += distance;
    });
}

const keys = {
    right: {
        pressed: false
    },
    left: {
        pressed: false
    },
    jump: {
        pressed: false
    }
}

// Toggle pause function
function togglePause() {
    gamePaused = !gamePaused;
    
    if (gamePaused) {
        pauseMenu.style.display = "flex";
        if (isplaying === 1) {
            audio.pause();
        }
    } else {
        pauseMenu.style.display = "none";
        if (isplaying === 1) {
            audio.play().catch(() => {});
        }
        requestAnimationFrame(Move);
    }
}

// Pause game with Escape key
const pauseOnEscape = (e) => {
    if (e.key === 'Escape' && gameRunning) {
        togglePause();
    }
};
document.addEventListener('keydown', pauseOnEscape);
const pauseWhenHidden = () => {
    if (document.hidden && gameRunning && !gamePaused) {
        togglePause();
    }
};
document.addEventListener('visibilitychange', pauseWhenHidden);

// Resume button click handler
resumeBtn.addEventListener('click', () => {
    if (gamePaused) {
        togglePause();
    }
});

function Move() {
    if (gamePaused) return;

    rafm = requestAnimationFrame(Move);
    const cameraCenter = viewportWidth / 2;

    if (keys.right.pressed) {
        if (cameraOffset > 0 || object.position.x >= cameraCenter) {
            object.position.x = cameraCenter;
            object.velocity.x = 0;
            cameraOffset += 5;
            shiftWorld(-5);
        } else {
            object.velocity.x = 5;
        }
    } else if (keys.left.pressed) {
        if (cameraOffset > 0) {
            object.position.x = cameraCenter;
            object.velocity.x = 0;
            cameraOffset = Math.max(0, cameraOffset - 5);
            shiftWorld(5);
        } else {
            object.velocity.x = object.position.x > 0 ? -5 : 0;
        }
    } else {
        object.velocity.x = 0;
    }

    context.setTransform(1, 0, 0, 1, 0, 0);
    context.clearRect(0, 0, gamespace.width, gamespace.height);
    context.setTransform(cameraZoom, 0, 0, cameraZoom, cameraTranslateX, cameraTranslateY);
    context.beginPath();
    object.removeduplicate();
    enemies.forEach((enem) => {
        try { enem.draw(); }
        catch (err) { ; }
    })
    multibase.forEach((base) => {
        base.draw();
    })
    coins.forEach((coin) => {
        try { coin.draw(); }
        catch (err) { ; }
    })
    multibase.forEach((base) => {

        if ((object.position.y > base.position.y && object.position.y < base.position.y + base.height) && object.position.x + 35 >= base.position.x && object.position.x + 30 <= base.position.x + base.width) {
            object.velocity.y = 1;
        }
        if (object.position.y + 50 <= base.position.y && object.position.y + 50 + object.velocity.y >= base.position.y && object.position.x + 35 >= base.position.x && object.position.x + 30 <= base.position.x + base.width) {
            object.velocity.y = 0;
            booljump = true;
        }

        try {
            enemies.forEach((enem) => {
                if (enem.position.y + 50 >= base.position.y && enem.position.y + 50 >= base.position.y && enem.position.x + 35 >= base.position.x && enem.position.x + 30 <= base.position.x + base.width) {
                    enem.velocity.y = 0;
                }
            })
        }

        catch (arr) { ; }

    })

    for (ci = 0; ci < coins.length; ci++) {
        try {
            cop = coins[ci].position
            marp = object.position
            if (marp.y < cop.y && marp.y + 60 > cop.y + 40 && ((marp.x + 50 > cop.x && marp.x < cop.x + 10) || (marp.x > cop.x && cop.x + 10 > marp.x))) {
                delete coins[ci]
                updatescore(50)
                coinaudio.currentTime=0;
                coinaudio.play();
            }
        }
        catch (err) { ; }
    }

    for (ei = 0; ei < enemies.length; ei++) {
        try {
            if (((object.position.x + 50 > enemies[ei].position.x && object.position.x < enemies[ei].position.x) || (object.position.x > enemies[ei].position.x && enemies[ei].position.x + 35 > object.position.x)) && object.position.y < enemies[ei].position.y && enemies[ei].position.y < object.position.y + 50) {
                if (object.velocity.y <= 0 || enemies[ei].velocity.y != 0) {
                    restart();
                }
                else {
                    updatescore(100);
                }
                delete enemies[ei];
            }
        }
        catch (err) { ; }

    }

    if (object.position.y >= gamespace.height) {
        restart();
    }
    function restart() {
        cancelAnimationFrame(rafm)
        object = new Character();
        multibase = [new Base({ x: 0, y: 750 }, 1000, 80), new Base({ x: 1050, y: 675 }, 130, 20), new Base({ x: 1250, y: 575 }, 130, 20), new Base({ x: 1450, y: 750 }, 500, 80), new Base({ x: 2100, y: 675 }, 130, 20), new Base({ x: 2300, y: 720 }, 130, 20)
            , new Base({ x: 2550, y: 675 }, 500, 140), new Base({ x: 3200, y: 720 }, 130, 20), new Base({ x: 3400, y: 750 }, 800, 80), new Base({ x: 4250, y: 675 }, 130, 20), new Base({ x: 4200, y: 475 }, 130, 20), new Base({ x: 4450, y: 575 }, 130, 20),
        new Base({ x: 4450, y: 375 }, 130, 20), new Base({ x: 4700, y: 650 }, 130, 20), new Base({ x: 4950, y: 750 }, 800, 80), new Base({ x: 5900, y: 650 }, 130, 20), new Base({ x: 6250, y: 750 }, 70, 80), new Base({ x: 6420, y: 650 }, 70, 20),
        new Base({ x: 6650, y: 750 }, 400, 80), new Base({ x: 7200, y: 650 }, 130, 20), new Base({ x: 7450, y: 750 }, 500, 80), new Base({ x: 8100, y: 650 }, 130, 20), new Base({ x: 8430, y: 550 }, 130, 20), new Base({ x: 8700, y: 550 }, 130, 20),
        new Base({ x: 8930, y: 450 }, 130, 20), new Base({ x: 9200, y: 650 }, 130, 20), new Base({ x: 9450, y: 750 }, 500, 80), new Base({ x: 10000, y: 650 }, 130, 20), new Base({ x: 10200, y: 550 }, 130, 20), new Base({ x: 10000, y: 450 }, 130, 20)
            , new Base({ x: 10400, y: 650 }, 130, 20), new Base({ x: 10400, y: 450 }, 130, 20), new Base({ x: 10600, y: 550 }, 130, 20), new Base({ x: 11050, y: 750 }, 500, 80), new Base({ x: 11650, y: 600 }, 130, 20), new Base({ x: 11900, y: 700 }, 130, 20),
        new Base({ x: 12200, y: 750 }, 500, 80), new Base({ x: 12800, y: 600 }, 130, 20), new Base({ x: 13000, y: 750 }, 130, 20), new Base({ x: 13200, y: 600 }, 130, 20), new Base({ x: 13000, y: 500 }, 130, 20), new Base({ x: 13500, y: 700 }, 130, 20),
        new Base({ x: 13800, y: 750 }, 500, 80), new Base({ x: 14600, y: 750 }, 600, 80)];

        coins = [new Coin({ x: 1105, y: 640 }), new Coin({ x: 1305, y: 540 }), new Coin({ x: 2155, y: 640 }), new Coin({ x: 2355, y: 685 }), new Coin({ x: 3255, y: 685 }), new Coin({ x: 4305, y: 640 }),
        new Coin({ x: 4255, y: 440 }), new Coin({ x: 4505, y: 540 }), new Coin({ x: 4505, y: 340 }), new Coin({ x: 4755, y: 615 }), new Coin({ x: 5955, y: 615 }), new Coin({ x: 6440, y: 615 }), new Coin({ x: 7255, y: 615 }), new Coin({ x: 7505, y: 715 })
            , new Coin({ x: 8485, y: 515 }), new Coin({ x: 8755, y: 515 }), new Coin({ x: 8985, y: 415 }), new Coin({ x: 9255, y: 615 }), new Coin({ x: 10055, y: 615 }), new Coin({ x: 10255, y: 515 }), new Coin({ x: 10055, y: 415 }), new Coin({ x: 10455, y: 615 }),
        new Coin({ x: 10455, y: 415 }), new Coin({ x: 10655, y: 515 }), new Coin({ x: 11705, y: 565 }), new Coin({ x: 11955, y: 665 }), new Coin({ x: 12855, y: 565 }), new Coin({ x: 13055, y: 715 }), new Coin({ x: 13255, y: 565 }), new Coin({ x: 13255, y: 565 }),
        new Coin({ x: 13055, y: 465 }), new Coin({ x: 13255, y: 565 }), new Coin({ x: 13555, y: 665 }), new Coin({ x: 13855, y: 715 }), new Coin({ x: 13960, y: 715 })];

        enemies = []
        cameraOffset = 0;
        boolrightrun = true;
        boolleftrun = true;
        if (gameRunning) {
            Move();
            updatelives();
        }
    }

}
Move();

let boolrightrun = true;
let boolleftrun = true;
document.onkeydown = (e) => {
    if (gamePaused) return;

    e = e || window.event;
    const isJumpKey = e.key === 'ArrowUp' || e.code === 'KeyW';
    const isLeftKey = e.key === 'ArrowLeft' || e.code === 'KeyA';
    const isRightKey = e.key === 'ArrowRight' || e.code === 'KeyD';

    if (isJumpKey) {
        e.preventDefault();
        if (booljump) {
            object.velocity.y = -15;
            booljump = false;
            jumpSound.currentTime = 0;
            jumpSound.play();
        }
    } else if (isLeftKey) {
        e.preventDefault();
        if (boolleftrun) {
            object.frame = { x: 0, start: 0, end: 3 }
            boolleftrun = false;
        }
        object.charimg.src = `${assetBase}/images/runleft.png`;
        keys.left.pressed = true;

    } else if (isRightKey) {
        e.preventDefault();
        object.charimg.src = `${assetBase}/images/runright.png`;
        if (boolrightrun) {
            object.frame = { x: 0, start: 0, end: 3 }
            boolrightrun = false
        }
        keys.right.pressed = true;
    }
}

document.onkeyup = (e) => {
    if (gamePaused) return;

    e = e || window.event;
    const isJumpKey = e.key === 'ArrowUp' || e.code === 'KeyW';
    const isLeftKey = e.key === 'ArrowLeft' || e.code === 'KeyA';
    const isRightKey = e.key === 'ArrowRight' || e.code === 'KeyD';

    if (isJumpKey) {
        object.velocity.y = 0;
    } else if (isLeftKey) {
        object.velocity.x = 0;
        object.charimg.src = `${assetBase}/images/standleft.png`;
        object.frame = { x: 0, start: 0, end: 1 }
        boolleftrun = true;
        keys.left.pressed = false;
    } else if (isRightKey) {
        object.velocity.x = 0;
        object.charimg.src = `${assetBase}/images/standright.png`;
        object.frame = { x: 0, start: 0, end: 1 }
        boolrightrun = true;
        keys.right.pressed = false;
    }
}

// Mobile controls event handlers
// Touch start events
btnLeft.addEventListener('touchstart', () => {
    if (gamePaused) return;
    
    if (boolleftrun) {
        object.frame = { x: 0, start: 0, end: 3 }
        boolleftrun = false;
    }
    object.charimg.src = `${assetBase}/images/runleft.png`;
    keys.left.pressed = true;
});

btnRight.addEventListener('touchstart', () => {
    if (gamePaused) return;
    
    object.charimg.src = `${assetBase}/images/runright.png`;
    if (boolrightrun) {
        object.frame = { x: 0, start: 0, end: 3 }
        boolrightrun = false
    }
    keys.right.pressed = true;
});

btnJump.addEventListener('touchstart', () => {
    if (gamePaused) return;
    
    if (booljump) {
        object.velocity.y = -15;
        booljump = false;
        jumpSound.currentTime = 0;
        jumpSound.play();
    }
});

// Touch end events
btnLeft.addEventListener('touchend', () => {
    if (gamePaused) return;
    
    object.velocity.x = 0;
    object.charimg.src = `${assetBase}/images/standleft.png`;
    object.frame = { x: 0, start: 0, end: 1 }
    boolleftrun = true;
    keys.left.pressed = false;
});

btnRight.addEventListener('touchend', () => {
    if (gamePaused) return;
    
    object.velocity.x = 0;
    object.charimg.src = `${assetBase}/images/standright.png`;
    object.frame = { x: 0, start: 0, end: 1 }
    boolrightrun = true;
    keys.right.pressed = false;
});

// Touch support for mouse events as well
btnLeft.addEventListener('mousedown', () => {
    if (gamePaused) return;
    
    if (boolleftrun) {
        object.frame = { x: 0, start: 0, end: 3 }
        boolleftrun = false;
    }
    object.charimg.src = `${assetBase}/images/runleft.png`;
    keys.left.pressed = true;
});

btnRight.addEventListener('mousedown', () => {
    if (gamePaused) return;
    
    object.charimg.src = `${assetBase}/images/runright.png`;
    if (boolrightrun) {
        object.frame = { x: 0, start: 0, end: 3 }
        boolrightrun = false
    }
    keys.right.pressed = true;
});

btnJump.addEventListener('mousedown', () => {
    if (gamePaused) return;
    
    if (booljump) {
        object.velocity.y = -15;
        booljump = false;
        jumpSound.currentTime = 0;
        jumpSound.play();
    }
});

btnLeft.addEventListener('mouseup', () => {
    if (gamePaused) return;
    
    object.velocity.x = 0;
    object.charimg.src = `${assetBase}/images/standleft.png`;
    object.frame = { x: 0, start: 0, end: 1 }
    boolleftrun = true;
    keys.left.pressed = false;
});

btnRight.addEventListener('mouseup', () => {
    if (gamePaused) return;
    
    object.velocity.x = 0;
    object.charimg.src = `${assetBase}/images/standright.png`;
    object.frame = { x: 0, start: 0, end: 1 }
    boolrightrun = true;
    keys.right.pressed = false;
});

let lives = root.querySelector('#nofl');
let initlives = 3;
lives.innerText = root.dataset.livesPrefix + initlives;
function updatelives() {
    initlives--;
    if (initlives < 1) {
        gameover()
    }
    lives.innerText = root.dataset.livesPrefix + initlives;
}

let score = root.querySelector('#score');
let scoreValue = root.querySelector('#score-value');
let initscore = 0;
scoreValue.innerText = initscore;
function updatescore(n) {
    initscore += n;
    scoreValue.innerText = initscore;
    score.setAttribute('aria-label', `${root.dataset.scoreLabel} ${initscore}`);
}

function gameover() {
    gameRunning = false;
    gameEnded = true;
    cancelAnimationFrame(rafm);
    deathSound.play(); // Play death sound when game ends
    var gameover = setTimeout(() => gameoverscreen(gameover), 1000);
}

function gameoverscreen(gameover) {
    finalScoreElement.innerText = root.dataset.scoreLabel + ' ' + initscore;
    root.querySelector('#gameover').style.display = "flex";
    if (root.dataset.scoreSubmitted !== 'true') {
        root.dataset.scoreSubmitted = 'true';
        const componentId = root.getAttribute('wire:id');
        if (componentId && window.Livewire) window.Livewire.find(componentId)?.call('saveScore', initscore);
    }
    clearTimeout(gameover);
    audio.pause();
}

const cleanup = () => {
    cancelAnimationFrame(rafm);
    clearInterval(enemyInterval);
    audio.pause();
    coinaudio.pause();
    jumpSound.pause();
    deathSound.pause();
    document.removeEventListener('keydown', restartOnEnter);
    document.removeEventListener('keydown', pauseOnEscape);
    document.removeEventListener('visibilitychange', pauseWhenHidden);
    window.removeEventListener('resize', resizeHandler);
    audbut.removeEventListener('click', audioplay);
    document.onkeydown = previousKeyDown;
    document.onkeyup = previousKeyUp;
    delete window.__marioGameCleanup;
};
window.__marioGameCleanup = cleanup;
root.querySelector('#main-menu-btn').addEventListener('click', () => window.location.assign(root.dataset.menuUrl));
}

window.mountMarioGame = mountMarioGame;
document.addEventListener('livewire:navigated', mountMarioGame);
document.addEventListener('livewire:navigating', () => window.__marioGameCleanup?.());
document.addEventListener('mario-game-started', () => window.setTimeout(mountMarioGame, 0));
