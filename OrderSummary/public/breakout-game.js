/**
 * Breakout Easter Egg Game for Order Summary
 * Triggered by Konami Code or triple-clicking the page title
 */

(function() {
    'use strict';

    // Game state
    const game = {
        active: false,
        canvas: null,
        ctx: null,
        paddle: {
            width: 120,
            height: 15,
            x: 0,
            y: 0,
            speed: 8
        },
        ball: {
            x: 0,
            y: 0,
            dx: 4,
            dy: -4,
            radius: 8,
            speed: 4
        },
        bricks: [],
        score: 0,
        particles: [],
        combo: 0,
        highScore: 0,
        mouseX: 0,
        animationId: null
    };

    // Konami code sequence
    const konamiCode = ['ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 'b', 'a'];
    let konamiIndex = 0;

    // Triple-click detection
    let clickCount = 0;
    let clickTimer = null;

    // Load high score from localStorage
    function loadHighScore() {
        const stored = localStorage.getItem('orderSummaryBreakoutHighScore');
        game.highScore = stored ? parseInt(stored, 10) : 0;
    }

    // Save high score to localStorage
    function saveHighScore() {
        if (game.score > game.highScore) {
            game.highScore = game.score;
            localStorage.setItem('orderSummaryBreakoutHighScore', game.highScore);
        }
    }

    // Initialize game
    function initGame() {
        if (game.active) return;

        loadHighScore();

        // Create game overlay
        const overlay = document.createElement('div');
        overlay.id = 'breakout-overlay';
        overlay.innerHTML = `
            <div class="breakout-container">
                <div class="breakout-header">
                    <div class="breakout-score">
                        <div>Score: <span id="breakout-score-value">0</span></div>
                        <div>High Score: <span id="breakout-highscore-value">${game.highScore}</span></div>
                        <div class="combo-display" id="combo-display">Combo: x1</div>
                    </div>
                    <button class="breakout-close" onclick="window.breakoutGame.endGame()">&times;</button>
                </div>
                <canvas id="breakout-canvas"></canvas>
                <div class="breakout-instructions">
                    Move mouse to control paddle • Break all the metrics! • Press ESC to exit
                </div>
            </div>
        `;
        document.body.appendChild(overlay);

        // Setup canvas
        game.canvas = document.getElementById('breakout-canvas');
        game.ctx = game.canvas.getContext('2d');

        // Set canvas size
        const container = document.querySelector('.breakout-container');
        game.canvas.width = Math.min(800, window.innerWidth - 40);
        game.canvas.height = 600;

        // Initialize game objects
        initPaddle();
        initBall();
        initBricks();

        // Setup event listeners
        document.addEventListener('mousemove', handleMouseMove);
        document.addEventListener('keydown', handleEscKey);

        game.active = true;

        // Start game loop
        gameLoop();
    }

    // Initialize paddle
    function initPaddle() {
        game.paddle.x = (game.canvas.width - game.paddle.width) / 2;
        game.paddle.y = game.canvas.height - 40;
    }

    // Initialize ball
    function initBall() {
        game.ball.x = game.canvas.width / 2;
        game.ball.y = game.canvas.height - 60;
        const angle = (Math.random() * 60 - 30) * (Math.PI / 180); // -30 to 30 degrees
        game.ball.dx = game.ball.speed * Math.sin(angle);
        game.ball.dy = -game.ball.speed * Math.cos(angle);
    }

    // Initialize bricks from metric cards
    function initBricks() {
        game.bricks = [];
        const metricCards = document.querySelectorAll('.metric-card-compact');

        if (metricCards.length === 0) {
            // Fallback: create default bricks if no metric cards found
            createDefaultBricks();
            return;
        }

        // Create bricks in a grid layout
        const cols = Math.min(4, metricCards.length);
        const rows = Math.ceil(metricCards.length / cols);
        const brickWidth = (game.canvas.width - 100) / cols;
        const brickHeight = 40;
        const padding = 10;
        const offsetX = 50;
        const offsetY = 50;

        metricCards.forEach((card, index) => {
            const col = index % cols;
            const row = Math.floor(index / cols);

            // Extract metric info from card
            const labelEl = card.querySelector('.metric-label');
            const valueEl = card.querySelector('.metric-value');
            const iconEl = card.querySelector('i');

            const label = labelEl ? labelEl.textContent.trim() : `Metric ${index + 1}`;
            const value = valueEl ? valueEl.textContent.trim() : '0';

            // Get color from icon or use default
            let color = getComputedStyle(iconEl).color;
            if (!color || color === 'rgb(0, 0, 0)') {
                const colors = ['#667eea', '#764ba2', '#f093fb', '#4facfe', '#43e97b', '#fa709a'];
                color = colors[index % colors.length];
            }

            game.bricks.push({
                x: offsetX + col * (brickWidth + padding),
                y: offsetY + row * (brickHeight + padding),
                width: brickWidth - padding,
                height: brickHeight,
                color: color,
                label: label,
                value: value,
                visible: true,
                hits: 0,
                maxHits: 1
            });
        });
    }

    // Create default bricks if no metric cards found
    function createDefaultBricks() {
        const cols = 4;
        const rows = 3;
        const brickWidth = (game.canvas.width - 100) / cols;
        const brickHeight = 40;
        const padding = 10;
        const offsetX = 50;
        const offsetY = 50;
        const colors = ['#667eea', '#764ba2', '#f093fb', '#4facfe', '#43e97b', '#fa709a'];

        for (let row = 0; row < rows; row++) {
            for (let col = 0; col < cols; col++) {
                game.bricks.push({
                    x: offsetX + col * (brickWidth + padding),
                    y: offsetY + row * (brickHeight + padding),
                    width: brickWidth - padding,
                    height: brickHeight,
                    color: colors[(row * cols + col) % colors.length],
                    label: `Brick ${row * cols + col + 1}`,
                    visible: true,
                    hits: 0,
                    maxHits: 1
                });
            }
        }
    }

    // Handle mouse movement
    function handleMouseMove(e) {
        if (!game.active) return;
        const rect = game.canvas.getBoundingClientRect();
        game.mouseX = e.clientX - rect.left;

        // Update paddle position
        game.paddle.x = game.mouseX - game.paddle.width / 2;

        // Keep paddle within bounds
        if (game.paddle.x < 0) game.paddle.x = 0;
        if (game.paddle.x + game.paddle.width > game.canvas.width) {
            game.paddle.x = game.canvas.width - game.paddle.width;
        }
    }

    // Handle ESC key
    function handleEscKey(e) {
        if (e.key === 'Escape' && game.active) {
            endGame();
        }
    }

    // Game loop
    function gameLoop() {
        if (!game.active) return;

        // Clear canvas
        game.ctx.clearRect(0, 0, game.canvas.width, game.canvas.height);

        // Update and draw game objects
        updateBall();
        updateParticles();
        drawBricks();
        drawPaddle();
        drawBall();
        drawParticles();

        // Check win condition
        if (game.bricks.every(brick => !brick.visible)) {
            winGame();
            return;
        }

        game.animationId = requestAnimationFrame(gameLoop);
    }

    // Update ball position and handle collisions
    function updateBall() {
        game.ball.x += game.ball.dx;
        game.ball.y += game.ball.dy;

        // Wall collisions
        if (game.ball.x + game.ball.radius > game.canvas.width || game.ball.x - game.ball.radius < 0) {
            game.ball.dx = -game.ball.dx;
        }
        if (game.ball.y - game.ball.radius < 0) {
            game.ball.dy = -game.ball.dy;
        }

        // Paddle collision
        if (game.ball.y + game.ball.radius > game.paddle.y &&
            game.ball.y - game.ball.radius < game.paddle.y + game.paddle.height &&
            game.ball.x > game.paddle.x &&
            game.ball.x < game.paddle.x + game.paddle.width) {

            // Calculate bounce angle based on where ball hits paddle
            const hitPos = (game.ball.x - game.paddle.x) / game.paddle.width;
            const angle = (hitPos - 0.5) * (Math.PI / 3); // -60 to 60 degrees

            const speed = Math.sqrt(game.ball.dx * game.ball.dx + game.ball.dy * game.ball.dy);
            game.ball.dx = speed * Math.sin(angle);
            game.ball.dy = -Math.abs(speed * Math.cos(angle)); // Always bounce up

            game.ball.y = game.paddle.y - game.ball.radius;
        }

        // Bottom collision (lose)
        if (game.ball.y + game.ball.radius > game.canvas.height) {
            loseLife();
        }

        // Brick collisions
        checkBrickCollisions();
    }

    // Check brick collisions
    function checkBrickCollisions() {
        game.bricks.forEach(brick => {
            if (!brick.visible) return;

            if (game.ball.x + game.ball.radius > brick.x &&
                game.ball.x - game.ball.radius < brick.x + brick.width &&
                game.ball.y + game.ball.radius > brick.y &&
                game.ball.y - game.ball.radius < brick.y + brick.height) {

                // Determine collision side
                const ballCenterX = game.ball.x;
                const ballCenterY = game.ball.y;
                const brickCenterX = brick.x + brick.width / 2;
                const brickCenterY = brick.y + brick.height / 2;

                const dx = ballCenterX - brickCenterX;
                const dy = ballCenterY - brickCenterY;

                if (Math.abs(dx / brick.width) > Math.abs(dy / brick.height)) {
                    game.ball.dx = -game.ball.dx;
                } else {
                    game.ball.dy = -game.ball.dy;
                }

                // Hit brick
                brick.hits++;
                if (brick.hits >= brick.maxHits) {
                    brick.visible = false;
                    game.combo++;
                    const points = 10 * game.combo;
                    game.score += points;
                    updateScore();
                    createParticles(brick.x + brick.width / 2, brick.y + brick.height / 2, brick.color);
                    updateCombo();
                } else {
                    game.combo = 0;
                    updateCombo();
                }
            }
        });
    }

    // Create particle effect
    function createParticles(x, y, color) {
        const particleCount = 15;
        for (let i = 0; i < particleCount; i++) {
            const angle = (Math.PI * 2 * i) / particleCount;
            const speed = 2 + Math.random() * 3;
            game.particles.push({
                x: x,
                y: y,
                vx: Math.cos(angle) * speed,
                vy: Math.sin(angle) * speed,
                life: 1.0,
                color: color,
                size: 3 + Math.random() * 3
            });
        }
    }

    // Update particles
    function updateParticles() {
        game.particles = game.particles.filter(particle => {
            particle.x += particle.vx;
            particle.y += particle.vy;
            particle.vy += 0.2; // Gravity
            particle.life -= 0.02;
            return particle.life > 0;
        });
    }

    // Draw functions
    function drawPaddle() {
        game.ctx.fillStyle = '#667eea';
        game.ctx.shadowColor = '#667eea';
        game.ctx.shadowBlur = 10;

        // Draw rounded paddle
        roundRect(game.ctx, game.paddle.x, game.paddle.y, game.paddle.width, game.paddle.height, 8);
        game.ctx.fill();

        game.ctx.shadowBlur = 0;
    }

    function drawBall() {
        game.ctx.fillStyle = '#fff';
        game.ctx.shadowColor = '#fff';
        game.ctx.shadowBlur = 15;

        game.ctx.beginPath();
        game.ctx.arc(game.ball.x, game.ball.y, game.ball.radius, 0, Math.PI * 2);
        game.ctx.fill();

        game.ctx.shadowBlur = 0;
    }

    function drawBricks() {
        game.bricks.forEach(brick => {
            if (!brick.visible) return;

            game.ctx.fillStyle = brick.color;
            game.ctx.shadowColor = brick.color;
            game.ctx.shadowBlur = 5;

            roundRect(game.ctx, brick.x, brick.y, brick.width, brick.height, 5);
            game.ctx.fill();

            game.ctx.shadowBlur = 0;

            // Draw label
            game.ctx.fillStyle = '#fff';
            game.ctx.font = 'bold 11px Arial';
            game.ctx.textAlign = 'center';
            game.ctx.textBaseline = 'middle';

            // Truncate label if too long
            let label = brick.label;
            if (label.length > 20) {
                label = label.substring(0, 18) + '...';
            }

            game.ctx.fillText(label, brick.x + brick.width / 2, brick.y + brick.height / 2);
        });
    }

    function drawParticles() {
        game.particles.forEach(particle => {
            game.ctx.globalAlpha = particle.life;
            game.ctx.fillStyle = particle.color;
            game.ctx.beginPath();
            game.ctx.arc(particle.x, particle.y, particle.size, 0, Math.PI * 2);
            game.ctx.fill();
        });
        game.ctx.globalAlpha = 1.0;
    }

    // Helper function to draw rounded rectangle
    function roundRect(ctx, x, y, width, height, radius) {
        ctx.beginPath();
        ctx.moveTo(x + radius, y);
        ctx.lineTo(x + width - radius, y);
        ctx.quadraticCurveTo(x + width, y, x + width, y + radius);
        ctx.lineTo(x + width, y + height - radius);
        ctx.quadraticCurveTo(x + width, y + height, x + width - radius, y + height);
        ctx.lineTo(x + radius, y + height);
        ctx.quadraticCurveTo(x, y + height, x, y + height - radius);
        ctx.lineTo(x, y + radius);
        ctx.quadraticCurveTo(x, y, x + radius, y);
        ctx.closePath();
    }

    // Update score display
    function updateScore() {
        const scoreEl = document.getElementById('breakout-score-value');
        const highScoreEl = document.getElementById('breakout-highscore-value');
        if (scoreEl) scoreEl.textContent = game.score;
        if (game.score > game.highScore) {
            game.highScore = game.score;
            if (highScoreEl) highScoreEl.textContent = game.highScore;
        }
    }

    // Update combo display
    function updateCombo() {
        const comboEl = document.getElementById('combo-display');
        if (comboEl) {
            comboEl.textContent = `Combo: x${game.combo}`;
            if (game.combo > 1) {
                comboEl.classList.add('active');
            } else {
                comboEl.classList.remove('active');
            }
        }
    }

    // Lose life
    function loseLife() {
        game.combo = 0;
        updateCombo();

        // Show game over message
        const overlay = document.getElementById('breakout-overlay');
        const gameOverDiv = document.createElement('div');
        gameOverDiv.className = 'breakout-game-over';
        gameOverDiv.innerHTML = `
            <h2>Game Over!</h2>
            <p>Final Score: ${game.score}</p>
            ${game.score === game.highScore && game.score > 0 ? '<p class="new-high-score">New High Score!</p>' : ''}
            <button onclick="window.breakoutGame.endGame()">Close</button>
        `;
        overlay.appendChild(gameOverDiv);

        saveHighScore();
        game.active = false;
        cancelAnimationFrame(game.animationId);
    }

    // Win game
    function winGame() {
        const overlay = document.getElementById('breakout-overlay');
        const winDiv = document.createElement('div');
        winDiv.className = 'breakout-game-over win';
        winDiv.innerHTML = `
            <h2>🎉 You Win! 🎉</h2>
            <p>Final Score: ${game.score}</p>
            ${game.score === game.highScore ? '<p class="new-high-score">New High Score!</p>' : ''}
            <button onclick="window.breakoutGame.endGame()">Close</button>
        `;
        overlay.appendChild(winDiv);

        saveHighScore();
        game.active = false;
        cancelAnimationFrame(game.animationId);
    }

    // End game
    function endGame() {
        game.active = false;
        if (game.animationId) {
            cancelAnimationFrame(game.animationId);
        }

        document.removeEventListener('mousemove', handleMouseMove);
        document.removeEventListener('keydown', handleEscKey);

        const overlay = document.getElementById('breakout-overlay');
        if (overlay) {
            overlay.remove();
        }

        saveHighScore();

        // Reset game state
        game.score = 0;
        game.combo = 0;
        game.particles = [];
        game.bricks = [];
    }

    // Konami code detection
    document.addEventListener('keydown', function(e) {
        if (game.active) return;

        if (e.key === konamiCode[konamiIndex]) {
            konamiIndex++;
            if (konamiIndex === konamiCode.length) {
                konamiIndex = 0;
                initGame();
            }
        } else {
            konamiIndex = 0;
        }
    });

    // Triple-click detection on page title
    document.addEventListener('DOMContentLoaded', function() {
        const titleElements = document.querySelectorAll('h1, .page-header-enhanced h1, .order-title-section h1');

        titleElements.forEach(title => {
            title.addEventListener('click', function(e) {
                if (game.active) return;

                clickCount++;

                if (clickTimer) {
                    clearTimeout(clickTimer);
                }

                clickTimer = setTimeout(() => {
                    clickCount = 0;
                }, 500);

                if (clickCount === 3) {
                    clickCount = 0;
                    clearTimeout(clickTimer);
                    initGame();
                }
            });
        });
    });

    // Expose endGame function globally
    window.breakoutGame = {
        endGame: endGame,
        startGame: initGame
    };

})();
