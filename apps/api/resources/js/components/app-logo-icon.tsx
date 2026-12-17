import { SVGAttributes } from 'react';

/** The chalkboard mark. It keeps its own colours, whatever fill a caller sets. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <rect width="64" height="64" rx="14" fill="#e8a33d" />
            <rect x="7" y="8" width="50" height="40" rx="4" fill="#1f6f54" />
            <g
                transform="translate(32 28) scale(0.78) translate(-33 -31.5)"
                fill="none"
                stroke="#fdfcf8"
                strokeWidth="5"
                strokeLinecap="round"
                strokeLinejoin="round"
            >
                <path d="M18 26.5C18 20.5 29 20.5 29 26.5C29 31.5 18 35.5 18 42H30" />
                <path d="M45 42V21L35 36H49" />
            </g>
            <rect x="11" y="51" width="42" height="5" rx="2.5" fill="#1c2733" />
            <rect x="38" y="48.2" width="9" height="3.2" rx="1.2" fill="#fdfcf8" />
        </svg>
    );
}
