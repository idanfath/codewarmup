<?php

namespace Database\Seeders\Problems;

use App\Enums\Difficulty;

class GridShortestPathCount extends SeedProblem
{
    private const MOD = 1000000007;

    public function attributes(): array
    {
        return [
            'title' => 'Banyak Jalur Terpendek',
            'difficulty' => Difficulty::Hard,
            'topics' => ['Graph', 'BFS'],
            'idea_summary' => 'Hitung banyak jalur terpendek dari kiri atas ke kanan bawah pada grid berhalangan, modulo 10^9+7.',
            'statement_md' => <<<'MD'
Diberikan sebuah grid berukuran **r × c** yang terdiri atas sel kosong (`.`) dan tembok (`#`). Kamu mulai dari sel kiri atas **(1, 1)** dan ingin mencapai sel kanan bawah **(r, c)**.

Dalam satu langkah, kamu boleh berpindah ke sel bertetangga secara **horizontal atau vertikal** (atas, bawah, kiri, kanan) selama sel tujuan berada di dalam grid dan bukan tembok.

Hitung **banyak jalur terpendek yang berbeda** dari **(1, 1)** ke **(r, c)**. Karena hasilnya bisa sangat besar, cetak sisa baginya terhadap **1 000 000 007**. Jika sel tujuan tidak dapat dicapai, cetak `0`.

## Format Input
- Baris pertama: dua bilangan bulat **r** dan **c**.
- **r** baris berikutnya: masing-masing berisi string sepanjang **c** karakter (`.` atau `#`).

## Format Output
Satu bilangan bulat: banyak jalur terpendek modulo **1 000 000 007**, atau `0` bila tidak ada jalur.

## Batasan
- 1 ≤ r, c ≤ 400
- Sel **(1, 1)** dan sel **(r, c)** selalu berupa `.`
MD,
            'hints' => [
                'Karena bisa bergerak ke 4 arah (termasuk atas dan kiri), DP hanya dari atas dan kiri tidak selalu benar saat ada jalan memutar.',
                'Gunakan Breadth-First Search (BFS) dari (1, 1) untuk mendapatkan jarak terpendek ke setiap sel.',
                'Simpan juga array cara[u] = banyak jalur terpendek ke sel u. Saat berpindah dari u ke v: jika v belum dikunjungi, atur jarak[v] = jarak[u] + 1 dan cara[v] = cara[u]; jika jarak[v] == jarak[u] + 1, tambahkan cara[u] ke cara[v] (modulo 10⁹+7).',
            ],
            'editorial_md' => <<<'MD'
Pendekatan naif memakai *backtracking* / DFS untuk menelusuri seluruh jalur sederhana dari `(1, 1)` ke `(r, c)`, lalu menghitung berapa jalur yang memiliki panjang minimum. Karena jumlah jalur pada grid tumbuh eksponensial terhadap ukuran grid, cara ini hanya bekerja untuk grid yang sangat kecil.

Selain itu, DP dua arah (hanya turun dan kanan) juga **salah** ketika tembok memaksa jalur berbelok ke atas atau ke kiri.

Cara yang benar dan cepat adalah **BFS + penghitungan jalur**:

1. Inisialisasi `jarak` semua sel dengan `−1` dan `cara` dengan `0`. Atur `jarak[0][0] = 0` dan `cara[0][0] = 1`, lalu masukkan `(0, 0)` ke antrean (`queue`).
2. Keluarkan sel `u` dari antrean dan periksa 4 tetangganya `v` yang bukan `#`:
   - Jika `jarak[v] == −1`: sel `v` baru ditemukan pada jarak terpendek `jarak[u] + 1`. Atur `jarak[v] = jarak[u] + 1`, `cara[v] = cara[u]`, dan masukkan `v` ke antrean.
   - Jika `jarak[v] == jarak[u] + 1`: ditemukan rute terpendek lain menuju `v` melalui `u`. Tambahkan `cara[v] = (cara[v] + cara[u]) mod (10⁹ + 7)`, tanpa memasukkan `v` lagi ke antrean.

Karena BFS memproses sel dalam urutan jarak yang tidak pernah turun, saat sel `u` diproses seluruh jalur terpendek ke `u` sudah terakumulasi di `cara[u]`.

Kompleksitas waktu dan memori **O(r · c)**.
MD,
            'reference_solution' => "from collections import deque\nimport sys\n\nMOD = 1000000007\ndata = sys.stdin.read().split()\nr, c = int(data[0]), int(data[1])\ngrid = ''.join(data[2:])\nn = r * c\ndist = [-1] * n\nways = [0] * n\ndist[0] = 0\nways[0] = 1\nq = deque([0])\nwhile q:\n    u = q.popleft()\n    nd = dist[u] + 1\n    wu = ways[u]\n    row, col = divmod(u, c)\n    if row > 0:\n        v = u - c\n        if grid[v] == '.':\n            if dist[v] == -1:\n                dist[v] = nd\n                ways[v] = wu\n                q.append(v)\n            elif dist[v] == nd:\n                ways[v] = (ways[v] + wu) % MOD\n    if row + 1 < r:\n        v = u + c\n        if grid[v] == '.':\n            if dist[v] == -1:\n                dist[v] = nd\n                ways[v] = wu\n                q.append(v)\n            elif dist[v] == nd:\n                ways[v] = (ways[v] + wu) % MOD\n    if col > 0:\n        v = u - 1\n        if grid[v] == '.':\n            if dist[v] == -1:\n                dist[v] = nd\n                ways[v] = wu\n                q.append(v)\n            elif dist[v] == nd:\n                ways[v] = (ways[v] + wu) % MOD\n    if col + 1 < c:\n        v = u + 1\n        if grid[v] == '.':\n            if dist[v] == -1:\n                dist[v] = nd\n                ways[v] = wu\n                q.append(v)\n            elif dist[v] == nd:\n                ways[v] = (ways[v] + wu) % MOD\nprint(ways[n - 1])\n",
            'brute_force_solution' => "MOD = 1000000007\nr, c = map(int, input().split())\ngrid = [input().strip() for _ in range(r)]\nbest_dist = 10**9\ncount = 0\nvisited = [[False] * c for _ in range(r)]\n\ndef dfs(row, col, d):\n    global best_dist, count\n    if d > best_dist:\n        return\n    if row == r - 1 and col == c - 1:\n        if d < best_dist:\n            best_dist = d\n            count = 1\n        elif d == best_dist:\n            count = (count + 1) % MOD\n        return\n    visited[row][col] = True\n    for dr, dc in ((-1, 0), (1, 0), (0, -1), (0, 1)):\n        nr, nc = row + dr, col + dc\n        if 0 <= nr < r and 0 <= nc < c and not visited[nr][nc] and grid[nr][nc] == '.':\n            dfs(nr, nc, d + 1)\n    visited[row][col] = False\n\ndfs(0, 0, 0)\nprint(count)\n",
            'time_limit_ms' => 1500,
        ];
    }

    public function smallInputs(): array
    {
        return [
            "3 3\n...\n.#.\n...\n",
            "3 4\n....\n..#.\n....\n",
            "1 1\n.\n",
            "3 3\n.#.\n##.\n...\n",
            "3 5\n.#...\n.#.#.\n...#.\n",
            "4 4\n....\n....\n....\n....\n",
        ];
    }

    public function largeInputs(): array
    {
        return [
            $this->buildGrid(71, 400, 400, 0),
            $this->buildGrid(72, 400, 400, 25),
            $this->buildGrid(73, 400, 400, 15),
        ];
    }

    public function solve(string $input): string
    {
        $tokens = preg_split('/\s+/', trim($input));
        $r = (int) $tokens[0];
        $c = (int) $tokens[1];
        $grid = implode('', array_slice($tokens, 2, $r));
        $n = $r * $c;
        $dist = array_fill(0, $n, -1);
        $ways = array_fill(0, $n, 0);
        $dist[0] = 0;
        $ways[0] = 1;
        $queue = [0];
        $head = 0;

        while ($head < count($queue)) {
            $u = $queue[$head++];
            $nd = $dist[$u] + 1;
            $wu = $ways[$u];
            $row = intdiv($u, $c);
            $col = $u % $c;

            $neighbors = [];

            if ($row > 0) {
                $neighbors[] = $u - $c;
            }

            if ($row + 1 < $r) {
                $neighbors[] = $u + $c;
            }

            if ($col > 0) {
                $neighbors[] = $u - 1;
            }

            if ($col + 1 < $c) {
                $neighbors[] = $u + 1;
            }

            foreach ($neighbors as $v) {
                if ($grid[$v] !== '.') {
                    continue;
                }

                if ($dist[$v] === -1) {
                    $dist[$v] = $nd;
                    $ways[$v] = $wu;
                    $queue[] = $v;
                } elseif ($dist[$v] === $nd) {
                    $ways[$v] = ($ways[$v] + $wu) % self::MOD;
                }
            }
        }

        return $ways[$n - 1]."\n";
    }

    private function buildGrid(int $seed, int $rows, int $cols, int $wallPercent): string
    {
        mt_srand($seed);
        $out = "{$rows} {$cols}\n";

        for ($r = 0; $r < $rows; $r++) {
            $line = '';

            for ($c = 0; $c < $cols; $c++) {
                if (($r === 0 && $c === 0) || ($r === $rows - 1 && $c === $cols - 1)) {
                    $line .= '.';
                } elseif ($wallPercent > 0 && mt_rand(1, 100) <= $wallPercent) {
                    $line .= '#';
                } else {
                    $line .= '.';
                }
            }

            $out .= $line."\n";
        }

        mt_srand();

        return $out;
    }
}
