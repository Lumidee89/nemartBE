/** Stylised enterprise quadcopter used as hero art until real product photography is supplied. */
export function HeroDrone({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 640 360" className={className} role="img" aria-label="Enterprise drone">
            <defs>
                <linearGradient id="hd-body" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0" stopColor="#3a3f46" />
                    <stop offset="0.55" stopColor="#16181b" />
                    <stop offset="1" stopColor="#0b0c0e" />
                </linearGradient>
                <linearGradient id="hd-arm" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0" stopColor="#2b2f35" />
                    <stop offset="1" stopColor="#0f1012" />
                </linearGradient>
                <radialGradient id="hd-lens" cx="0.4" cy="0.35" r="0.7">
                    <stop offset="0" stopColor="#5b6b7a" />
                    <stop offset="0.35" stopColor="#141a20" />
                    <stop offset="1" stopColor="#000" />
                </radialGradient>
                <filter id="hd-blur" x="-20%" y="-50%" width="140%" height="200%">
                    <feGaussianBlur stdDeviation="3" />
                </filter>
                <filter id="hd-shadow" x="-20%" y="-20%" width="140%" height="160%">
                    <feGaussianBlur stdDeviation="14" />
                </filter>
            </defs>

            <ellipse cx="320" cy="330" rx="190" ry="14" fill="#000" opacity="0.12" filter="url(#hd-shadow)" />

            {/* rotors (motion blur) */}
            {[
                [120, 92],
                [520, 92],
                [70, 170],
                [570, 170],
            ].map(([x, y], i) => (
                <g key={i}>
                    <ellipse cx={x} cy={y} rx="96" ry="9" fill="#1b1d21" opacity="0.28" filter="url(#hd-blur)" />
                    <ellipse cx={x} cy={y} rx="70" ry="4" fill="#1b1d21" opacity="0.5" />
                    <rect x={x - 9} y={y - 2} width="18" height="18" rx="4" fill="#202328" />
                    <circle cx={x} cy={y + 20} r="12" fill="url(#hd-arm)" />
                </g>
            ))}

            {/* arms */}
            <path d="M250 160 L132 116 L122 132 L240 186 Z" fill="url(#hd-arm)" />
            <path d="M390 160 L508 116 L518 132 L400 186 Z" fill="url(#hd-arm)" />
            <path d="M246 196 L84 186 L82 204 L246 220 Z" fill="url(#hd-arm)" />
            <path d="M394 196 L556 186 L558 204 L394 220 Z" fill="url(#hd-arm)" />

            {/* body */}
            <path d="M236 150 Q320 112 404 150 L420 222 Q320 262 220 222 Z" fill="url(#hd-body)" />
            <path d="M262 150 Q320 128 378 150 L384 168 Q320 150 256 168 Z" fill="#fff" opacity="0.08" />
            <text x="352" y="172" fontSize="10" fill="#9aa0a6" fontFamily="Oswald, sans-serif" letterSpacing="1.5" transform="rotate(-8 352 172)">
                NEMART X7
            </text>

            {/* status LEDs */}
            <circle cx="248" cy="214" r="4" fill="#7cc21f" />
            <circle cx="248" cy="214" r="9" fill="#7cc21f" opacity="0.25" />
            <circle cx="392" cy="214" r="4" fill="#7cc21f" />
            <circle cx="392" cy="214" r="9" fill="#7cc21f" opacity="0.25" />

            {/* gimbal + camera */}
            <rect x="296" y="236" width="48" height="16" rx="6" fill="#16181b" />
            <rect x="288" y="250" width="64" height="46" rx="12" fill="url(#hd-body)" />
            <circle cx="320" cy="273" r="16" fill="url(#hd-lens)" stroke="#2b2f35" strokeWidth="3" />
            <circle cx="314" cy="267" r="4" fill="#fff" opacity="0.35" />
            <circle cx="341" cy="259" r="2" fill="#7cc21f" />
        </svg>
    );
}
