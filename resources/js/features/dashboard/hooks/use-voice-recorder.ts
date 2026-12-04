import { useCallback, useEffect, useRef, useState } from 'react';
import toast from 'react-hot-toast';

import { jsonHeaders } from '@/lib/http';
import app from '@/routes/app';

export type VoiceState = 'idle' | 'recording' | 'transcribing';

/** SRS F-18 asks for a short spoken description, so one take is capped. */
export const MAX_RECORDING_SECONDS = 60;

/** First type this browser can record; Safari only does mp4. */
const PREFERRED_TYPES = [
    'audio/webm;codecs=opus',
    'audio/webm',
    'audio/mp4',
    'audio/ogg;codecs=opus',
];

function pickMimeType(): string | undefined {
    return PREFERRED_TYPES.find((type) => MediaRecorder.isTypeSupported(type));
}

async function transcribe(blob: Blob): Promise<string> {
    const body = new FormData();
    const extension = blob.type.includes('mp4')
        ? 'm4a'
        : blob.type.includes('ogg')
          ? 'ogg'
          : 'webm';
    body.append('audio', blob, `recording.${extension}`);

    const response = await fetch(app.transcriptions.store.url(), {
        method: 'POST',
        body,
        credentials: 'same-origin',
        headers: jsonHeaders(),
    });
    const data = (await response.json().catch(() => ({}))) as {
        text?: string;
        message?: string;
    };

    if (!response.ok) {
        throw new Error(
            response.status === 429
                ? 'Terlalu sering. Tunggu sebentar, lalu coba lagi.'
                : (data.message ??
                      'Input suara sedang bermasalah. Coba lagi, atau ketik saja.'),
        );
    }

    return data.text ?? '';
}

/**
 * Records one clip from the mic, sends it to the server for transcription and
 * hands the text to `onTranscript`. The audio only lives in memory.
 */
export function useVoiceRecorder(onTranscript: (text: string) => void) {
    const [state, setState] = useState<VoiceState>('idle');
    const [seconds, setSeconds] = useState(0);
    const recorderRef = useRef<MediaRecorder | null>(null);
    const timerRef = useRef<number | null>(null);
    const discardRef = useRef(false);
    const onTranscriptRef = useRef(onTranscript);

    useEffect(() => {
        onTranscriptRef.current = onTranscript;
    }, [onTranscript]);

    const stopTimer = () => {
        if (timerRef.current !== null) {
            window.clearInterval(timerRef.current);
            timerRef.current = null;
        }
    };

    const stop = useCallback(() => {
        stopTimer();

        if (recorderRef.current?.state === 'recording') {
            recorderRef.current.stop();
        }
    }, []);

    const cancel = useCallback(() => {
        discardRef.current = true;
        stop();
    }, [stop]);

    const start = useCallback(async () => {
        if (
            !navigator.mediaDevices?.getUserMedia ||
            typeof MediaRecorder === 'undefined'
        ) {
            toast.error('Browser ini belum mendukung input suara.');

            return;
        }

        let stream: MediaStream;

        try {
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        } catch {
            toast.error('Izinkan akses mikrofon untuk memakai input suara.');

            return;
        }

        const mimeType = pickMimeType();
        const recorder = new MediaRecorder(
            stream,
            mimeType ? { mimeType } : undefined,
        );
        const chunks: Blob[] = [];
        discardRef.current = false;

        recorder.ondataavailable = (event) => {
            if (event.data.size > 0) {
                chunks.push(event.data);
            }
        };

        recorder.onstop = async () => {
            stream.getTracks().forEach((track) => track.stop());
            recorderRef.current = null;

            if (discardRef.current || chunks.length === 0) {
                setState('idle');

                return;
            }

            setState('transcribing');

            try {
                const text = await transcribe(
                    new Blob(chunks, { type: recorder.mimeType }),
                );

                if (text) {
                    onTranscriptRef.current(text);
                } else {
                    toast('Tidak ada suara yang terdengar. Coba lagi.');
                }
            } catch (error) {
                toast.error((error as Error).message);
            } finally {
                setState('idle');
            }
        };

        recorderRef.current = recorder;
        recorder.start();
        setSeconds(0);
        setState('recording');

        timerRef.current = window.setInterval(() => {
            setSeconds((current) => {
                if (current + 1 >= MAX_RECORDING_SECONDS) {
                    stop();
                }

                return current + 1;
            });
        }, 1000);
    }, [stop]);

    // Leaving the page mid-recording releases the mic and sends nothing.
    useEffect(
        () => () => {
            discardRef.current = true;
            stopTimer();

            if (recorderRef.current?.state === 'recording') {
                recorderRef.current.stop();
            }
        },
        [],
    );

    return { state, seconds, start, stop, cancel };
}
