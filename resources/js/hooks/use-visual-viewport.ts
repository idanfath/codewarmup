import { useEffect, useState } from 'react';

export type VisualViewportBox = {
    top: number;
    height: number;
    keyboardOpen: boolean;
};

/** A drop this large from the tallest height seen means the keyboard is up. */
const KEYBOARD_MIN_PX = 150;

function read(baseline: number): VisualViewportBox | null {
    const vv = typeof window !== 'undefined' ? window.visualViewport : null;

    return vv
        ? {
              top: vv.offsetTop,
              height: vv.height,
              keyboardOpen: baseline - vv.height > KEYBOARD_MIN_PX,
          }
        : null;
}

/**
 * The part of the screen not covered by the on-screen keyboard. Chrome on
 * Android already shrinks the layout for the keyboard (viewport meta
 * interactive-widget), but iOS Safari only shrinks the visual viewport, so a
 * bar pinned to the bottom of an h-dvh layout ends up behind the keyboard.
 * Sizing the layout from this box keeps it above the keyboard on both.
 *
 * keyboardOpen compares against the tallest height seen at the current width,
 * which works whether the browser shrinks the layout (Android) or not (iOS).
 */
export function useVisualViewport(): VisualViewportBox | null {
    const [box, setBox] = useState<VisualViewportBox | null>(() => read(0));

    useEffect(() => {
        const vv = window.visualViewport;

        if (!vv) {
            return;
        }

        let width = vv.width;
        let baseline = vv.height;

        const update = () => {
            if (vv.width !== width) {
                // Rotated: start over for the new orientation.
                width = vv.width;
                baseline = vv.height;
            }

            baseline = Math.max(baseline, vv.height);
            const next = read(baseline)!;

            setBox((prev) =>
                prev &&
                prev.top === next.top &&
                prev.height === next.height &&
                prev.keyboardOpen === next.keyboardOpen
                    ? prev
                    : next,
            );
        };

        update();
        vv.addEventListener('resize', update);
        vv.addEventListener('scroll', update);

        return () => {
            vv.removeEventListener('resize', update);
            vv.removeEventListener('scroll', update);
        };
    }, []);

    return box;
}
