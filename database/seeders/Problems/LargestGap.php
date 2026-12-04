<?php

namespace Database\Seeders\Problems;

use App\Enums\Difficulty;

class LargestGap extends SeedProblem
{
    public function attributes(): array
    {
        return [
            'title' => 'Selisih Terbesar',
            'difficulty' => Difficulty::Easy,
            'topics' => ['Array', 'Min-max'],
            'idea_summary' => 'Cetak selisih antara bilangan terbesar dan terkecil dari n bilangan bulat.',
            'statement_md' => <<<'MD'
Pak Budi mencatat suhu harian kota selama **n** hari. Ia ingin tahu seberapa jauh suhu terpanas dan terdingin berbeda.

Diberikan **n** bilangan bulat, cetak selisih antara bilangan terbesar dan terkecil.

## Format Input
- Baris pertama: bilangan bulat **n**.
- Baris kedua: **n** bilangan bulat a₁, a₂, …, aₙ dipisahkan spasi.

## Format Output
Satu bilangan bulat: nilai terbesar dikurangi nilai terkecil.

## Batasan
- 1 ≤ n ≤ 10⁵
- −10⁹ ≤ aᵢ ≤ 10⁹
MD,
            'hints' => [
                'Kamu tidak perlu mengurutkan seluruh bilangan. Nilai apa saja yang benar-benar dibutuhkan?',
                'Simpan nilai terkecil dan terbesar sambil membaca bilangan satu per satu.',
                'Kalau n = 1, nilai terbesar dan terkecil adalah bilangan yang sama, jadi jawabannya 0.',
            ],
            'editorial_md' => <<<'MD'
Jawabannya `max(a) − min(a)`. Cukup satu kali lewat: simpan nilai terkecil dan terbesar sambil membaca, jadi kompleksitasnya **O(n)** tanpa perlu mengurutkan (O(n log n)).

Dua jebakan:
1. **n = 1**: terbesar dan terkecil sama, jawabannya 0.
2. **Batas tipe data**: selisih bisa mencapai 10⁹ − (−10⁹) = 2·10⁹. Itu masih muat di `int` 32-bit (maksimum 2 147 483 647), tapi tipis. Kalau batasannya sedikit lebih besar, harus pakai `long long` / `long` / `int64`.
MD,
            'reference_solution' => "n = int(input())\na = list(map(int, input().split()))\nprint(max(a) - min(a))\n",
            'brute_force_solution' => "n = int(input())\na = list(map(int, input().split()))\nbest = 0\nfor i in range(n):\n    for j in range(n):\n        best = max(best, a[i] - a[j])\nprint(best)\n",
            'time_limit_ms' => 1000,
        ];
    }

    public function smallInputs(): array
    {
        return [
            "5\n3 9 1 7 4\n",
            "4\n-5 10 0 3\n",
            "1\n42\n",
            "3\n7 7 7\n",
            "2\n-1000000000 1000000000\n",
            "6\n-3 -8 -1 -20 -4 -9\n",
        ];
    }

    public function largeInputs(): array
    {
        return [
            "100000\n".self::line(self::randomInts(11, 100000, -1000000000, 1000000000)),
            "100000\n".self::line(self::randomInts(12, 100000, 0, 50)),
        ];
    }

    public function solve(string $input): string
    {
        $values = array_slice(self::ints($input), 1);

        return (max($values) - min($values))."\n";
    }
}
