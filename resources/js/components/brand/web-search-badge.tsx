import { Globe } from 'lucide-react';

import { ToggleBadge } from './toggle-badge';

/** "Cari di web": whether the AI may search the web (on by default). */
export function WebSearchBadge({
    on,
    onChange,
    className,
}: {
    on: boolean;
    onChange: (on: boolean) => void;
    className?: string;
}) {
    return (
        <ToggleBadge
            pressed={on}
            onPressedChange={onChange}
            icon={Globe}
            label="Cari di web"
            onTitle="AI boleh mencari di web. Klik untuk mematikan."
            offTitle="AI tidak mencari di web. Klik untuk menyalakan."
            className={className}
        />
    );
}
