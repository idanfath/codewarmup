import { cn } from '@/lib/utils';

type ScoreTextProps = {
  score: number | null;
  className?: string;
};

/** "78/100", exactly 100 drops the suffix and turns success, null is an en dash. */
function ScoreText({ score, className }: ScoreTextProps) {
  if (score === null) {
    return (
      <span
        className={cn('font-heading font-bold text-muted-foreground', className)}
        aria-label="Belum ada skor"
      >
        –
      </span>
    );
  }

  if (score === 100) {
    return (
      <span
        className={cn('font-heading font-bold text-success', className)}
        aria-label="Skor 100"
      >
        100
      </span>
    );
  }

  return (
    <span
      className={cn('font-heading font-bold', className)}
      aria-label={`Skor ${score} dari 100`}
    >
      {score}
      <span
        aria-hidden="true"
        className="ml-0.5 font-mono text-[0.5em] font-normal text-muted-foreground"
      >
        /100
      </span>
    </span>
  );
}

export { ScoreText };
