<style>
.game-loader-2-orbit {
    position: relative;
    width: 96px;
    height: 96px;
    border-radius: 50%;
    background: conic-gradient(from 35deg, var(--color-main), color-mix(in srgb, var(--color-main) 48%, var(--color-ink)), var(--color-main));
    animation: game-loader-2-rotate 1.2s linear infinite;
}
.game-loader-2-orbit span {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    background: conic-gradient(from 35deg, var(--color-main), color-mix(in srgb, var(--color-main) 48%, var(--color-ink)), var(--color-main));
}
.game-loader-2-orbit span:nth-child(1) { filter: blur(5px); }
.game-loader-2-orbit span:nth-child(2) { filter: blur(10px); }
.game-loader-2-orbit span:nth-child(3) { filter: blur(25px); }
.game-loader-2-orbit span:nth-child(4) { filter: blur(50px); }
.game-loader-2-orbit::after {
    position: absolute;
    inset: 10px;
    border: 5px solid var(--color-mint);
    border-radius: 50%;
    background: var(--color-mint);
    content: "";
}
@keyframes game-loader-2-rotate {
    to { transform: rotate(360deg); }
}
</style>

<div class="game-loader-2-orbit" aria-hidden="true">
    <span></span><span></span><span></span><span></span>
</div>
