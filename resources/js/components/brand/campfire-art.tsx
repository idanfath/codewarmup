import type { SVGProps } from 'react';

import { cn } from '@/lib/utils';

/**
 * Campfire scene from the dashboard hero (Figma "Generated illustration"):
 * a mug, the fire on code-bracket logs, and a small laptop.
 * Drawn for dark surfaces only (the hero is always ink).
 */
function CampfireArt({ className, ...props }: SVGProps<SVGSVGElement>) {
    return (
        <svg
            viewBox="20 18 204 136"
            fill="none"
            aria-hidden="true"
            className={cn('h-auto w-60 shrink-0', className)}
            {...props}
        >
            {/* logs */}
            <path
                className="fill-ash"
                d="M105 101L110 109L89 122L110 135L105 143L73 124C71.667 122.667 71.667 121.333 73 120L105 101Z"
            />
            <path
                className="fill-ash"
                d="M123 101.188L155 120.188C156.333 121.521 156.333 122.854 155 124.188L123 143.188L118 135.188L139 122.188L118 109.188L123 101.188Z"
            />
            {/* fire */}
            <path
                className="fill-ember"
                d="M111 132C91 132 79 120 81 103C82 94 89 86 91 77C93 82 96 86 96 92C106 81 98 62 116 44C112 62 128 71 130 85C131 91 129 97 128 100C135 96 137 90 137 85C148 99 147 114 137 124C131 130 121 133 111 132Z"
            />
            <path
                className="fill-flame-amber"
                d="M112 130C101 130 94 123 95 114C96 106 103 101 105 94C108 99 108 103 108 107C116 100 114 91 119 83C119 96 131 104 130 115C130 124 122 130 112 130Z"
            />
            {/* embers */}
            <path
                className="fill-flame-amber"
                d="M101 58C97 54 99 49 103 46C103 51 105 54 101 58Z"
            />
            <path
                className="fill-ember"
                d="M139 65C135 61 138 55 142 52C141 57 143 61 139 65Z"
            />
            <path
                className="fill-flame-amber"
                d="M119 32C116 29 118 25 121 23C121 27 122 29 119 32Z"
            />
            {/* mug */}
            <path
                className="fill-cream"
                fillRule="evenodd"
                clipRule="evenodd"
                d="M59 116H67C80 116 80 135 67 136H59V116ZM64 121V131H67C73 131 74 121 67 121H64Z"
            />
            <path
                className="fill-cream"
                d="M28 111H64V137C64 143 61 146 55 146H37C31 146 28 143 28 137V111Z"
            />
            <path
                className="fill-flame-amber"
                d="M28 132H64V137C64 143 61 146 55 146H37C31 146 28 143 28 137V132Z"
            />
            <ellipse
                className="fill-flame-amber"
                cx="46"
                cy="111"
                rx="18"
                ry="5"
            />
            <ellipse className="fill-ash" cx="46" cy="111" rx="14" ry="3" />
            <path
                className="stroke-cream"
                strokeWidth="2"
                strokeLinecap="round"
                d="M38 102C31 95 43 92 38 84M51 100C44 92 57 88 52 79"
            />
            {/* laptop */}
            <path
                className="fill-cream"
                d="M159 96H203C205.667 96 207 97.333 207 100V135H155V100C155 97.333 156.333 96 159 96Z"
            />
            <path className="fill-ash" d="M159 100H203V130H159V100Z" />
            <path
                className="stroke-flame-amber"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
                d="M169 107L165 110L169 113M176 107L180 110L176 113"
            />
            <path
                className="stroke-cream"
                strokeWidth="2"
                strokeLinecap="round"
                d="M185 110H196M169 118H182M186 118H193M173 123H188"
            />
            <path
                className="fill-cream"
                d="M155 134H207L218 143C218.667 143.667 218.333 144.667 217 146H146C144.667 144.667 144.667 143.667 146 143L155 134Z"
            />
            <path
                className="fill-flame-amber"
                d="M146 146H217L214 149H149L146 146Z"
            />
            <path className="fill-ash" d="M160 136H202L206 140H156L160 136Z" />
            <path className="fill-ash" d="M177 142H186L188 144H175L177 142Z" />
        </svg>
    );
}

export { CampfireArt };
