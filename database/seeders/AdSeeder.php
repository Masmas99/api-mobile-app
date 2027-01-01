<?php

namespace Database\Seeders;

use App\Models\Ad;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class AdSeeder extends Seeder
{
    /**
     * Seed the sample ads used by the mobile app home carousel.
     */
    public function run(): void
    {
        $ads = [
            [
                'category' => 'Pengumuman',
                'title' => 'Pembaruan Sistem Aplikasi Versi Terbaru',
                'summary' => 'Nikmati performa lebih cepat dan tampilan baru yang lebih nyaman digunakan.',
                'colors' => [[13, 110, 253], [102, 16, 242]],
            ],
            [
                'category' => 'Info Terbaru',
                'title' => 'Jadwal Pemeliharaan Server Terjadwal',
                'summary' => 'Pemeliharaan rutin dilakukan di luar jam sibuk untuk menjaga kestabilan layanan.',
                'colors' => [[25, 135, 84], [32, 201, 151]],
            ],
            [
                'category' => 'Tips',
                'title' => 'Jaga Keamanan Akun Anda Secara Berkala',
                'summary' => 'Pastikan password Anda kuat dan jangan bagikan kredensial kepada pihak lain.',
                'colors' => [[253, 126, 20], [214, 51, 132]],
            ],
            [
                'category' => 'Berita',
                'title' => 'Fitur Baru Akan Segera Hadir di Aplikasi',
                'summary' => 'Kami terus mengembangkan fitur baru sesuai kebutuhan Anda. Nantikan pembaruannya.',
                'colors' => [[32, 201, 151], [13, 110, 253]],
            ],
        ];

        foreach ($ads as $index => $ad) {
            $imagePath = 'ads/seed-'.($index + 1).'.png';

            $this->generateBanner($imagePath, $ad['category'], $ad['title'], $ad['colors']);

            Ad::query()->updateOrCreate(
                ['title' => $ad['title']],
                [
                    'category' => $ad['category'],
                    'summary' => $ad['summary'],
                    'image' => $imagePath,
                    'link' => null,
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Generate a simple gradient banner image for the seeded ad.
     *
     * @param  array{0: array{0: int, 1: int, 2: int}, 1: array{0: int, 1: int, 2: int}}  $colors
     */
    private function generateBanner(string $path, string $category, string $title, array $colors): void
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory('ads');

        $width = 1200;
        $height = 600;
        $image = imagecreatetruecolor($width, $height);

        [[$r1, $g1, $b1], [$r2, $g2, $b2]] = $colors;

        for ($x = 0; $x < $width; $x++) {
            $ratio = $x / $width;
            $color = imagecolorallocate(
                $image,
                (int) round($r1 + ($r2 - $r1) * $ratio),
                (int) round($g1 + ($g2 - $g1) * $ratio),
                (int) round($b1 + ($b2 - $b1) * $ratio),
            );
            imageline($image, $x, 0, $x, $height, $color);
        }

        $white = imagecolorallocate($image, 255, 255, 255);
        $overlay = imagecolorallocatealpha($image, 0, 0, 0, 80);
        imagefilledrectangle($image, 0, 0, $width, $height, $overlay);

        imagestring($image, 5, 60, 200, strtoupper($category), $white);
        imagestring($image, 5, 60, 250, substr($title, 0, 60), $white);
        imagestring($image, 3, 60, 300, 'Khusus API - Banner', $white);

        imagepng($image, $disk->path($path));
        imagedestroy($image);
    }
}
