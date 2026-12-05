<?php

namespace Database\Seeders\Problems;

use App\Enums\Difficulty;

class RangeSumQueries extends SeedProblem
{
    public function attributes(): array
    {
        return [
            'title' => 'Jumlah Rentang',
            'difficulty' => Difficulty::Easy,
            'topics' => ['Prefix sum'],
            'idea_summary' => 'Jawab q kueri jumlah elemen array dari indeks l sampai r menggunakan prefix sum.',
            'statement_md' => <<<'MD'
Diberikan sebuah array berisi **n** bilangan bulat a₁, a₂, …, aₙ (indeks dimulai dari 1) dan **q** kueri. Setiap kueri memberi dua indeks **l** dan **r**; kamu diminta menghitung jumlah elemen dari aₗ sampai aᵣ:

aₗ + aₗ₊₁ + … + aᵣ

## Format Input
- Baris pertama: dua bilangan bulat **n** dan **q**.
- Baris kedua: **n** bilangan bulat a₁, a₂, …, aₙ.
- **q** baris berikutnya: masing-masing berisi dua bilangan bulat **l** dan **r**.

## Format Output
Cetak **q** baris, masing-masing berupa satu bilangan bulat: hasil penjumlahan untuk kueri tersebut.

## Batasan
- 1 ≤ n ≤ 10⁵
- 1 ≤ q ≤ 2 000
- −10⁹ ≤ aᵢ ≤ 10⁹
- 1 ≤ l ≤ r ≤ n
MD,
            'hints' => [
                'Menjumlahkan elemen dari l sampai r ulang-ulang untuk setiap kueri memakan waktu O(n · q), terlalu lambat saat n = 10⁵ dan q = 2 000.',
                'Hitung array prefix sum p dengan p[0] = 0 dan p[i] = p[i − 1] + aᵢ untuk 1 ≤ i ≤ n.',
                'Jumlah dari indeks l sampai r adalah p[r] − p[l − 1]. Gunakan tipe bilangan bulat 64-bit karena jumlahnya bisa mencapai 10¹⁴.',
            ],
            'editorial_md' => <<<'MD'
Cara naif menjumlahkan `a[l] + … + a[r]` pada setiap kueri membutuhkan hingga **O(n)** per kueri, atau **O(n · q)** secara keseluruhan. Untuk `n = 10⁵` dan `q = 2 000`, itu mencapai 2·10⁸ operasi per kasus uji dan akan melewati batas waktu.

Lebih cepat dengan **prefix sum**: definisikan `p[0] = 0` dan untuk setiap `1 ≤ i ≤ n`, simpan jumlah `i` elemen pertama:

`p[i] = p[i − 1] + aᵢ`

Maka jumlah elemen dari indeks **l** sampai **r** cukup dihitung dalam **O(1)**:

`jumlah(l, r) = p[r] − p[l − 1]`

Kompleksitas praproses **O(n)** dan tiap kueri **O(1)**, total **O(n + q)**. Karena `n = 10⁵` dan `|aᵢ| ≤ 10⁹`, nilai prefix sum bisa mencapai `±10¹⁴`, sehingga wajib memakai tipe 64-bit (`long long` di C++, `long` di Java).
MD,
            'reference_solution' => "import sys\ndata = sys.stdin.buffer.read().split()\nn = int(data[0])\nq = int(data[1])\npref = [0] * (n + 1)\ns = 0\nfor i in range(n):\n    s += int(data[2 + i])\n    pref[i + 1] = s\nidx = 2 + n\nout = []\nfor _ in range(q):\n    l = int(data[idx])\n    r = int(data[idx + 1])\n    idx += 2\n    out.append(str(pref[r] - pref[l - 1]))\nsys.stdout.write('\\n'.join(out) + '\\n')\n",
            'brute_force_solution' => "n, q = map(int, input().split())\na = list(map(int, input().split()))\nfor _ in range(q):\n    l, r = map(int, input().split())\n    print(sum(a[l - 1 : r]))\n",
            'time_limit_ms' => 1000,
        ];
    }

    public function smallInputs(): array
    {
        return [
            "5 3\n2 4 -1 5 3\n1 3\n2 5\n4 4\n",
            "4 2\n-5 10 -3 8\n1 4\n2 3\n",
            "1 1\n-1000000000\n1 1\n",
            "5 3\n1000000000 1000000000 1000000000 1000000000 1000000000\n1 5\n1 1\n5 5\n",
            "6 4\n0 0 0 0 0 0\n1 6\n2 4\n3 3\n5 6\n",
            "5 5\n1 -1 1 -1 1\n1 2\n1 3\n2 5\n1 5\n3 5\n",
        ];
    }

    public function largeInputs(): array
    {
        return [
            $this->buildLargeInput(51, 100000, 2000, array_fill(0, 100000, 1000000000)),
            $this->buildLargeInput(52, 100000, 2000, self::randomInts(53, 100000, -1000000000, 1000000000)),
            $this->buildLargeInput(54, 100000, 2000, self::randomInts(55, 100000, -100, 100)),
        ];
    }

    public function solve(string $input): string
    {
        $numbers = self::ints($input);
        $n = $numbers[0];
        $q = $numbers[1];
        $pref = [0];
        $sum = 0;

        for ($i = 0; $i < $n; $i++) {
            $sum += $numbers[2 + $i];
            $pref[] = $sum;
        }

        $out = [];
        $idx = 2 + $n;

        for ($i = 0; $i < $q; $i++) {
            $l = $numbers[$idx];
            $r = $numbers[$idx + 1];
            $idx += 2;
            $out[] = (string) ($pref[$r] - $pref[$l - 1]);
        }

        return implode("\n", $out)."\n";
    }

    /**
     * @param  list<int>  $values
     */
    private function buildLargeInput(int $seed, int $n, int $q, array $values): string
    {
        mt_srand($seed);
        $lines = ["{$n} {$q}\n", self::line($values)];

        for ($i = 0; $i < $q; $i++) {
            $a = mt_rand(1, $n);
            $b = mt_rand(1, $n);

            if ($a > $b) {
                [$a, $b] = [$b, $a];
            }

            $lines[] = "{$a} {$b}\n";
        }

        mt_srand();

        return implode('', $lines);
    }
}
