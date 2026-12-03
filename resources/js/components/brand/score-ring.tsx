import { ScoreText } from '@/components/brand/score-text';
import { cn } from '@/lib/utils';

type ScoreRingProps = {
  score: number;
  size?: 'md' | 'lg';
  className?: string;
};

const sizes = {
  md: { box: 'size-20', stroke: 7, text: 'text-xl' },
  lg: { box: 'size-32', stroke: 9, text: 'text-4xl' },
} as const;

const VIEW = 100;

/** Ember arc on a border-coloured track; a full score turns the ring success. */
function ScoreRing({ score, size = 'md', className }: ScoreRingProps) {
  const { box, stroke, text } = sizes[size];
  const clamped = Math.min(100, Math.max(0, score));
  const radius = (VIEW - stroke) / 2;
  const circumference = 2 * Math.PI * radius;
  const full = clamped === 100;

  return (
    <div
      className={cn('relative inline-grid shrink-0 place-items-center', box, className)}
    >
      <svg
        viewBox={`0 0 ${VIEW} ${VIEW}`}
        className="absolute inset-0 size-full -rotate-90"
        aria-hidden="true"
      >
        <circle
          cx={VIEW / 2}
          cy={VIEW / 2}
          r={radius}
          fill="none"
          strokeWidth={stroke}
          className="stroke-border"
        />
        <circle
          cx={VIEW / 2}
          cy={VIEW / 2}
          r={radius}
          fill="none"
          strokeWidth={stroke}
          strokeLinecap="round"
          strokeDasharray={circumference}
          strokeDashoffset={circumference * (1 - clamped / 100)}
          className={cn(
            'transition-[stroke-dashoffset]',
            full ? 'stroke-success' : 'stroke-primary',
          )}
        />
      </svg>
      <ScoreText score={clamped} className={text} />
    </div>
  );
}

export { ScoreRing };
