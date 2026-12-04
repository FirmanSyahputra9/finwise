<style>
.game-loader-3-progress {
    position: relative;
    width: min(60%, 240px);
    height: 20px;
    overflow: hidden;
    border: 2px solid transparent;
    border-radius: 6px;
    outline: 1.5px solid #6a6a6b;
    background: #fff;
    box-shadow: inset 0.2rem 0.2rem 0.5rem #b8b8b9, inset -0.2rem -0.2rem 0.5rem #7c7c7c7c;
    animation: game-loader-3-outline 4s ease infinite;
}
.game-loader-3-bar {
    position: absolute;
    inset: 0;
    transform: scaleX(0);
    transform-origin: left center;
    background: linear-gradient(90deg, #3f5efb, #fc466b);
    animation: game-loader-3-progress 3.2s ease-in-out infinite;
}
.game-loader-3-bar::after {
    position: absolute;
    inset: 0;
    background-image: linear-gradient(45deg, #ffffff55 25%, transparent 25%, transparent 50%, #ffffff55 50%, #ffffff55 75%, transparent 75%);
    background-size: 1.25rem 1.25rem;
    content: "";
    animation: game-loader-3-stripes 1s linear infinite;
}
@keyframes game-loader-3-outline {
    0%, 100% { outline-color: #6a6a6b; }
    50% { outline-color: #fac826; }
}
@keyframes game-loader-3-progress {
    0% { transform: scaleX(0); }
    90%, 100% { transform: scaleX(1); }
}
@keyframes game-loader-3-stripes {
    to { background-position: 1.25rem 0; }
}
</style>

<div class="game-loader-3-progress" role="presentation" aria-hidden="true">
    <div class="game-loader-3-bar"></div>
</div>
