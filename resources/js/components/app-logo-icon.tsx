import { SVGAttributes } from 'react';

/** NEMART mark: a shield-cut "N" with a lime signal dot. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg" {...props}>
            <path d="M16 2 4 6.5v9.2C4 23 9.1 28.4 16 30c6.9-1.6 12-7 12-14.3V6.5L16 2Z" fill="currentColor" />
            <path d="M11 21.5v-11h2.4l5.2 7v-7H21v11h-2.4l-5.2-7v7H11Z" fill="var(--logo-cut, #fff)" />
            <circle cx="24.5" cy="7.5" r="2.5" fill="#7cc21f" />
        </svg>
    );
}
