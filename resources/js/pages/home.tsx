import { Head } from '@inertiajs/react';

import { Cta } from '@/features/landing/components/cta';
import { Faq } from '@/features/landing/components/faq';
import { Features } from '@/features/landing/components/features';
import { Footer } from '@/features/landing/components/footer';
import { Header } from '@/features/landing/components/header';
import { Hero } from '@/features/landing/components/hero';
import { Steps } from '@/features/landing/components/steps';

const description =
    'Latihan coding dari materi kuliahmu sendiri. Soal dibuat AI, dinilai di sandbox, lalu direview per percobaan.';
const title = 'CodeWarmup';

export default function LandingPage() {
    return (
        <>
            {/* An empty title makes the app.tsx template show just the app name. */}
            <Head title="">
                <meta
                    head-key="description"
                    name="description"
                    content={description}
                />
                <meta property="og:title" content={title} />
                <meta property="og:description" content={description} />
                <meta property="og:type" content="website" />
                <meta name="twitter:card" content="summary" />
            </Head>
            <Header />
            <main>
                <Hero />
                <Steps />
                <Features />
                <Faq />
                <Cta />
            </main>
            <Footer />
        </>
    );
}
