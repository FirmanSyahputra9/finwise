<style>
.game-loader-1-progress {
    position: relative;
    width: min(60%, 240px);
    height: 20px;
    overflow: hidden;
    border: 2px solid color-mix(in srgb, var(--color-main) 35%, var(--color-mint));
    border-radius: 6px;
    outline: 1.5px solid color-mix(in srgb, var(--color-main) 42%, var(--color-ink));
    background: var(--color-mint);
    box-shadow: inset 0.2rem 0.2rem 0.5rem color-mix(in srgb, var(--color-ink) 18%, var(--color-mint)), inset -0.2rem -0.2rem 0.5rem color-mix(in srgb, var(--color-main) 22%, var(--color-mint));
    animation: game-loader-1-outline 3.2s ease forwards;
}
.game-loader-1-bar {
    position: absolute;
    inset: 0;
    transform: scaleX(0);
    transform-origin: left center;
    background: linear-gradient(90deg, var(--color-main), color-mix(in srgb, var(--color-main) 52%, var(--color-ink)));
    transition: transform .35s ease-out;
}
@keyframes game-loader-1-outline {
    0%, 100% { outline-color: color-mix(in srgb, var(--color-main) 42%, var(--color-ink)); }
    50% { outline-color: var(--color-main); }
}
</style>

<div class="game-loader-1-progress" role="presentation" aria-hidden="true">
    <div class="game-loader-1-bar"></div>
</div>
