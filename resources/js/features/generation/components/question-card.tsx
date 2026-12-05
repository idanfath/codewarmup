import { router, usePage } from '@inertiajs/react';
import { Mic, Square } from 'lucide-react';
import { useState } from 'react';

import { OptionRow } from '@/components/brand/option-row';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { RadioGroup } from '@/components/ui/radio-group';
import { Spinner } from '@/components/ui/spinner';
import { useVoiceRecorder } from '@/features/dashboard/hooks/use-voice-recorder';
import { cn } from '@/lib/utils';
import app from '@/routes/app';
import type { Generation, Question } from '../types';

type Answer = { option: string; custom: string };

/** The agent's questions (SRS F-03): pick an option or write your own. */
export function QuestionCard({
    generation,
    onCancel,
}: {
    generation: Generation;
    /** Opens the cancel confirmation, for a request typed by mistake. */
    onCancel: () => void;
}) {
    const questions = generation.questions ?? [];
    const [answers, setAnswers] = useState<Answer[]>(
        questions.map(() => ({ option: '', custom: '' })),
    );
    const [processing, setProcessing] = useState(false);
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const error = Object.entries(errors).find(([key]) =>
        key.startsWith('answers'),
    )?.[1];

    const values = answers.map(
        (answer) => answer.custom.trim() || answer.option,
    );
    const ready = values.every((value) => value.length > 0);

    const update = (index: number, answer: Answer) =>
        setAnswers((current) =>
            current.map((item, i) => (i === index ? answer : item)),
        );

    const submit = () =>
        router.post(
            app.generations.answer.url(generation.id),
            { answers: values },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );

    return (
        <Card className="gap-5 max-md:gap-4 max-md:p-4">
            <p className="flex items-center gap-2 text-xs font-semibold text-muted-foreground">
                <img
                    src="/assets/logo/codewarmup-mark-on-light.svg"
                    alt=""
                    className="h-3 dark:hidden"
                />
                <img
                    src="/assets/logo/codewarmup-mark-on-dark.svg"
                    alt=""
                    className="hidden h-3 dark:block"
                />
                {generation.questionRounds.length > 1 ||
                generation.submissions > 0
                    ? questions.length > 1
                        ? 'Dua pertanyaan sebelum lanjut'
                        : 'Satu pertanyaan sebelum lanjut'
                    : questions.length > 1
                      ? 'Dua pertanyaan sebelum mulai'
                      : 'Satu pertanyaan sebelum mulai'}
            </p>
            {questions.map((question, index) => (
                <QuestionField
                    key={index}
                    question={question}
                    answer={answers[index]}
                    onChange={(answer) => update(index, answer)}
                />
            ))}
            {error && <p className="text-sm text-destructive">{error}</p>}
            {generation.answerDeadline && (
                <p className="text-xs text-muted-foreground">
                    Jawab sebelum pukul{' '}
                    {new Date(generation.answerDeadline).toLocaleTimeString(
                        'id-ID',
                        {
                            hour: '2-digit',
                            minute: '2-digit',
                        },
                    )}
                    , setelah itu pertanyaannya kedaluwarsa.
                </p>
            )}
            {/* On mobile the button sits in a bar fixed to the bottom. */}
            <div className="flex justify-end gap-3 max-md:fixed max-md:inset-x-0 max-md:bottom-0 max-md:z-10 max-md:border-t max-md:bg-card max-md:p-4 max-md:pb-[calc(1rem+env(safe-area-inset-bottom))]">
                <Button
                    type="button"
                    size="lg"
                    variant="outline"
                    disabled={processing}
                    onClick={onCancel}
                >
                    Batalkan
                </Button>
                <Button
                    type="button"
                    size="lg"
                    className="max-md:flex-1"
                    disabled={!ready || processing}
                    onClick={submit}
                >
                    {processing && <Spinner />}
                    Kirim jawaban
                </Button>
            </div>
        </Card>
    );
}

function QuestionField({
    question,
    answer,
    onChange,
}: {
    question: Question;
    answer: Answer;
    onChange: (answer: Answer) => void;
}) {
    const { voiceInput } = usePage<{ voiceInput?: boolean }>().props;
    const voice = useVoiceRecorder((text) =>
        onChange({
            option: '',
            custom: `${answer.custom.trimEnd()} ${text}`.trim().slice(0, 300),
        }),
    );

    return (
        <fieldset className="flex flex-col gap-3">
            <legend className="mb-3 font-heading text-lg font-bold tracking-tight max-md:text-base">
                {question.question}
            </legend>
            {question.options.length > 0 && (
                <RadioGroup
                    value={answer.option}
                    onValueChange={(option) => onChange({ option, custom: '' })}
                    className="gap-2"
                >
                    {question.options.map((option) => (
                        <OptionRow
                            key={option.label}
                            value={option.label}
                            title={option.label}
                            description={option.description ?? undefined}
                        />
                    ))}
                </RadioGroup>
            )}
            <div className="relative">
                <Input
                    value={answer.custom}
                    maxLength={300}
                    placeholder={
                        question.options.length > 0
                            ? 'Atau tulis jawabanmu sendiri…'
                            : 'Tulis jawabanmu…'
                    }
                    aria-label="Jawabanmu sendiri"
                    onChange={(event) =>
                        onChange({ option: '', custom: event.target.value })
                    }
                    className={cn('h-12 rounded-lg', voiceInput && 'pr-12')}
                />
                {voiceInput && (
                    <Button
                        type="button"
                        variant={
                            voice.state === 'recording' ? 'default' : 'outline'
                        }
                        size="icon-sm"
                        className="absolute top-1/2 right-2 -translate-y-1/2 rounded-full"
                        aria-label={
                            voice.state === 'recording'
                                ? 'Selesai merekam'
                                : 'Jawab dengan suara'
                        }
                        disabled={voice.state === 'transcribing'}
                        onClick={
                            voice.state === 'recording'
                                ? voice.stop
                                : voice.start
                        }
                    >
                        {voice.state === 'transcribing' ? (
                            <Spinner />
                        ) : voice.state === 'recording' ? (
                            <Square aria-hidden="true" />
                        ) : (
                            <Mic aria-hidden="true" />
                        )}
                    </Button>
                )}
            </div>
        </fieldset>
    );
}
