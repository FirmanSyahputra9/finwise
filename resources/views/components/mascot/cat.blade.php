@props(['id', 'interactive' => false, 'sound' => null])

<svg id="{{ $id }}" data-coat="black" data-ball="pink"
    @if ($interactive)
        data-sound="{{ $sound }}" role="button" tabindex="0" aria-label="Ajak kucing bermain"
        title="Gerakkan pointer untuk mengarahkan matanya, klik untuk bermain"
    @else
        role="img"
    @endif
    viewBox="0 0 240 220" {{ $attributes->class(['cat-mascot']) }}>
    <defs>
        <radialGradient id="{{ $id }}-fur" cx="34%" cy="24%" r="78%">
            <stop offset="0%" stop-color="var(--cat-highlight)" />
            <stop offset="58%" stop-color="var(--cat-coat)" />
            <stop offset="100%" stop-color="var(--cat-shadow)" />
        </radialGradient>
        <linearGradient id="{{ $id }}-tail" x1="0" y1="0" x2="1" y2="1">
            <stop stop-color="var(--cat-highlight)" />
            <stop offset="100%" stop-color="var(--cat-shadow)" />
        </linearGradient>
        <linearGradient id="{{ $id }}-ear" x1="0" y1="0" x2="1" y2="1">
            <stop stop-color="var(--cat-ear-light)" />
            <stop offset="100%" stop-color="var(--cat-ear-color)" />
        </linearGradient>
        <radialGradient id="{{ $id }}-ball" cx="30%" cy="25%" r="75%">
            <stop stop-color="var(--cat-ball-highlight)" />
            <stop offset="100%" stop-color="var(--cat-ball-color)" />
        </radialGradient>
    </defs>
    <ellipse cx="120" cy="206" rx="100" ry="7" fill="#000" opacity=".1" />
    <path class="cat-tail cat-coat-stroke" d="M150 150 C200 150 205 90 178 74"
        stroke="url(#{{ $id }}-tail)" stroke-width="14" stroke-linecap="round" fill="none" />
    <ellipse cx="120" cy="140" rx="44" ry="40" class="cat-coat" fill="url(#{{ $id }}-fur)" />
    <ellipse cx="100" cy="172" rx="12" ry="7" class="cat-shade" />
    <ellipse cx="140" cy="172" rx="12" ry="7" class="cat-shade" />
    <g class="cat-twitch">
        <polygon points="88,62 86,28 112,46" class="cat-coat" fill="url(#{{ $id }}-fur)" />
        <polygon points="91,56 90,38 105,46" class="cat-ear" fill="url(#{{ $id }}-ear)" />
    </g>
    <polygon points="152,62 154,28 128,46" class="cat-coat" fill="url(#{{ $id }}-fur)" />
    <polygon points="149,56 150,38 135,46" class="cat-ear" fill="url(#{{ $id }}-ear)" />
    <circle cx="120" cy="82" r="36" class="cat-coat" fill="url(#{{ $id }}-fur)" />
    <g class="cat-blink">
        <ellipse cx="105" cy="80" rx="9" ry="10" fill="#FFD84D" />
        <ellipse cx="135" cy="80" rx="9" ry="10" fill="#FFD84D" />
        <g class="cat-look">
            <g class="cat-pupils">
                <ellipse cx="105" cy="80" rx="3.2" ry="8" fill="#111" />
                <ellipse cx="135" cy="80" rx="3.2" ry="8" fill="#111" />
            </g>
        </g>
    </g>
    <path d="M116 93 h8 l-4 5 z" fill="#F7A8B8" />
    <path class="cat-mouth-closed" d="M120 98 q-5 5 -10 1 M120 98 q5 5 10 1" stroke="#aaa"
        stroke-width="1.8" stroke-linecap="round" fill="none" />
    <g class="cat-mouth-open">
        <ellipse cx="120" cy="102" rx="6" ry="5" fill="#4a2630" />
        <path d="M116 104 q4 -3 8 0 q-4 5 -8 0" fill="#f58b9d" />
    </g>
    <path d="M94 95 l-22 -3 M94 99 l-22 4 M146 95 l22 -3 M146 99 l22 4" stroke="#ddd"
        stroke-width="1.5" stroke-linecap="round" opacity=".85" />
    <g transform="translate(120 190)">
        <g class="cat-ball-x">
            <g class="cat-ball-y">
                <g class="cat-ball-spin">
                    <circle r="11" class="cat-ball-fill" fill="url(#{{ $id }}-ball)" />
                    <path d="M-9 -4 q9 6 18 0 M-10 3 q10 6 20 0 M-4 -10 q6 10 0 20"
                        class="cat-ball-thread" stroke-width="1.8" stroke-linecap="round" fill="none" />
                    <ellipse cx="-3" cy="-6" rx="3" ry="1.5" fill="white" opacity=".35" />
                </g>
            </g>
        </g>
    </g>
</svg>
