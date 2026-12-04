<style>
.game-loader-2-orbit {
    position: relative;
    width: 96px;
    height: 96px;
    border-radius: 50%;
    background: linear-gradient(#9b59b6, #84cdfa, #5ad1cd);
    animation: game-loader-2-rotate 1.2s linear infinite;
}
.game-loader-2-orbit span {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    background: linear-gradient(#9b59b6, #84cdfa, #5ad1cd);
}
.game-loader-2-orbit span:nth-child(1) { filter: blur(5px); }
.game-loader-2-orbit span:nth-child(2) { filter: blur(10px); }
.game-loader-2-orbit span:nth-child(3) { filter: blur(25px); }
.game-loader-2-orbit span:nth-child(4) { filter: blur(50px); }
.game-loader-2-orbit::after {
    position: absolute;
    inset: 10px;
    border: 5px solid #fff;
    border-radius: 50%;
    background: #fff;
    content: "";
}
@keyframes game-loader-2-rotate {
    to { transform: rotate(360deg); }
}
</style>

<div class="game-loader-2-orbit" aria-hidden="true">
    <span></span><span></span><span></span><span></span>
</div>
