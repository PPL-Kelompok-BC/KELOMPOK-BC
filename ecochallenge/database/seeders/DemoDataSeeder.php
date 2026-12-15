<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\Streak;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh untuk demo dan tangkapan layar Jira (artikel dan riwayat klaim).
 * Dijalankan terpisah: php artisan db:seed --class=DemoDataSeeder
 * Aman dijalankan berulang kali karena memakai updateOrInsert / updateOrCreate.
 */
class DemoDataSeeder extends Seeder
{
    /** Akun mahasiswa contoh untuk melihat riwayat klaim. */
    private const STUDENT_EMAIL = 'mahasiswa.contoh@ecochallenge.test';

    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->orderBy('id')->first();

        if ($admin === null) {
            $this->call(DatabaseSeeder::class);
            $admin = User::where('role', User::ROLE_ADMIN)->orderBy('id')->firstOrFail();
        }

        $this->seedArticles($admin);
        $this->seedStudentHistory($admin);
    }

    private function seedArticles(User $admin): void
    {
        $articles = [
            ['hemat-listrik-di-kos', 'Hemat Listrik di Kos Tanpa Ribet', 'Cara mudah menurunkan pemakaian listrik sehari-hari.', 'Cabut charger yang tidak dipakai, matikan lampu dan kipas saat keluar kamar, dan pilih lampu LED. Kebiasaan kecil ini menurunkan tagihan sekaligus emisi karbon dari listrik.', 9],
            ['bawa-botol-minum-sendiri', 'Alasan Kamu Perlu Membawa Botol Minum Sendiri', 'Satu botol isi ulang menggantikan ratusan botol plastik.', 'Botol plastik sekali pakai butuh ratusan tahun untuk terurai. Dengan membawa botol sendiri, kamu mengurangi sampah dan biasanya juga menghemat uang jajan.', 8],
            ['memilah-sampah-organik-anorganik', 'Memilah Sampah Organik dan Anorganik', 'Panduan singkat membedakan jenis sampah di rumah.', 'Sampah organik seperti sisa makanan bisa dijadikan kompos, sedangkan anorganik seperti plastik dan kertas dapat didaur ulang. Siapkan dua wadah berbeda agar pemilahan jadi kebiasaan.', 7],
            ['jalan-kaki-untuk-jarak-dekat', 'Jalan Kaki untuk Jarak Dekat', 'Tujuan di bawah satu kilometer lebih baik ditempuh dengan berjalan.', 'Berjalan kaki tidak menghasilkan emisi dan baik untuk kesehatan. Coba ganti motor dengan jalan kaki untuk ke warung, fotokopi, atau kantin kampus.', 6],
            ['naik-transportasi-umum', 'Naik Transportasi Umum Itu Hemat dan Hijau', 'Satu bus bisa menggantikan puluhan kendaraan pribadi.', 'Transportasi umum mengurangi kemacetan dan emisi per orang. Gunakan aplikasi peta untuk melihat rute bus, angkot, atau kereta menuju kampus.', 5],
            ['kurangi-plastik-sekali-pakai', 'Kurangi Plastik Sekali Pakai', 'Kantong, sedotan, dan kemasan makanan adalah sumber sampah terbesar.', 'Bawa tas belanja sendiri, tolak sedotan plastik, dan bawa kotak makan. Langkah ini sederhana tetapi dampaknya terasa bila dilakukan banyak orang.', 4],
            ['manfaat-menanam-tanaman-kecil', 'Manfaat Menanam Tanaman Kecil di Kamar', 'Tanaman kecil membuat ruangan lebih segar.', 'Tanaman hias di dekat jendela membantu menyegarkan udara dan membuat suasana belajar lebih nyaman. Pilih yang mudah dirawat seperti lidah mertua atau sirih gading.', 3],
            ['belanja-bijak-kurangi-limbah-makanan', 'Belanja Bijak, Kurangi Limbah Makanan', 'Sepertiga makanan di dunia terbuang sia-sia.', 'Buat daftar belanja, simpan bahan makanan dengan benar, dan habiskan makanan yang sudah diambil. Limbah makanan menghasilkan gas metana yang ikut memanaskan bumi.', 2],
            ['mengenal-jejak-karbon', 'Mengenal Jejak Karbon Harian', 'Setiap aktivitas punya jejak karbon yang bisa diperkirakan.', 'Jejak karbon adalah jumlah gas rumah kaca dari aktivitas kita, misalnya perjalanan, listrik, dan makanan. Dengan mengenalnya, kita bisa memilih kebiasaan yang lebih ringan bagi bumi.', 1],
        ];

        foreach ($articles as [$slug, $title, $excerpt, $content, $daysAgo]) {
            DB::table('articles')->updateOrInsert(
                ['slug' => $slug],
                [
                    'author_id' => $admin->id,
                    'title' => $title,
                    'excerpt' => $excerpt,
                    'content' => $content,
                    'thumbnail_path' => null,
                    'is_published' => true,
                    'published_at' => now()->subDays($daysAgo),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        // Satu draf yang tidak boleh tampil di daftar artikel (TC-35-05).
        DB::table('articles')->updateOrInsert(
            ['slug' => 'draf-belum-terbit'],
            [
                'author_id' => $admin->id,
                'title' => 'Draf Artikel yang Belum Terbit',
                'excerpt' => 'Artikel ini masih draf.',
                'content' => 'Isi draf yang belum boleh dibaca mahasiswa.',
                'thumbnail_path' => null,
                'is_published' => false,
                'published_at' => null,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    private function seedStudentHistory(User $admin): void
    {
        $student = User::updateOrCreate(
            ['email' => self::STUDENT_EMAIL],
            [
                'name' => 'Mahasiswa Contoh',
                'username' => 'mahasiswa_contoh',
                'password' => 'Mahasiswa123!',
                'role' => User::ROLE_MAHASISWA,
                'is_active' => true,
            ]
        );

        $challenges = DB::table('challenges')->orderBy('id')->get()->values();

        if ($challenges->isEmpty()) {
            return;
        }

        // [hari lalu, urutan challenge, status, alasan pembatalan]
        $plan = [
            [11, 0, Claim::STATUS_APPROVED, null],
            [10, 1, Claim::STATUS_APPROVED, null],
            [9, 2, Claim::STATUS_REJECTED, 'Foto tidak menunjukkan aktivitas yang diminta.'],
            [8, 3, Claim::STATUS_APPROVED, null],
            [7, 0, Claim::STATUS_APPROVED, null],
            [6, 2, Claim::STATUS_APPROVED, null],
            [5, 1, Claim::STATUS_REJECTED, 'Foto buram dan tidak terbaca.'],
            [4, 3, Claim::STATUS_APPROVED, null],
            [3, 0, Claim::STATUS_APPROVED, null],
            [2, 1, Claim::STATUS_APPROVED, null],
            [1, 2, Claim::STATUS_APPROVED, null],
            [0, 3, Claim::STATUS_PENDING, null],
        ];

        $totalPoints = 0;
        $lastApproved = null;

        foreach ($plan as [$daysAgo, $index, $status, $reason]) {
            $challenge = $challenges[$index % $challenges->count()];
            $date = now()->subDays($daysAgo)->startOfDay();
            $approved = $status === Claim::STATUS_APPROVED;

            // whereDate supaya aman di MySQL maupun SQLite.
            $claim = Claim::where('user_id', $student->id)
                ->where('challenge_id', $challenge->id)
                ->whereDate('claim_date', $date->toDateString())
                ->first() ?? new Claim([
                    'user_id' => $student->id,
                    'challenge_id' => $challenge->id,
                    'claim_date' => $date->toDateString(),
                ]);

            $claim->fill(
                [
                    'proof_path' => null,
                    'photo_hash' => null,
                    'photo_taken_at' => $date->copy()->setTime(9, 0),
                    'needs_review' => $status === Claim::STATUS_PENDING,
                    'status' => $status,
                    'points_awarded' => $approved ? $challenge->points : 0,
                    'co2e_awarded_gram' => $approved ? $challenge->estimated_co2e_gram : 0,
                    'reviewed_by' => $status === Claim::STATUS_PENDING ? null : $admin->id,
                    'reviewed_at' => $status === Claim::STATUS_PENDING ? null : $date->copy()->setTime(15, 0),
                    'cancel_reason' => $reason,
                ]
            )->save();

            if ($approved) {
                $totalPoints += $challenge->points;
                $lastApproved = $date;
            }
        }

        $student->forceFill(['total_points' => $totalPoints])->save();

        // Streak: hitung hari berturut-turut yang berakhir di klaim diterima terakhir.
        $approvedDates = Claim::where('user_id', $student->id)
            ->where('status', Claim::STATUS_APPROVED)
            ->orderByDesc('claim_date')
            ->pluck('claim_date')
            ->map(fn ($d) => $d->toDateString())
            ->all();

        $current = 0;
        $cursor = $lastApproved;
        while ($cursor !== null && in_array($cursor->toDateString(), $approvedDates, true)) {
            $current++;
            $cursor = $cursor->copy()->subDay();
        }

        Streak::updateOrCreate(
            ['user_id' => $student->id],
            [
                'current_streak' => $current,
                'longest_streak' => max($current, 3),
                'last_active_date' => $lastApproved?->toDateString(),
            ]
        );
    }
}
