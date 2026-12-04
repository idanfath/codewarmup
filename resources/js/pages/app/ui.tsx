import { Flag, Play, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';

import { BrandFlame } from '@/components/brand/brand-flame';
import { FileCard } from '@/components/brand/file-card';
import { LanguageIcon } from '@/components/brand/language-icon';
import { languageList } from '@/components/brand/languages';
import { OptionRow } from '@/components/brand/option-row';
import { PromptBox } from '@/components/brand/prompt-box';
import { ScoreRing } from '@/components/brand/score-ring';
import { ScoreText } from '@/components/brand/score-text';
import { StepList, StepRow } from '@/components/brand/step-list';
import { SuggestionChip } from '@/components/brand/suggestion-chip';
import { TestChip } from '@/components/brand/test-chip';
import { UploadZone } from '@/components/brand/upload-zone';
import { MobilePageBar } from '@/components/layout/mobile-page-bar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
    WarmBox,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup } from '@/components/ui/radio-group';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { UserAvatar } from '@/components/ui/user-avatar';
import AppLayout from '@/layout/AppLayout';

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="flex flex-col gap-4">
            <h2 className="font-heading text-xl font-bold">{title}</h2>
            <Card>{children}</Card>
        </section>
    );
}

function Row({ children }: { children: ReactNode }) {
    return <div className="flex flex-wrap items-center gap-3">{children}</div>;
}

function Field({
    label,
    helper,
    children,
}: {
    label: string;
    helper?: string;
    children: ReactNode;
}) {
    return (
        <div className="flex flex-col gap-1.5">
            <Label className="text-sm font-medium">{label}</Label>
            {children}
            {helper && (
                <p className="text-xs text-muted-foreground">{helper}</p>
            )}
        </div>
    );
}

const UiPage: InertiaPageWithLayout = () => {
    const [files, setFiles] = useState([
        {
            name: 'modul-struktur-data.pdf',
            size: '1,2 MB',
            kind: 'pdf' as const,
        },
        { name: 'foto-soal.png', size: '640 KB', kind: 'image' as const },
    ]);
    const [option, setOption] = useState('latihan');
    const [tab, setTab] = useState('hasil');

    return (
        <div className="flex flex-col gap-10">
            <div className="flex flex-col gap-1">
                <h1 className="font-heading text-3xl font-bold tracking-tight">
                    Panduan gaya
                </h1>
                <p className="text-sm text-muted-foreground">
                    Semua komponen dasar CodeWarmup. Halaman ini hanya ada di
                    lingkungan lokal.
                </p>
            </div>

            <Section title="Tombol">
                <Row>
                    <Button>Mulai latihan</Button>
                    <Button variant="outline">Sekunder</Button>
                    <Button variant="ghost">Ghost</Button>
                    <Button variant="link">Tautan</Button>
                    <Button variant="destructive">
                        <Trash2 aria-hidden="true" />
                        Hapus akun
                    </Button>
                    <Button variant="destructive-ghost">
                        <Flag aria-hidden="true" />
                        Menyerah
                    </Button>
                </Row>
                <Row>
                    <Button size="sm">Kecil</Button>
                    <Button size="sm" variant="outline">
                        Kecil sekunder
                    </Button>
                    <Button size="icon" variant="outline" aria-label="Jalankan">
                        <Play aria-hidden="true" />
                    </Button>
                    <Button size="icon-sm" variant="outline" aria-label="Hapus">
                        <Trash2 aria-hidden="true" />
                    </Button>
                    <Button disabled>Nonaktif</Button>
                </Row>
            </Section>

            <Section title="Formulir">
                <div className="grid gap-5 md:grid-cols-3">
                    <Field
                        label="Nama lengkap"
                        helper="Dipakai di profil kamu."
                    >
                        <Input placeholder="Nama pengguna" />
                    </Field>
                    <Field label="Email">
                        <Input
                            defaultValue="nama@student.ac.id"
                            aria-invalid="true"
                        />
                        <p className="text-xs text-destructive">
                            Email sudah dipakai.
                        </p>
                    </Field>
                    <Field label="Bahasa">
                        <Select defaultValue="python">
                            <SelectTrigger className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {languageList.map((language) => (
                                    <SelectItem
                                        key={language.id}
                                        value={language.id}
                                    >
                                        {language.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </Field>
                </div>
                <Field label="Catatan">
                    <Textarea placeholder="Tulis catatan untuk dirimu sendiri" />
                </Field>
                <Row>
                    <Label className="gap-2">
                        <Checkbox defaultChecked /> Ingatkan aku setiap hari
                    </Label>
                    <Label className="gap-2">
                        <Checkbox /> Kirim ringkasan mingguan
                    </Label>
                    <Label className="gap-2">
                        <Switch defaultChecked /> Mode fokus
                    </Label>
                </Row>
            </Section>

            <Section title="Badge dan chip">
                <Row>
                    <Badge variant="neutral">Netral</Badge>
                    <Badge variant="accent">Linked list</Badge>
                    <Badge variant="success">Mudah</Badge>
                    <Badge variant="warning">Sedang</Badge>
                    <Badge variant="destructive">Belum lolos</Badge>
                    <Badge variant="warning" dot>
                        Sedang dikerjakan
                    </Badge>
                    <Badge variant="success" dot>
                        Lolos
                    </Badge>
                </Row>
                <Row>
                    <TestChip index={1} status="passed" />
                    <TestChip index={2} status="failed" />
                    <TestChip index={3} status="pending" />
                    <SuggestionChip onClick={() => undefined}>
                        Pertanyaan lanjutan
                    </SuggestionChip>
                    <SuggestionChip onClick={() => undefined}>
                        Beri aku petunjuk
                    </SuggestionChip>
                </Row>
            </Section>

            <Section title="Skor">
                <Row>
                    <ScoreRing score={78} />
                    <ScoreRing score={100} />
                    <ScoreRing score={42} size="lg" />
                    <div className="flex flex-col gap-1 text-2xl">
                        <ScoreText score={78} />
                        <ScoreText score={100} />
                        <ScoreText score={null} />
                    </div>
                </Row>
            </Section>

            <Section title="Api brand">
                <Row>
                    <BrandFlame className="size-6" />
                    <BrandFlame className="size-10" />
                    <span className="grid size-9 place-items-center rounded-full bg-ember">
                        <BrandFlame tone="mono" className="size-4 text-ink" />
                    </span>
                    <span className="inline-flex items-center gap-1.5 font-heading text-lg font-bold">
                        5 <BrandFlame className="size-5" />
                        <span className="font-sans text-sm font-normal text-muted-foreground">
                            hari beruntun
                        </span>
                    </span>
                </Row>
            </Section>

            <Section title="Bahasa pemrograman">
                <Row>
                    {languageList.map((language) => (
                        <div
                            key={language.id}
                            className="flex items-center gap-2"
                        >
                            <LanguageIcon language={language.id} />
                            <span className="text-sm font-medium">
                                {language.label}
                            </span>
                        </div>
                    ))}
                </Row>
            </Section>

            <Section title="Kartu">
                <CardHeader>
                    <CardTitle>Linked list: balik urutan</CardTitle>
                    <CardDescription>
                        Tulis fungsi yang membalik linked list.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <WarmBox className="text-sm">
                        Contoh masukan 1, 2, 3 menghasilkan 3, 2, 1.
                    </WarmBox>
                </CardContent>
                <CardFooter>
                    <Button size="sm">Kerjakan</Button>
                    <Button size="sm" variant="outline">
                        Lihat nanti
                    </Button>
                </CardFooter>
            </Section>

            <Section title="Tab">
                <Tabs value={tab} onValueChange={setTab}>
                    <TabsList variant="line">
                        <TabsTrigger value="soal">Soal</TabsTrigger>
                        <TabsTrigger value="kode">Kode</TabsTrigger>
                        <TabsTrigger value="hasil">
                            Hasil
                            <Badge variant="accent" size="sm">
                                6/8
                            </Badge>
                        </TabsTrigger>
                    </TabsList>
                </Tabs>
                <Tabs defaultValue="a">
                    <TabsList>
                        <TabsTrigger value="a">Hasil</TabsTrigger>
                        <TabsTrigger value="b">Input sendiri</TabsTrigger>
                    </TabsList>
                </Tabs>
            </Section>

            <Section title="Berkas dan unggahan">
                <Row>
                    {files.map((file) => (
                        <FileCard
                            key={file.name}
                            {...file}
                            onRemove={() =>
                                setFiles((current) =>
                                    current.filter(
                                        (item) => item.name !== file.name,
                                    ),
                                )
                            }
                        />
                    ))}
                </Row>
                <UploadZone
                    onFiles={() => undefined}
                    accept=".pdf,.png,.jpg,.jpeg"
                    hint="PDF, JPG, atau PNG. Opsional, materi ikut disimpan bersama soal."
                />
            </Section>

            <Section title="Pilihan dan langkah">
                <div className="grid gap-6 md:grid-cols-2">
                    <RadioGroup value={option} onValueChange={setOption}>
                        <OptionRow
                            value="latihan"
                            title="Latihan ringan"
                            description="Satu fungsi pendek, cocok untuk latihan singkat."
                        />
                        <OptionRow
                            value="tantangan"
                            title="Tantangan"
                            description="Butuh beberapa langkah berpikir."
                        />
                    </RadioGroup>
                    <StepList>
                        <StepRow
                            status="done"
                            title="Soal dibuat"
                            description="Selesai dalam 4 detik."
                        />
                        <StepRow
                            status="active"
                            title="Pilih tingkat kesulitan"
                            description="Pilih salah satu di samping."
                            badge="Menunggu kamu"
                        />
                        <StepRow
                            status="running"
                            title="Menyiapkan tes"
                            description="Membuat contoh masukan."
                            badge="Berjalan"
                        />
                        <StepRow
                            status="pending"
                            title="Kerjakan soal"
                            description="Mulai setelah tes siap."
                        />
                    </StepList>
                </div>
                <PromptBox />
            </Section>

            <Section title="Avatar dan bar mobile">
                <Row>
                    <UserAvatar user={{ name: 'Nama Pengguna' }} />
                    <UserAvatar
                        user={{ name: 'Budi Santoso' }}
                        className="size-12"
                    />
                </Row>
                <div className="overflow-hidden rounded-lg border">
                    <MobilePageBar title="Judul halaman" backHref="/app" />
                </div>
            </Section>
        </div>
    );
};

UiPage.layout = (page: ReactNode) => (
    <AppLayout title="Panduan gaya">{page}</AppLayout>
);

export default UiPage;
