<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Ad',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'category', type: 'string', example: 'Pengumuman'),
        new OA\Property(property: 'title', type: 'string', example: 'Pembaruan Sistem Aplikasi Versi Terbaru'),
        new OA\Property(property: 'summary', type: 'string', example: 'Nikmati performa lebih cepat dan tampilan baru yang lebih nyaman digunakan.'),
        new OA\Property(property: 'image', type: 'string', format: 'uri', example: 'http://localhost:8000/storage/ads/seed-1.png'),
        new OA\Property(property: 'link', type: 'string', format: 'uri', nullable: true, example: 'https://example.com/promo'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
        new OA\Property(property: 'date', type: 'string', example: 'Hari ini'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ],
)]
class AdResource extends JsonResource
{
    /**
     * Indonesian short month names matching the mobile app date format.
     *
     * @var array<int, string>
     */
    private const MONTHS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'title' => $this->title,
            'summary' => $this->summary,
            'image' => $this->image ? asset('storage/'.ltrim($this->image, '/')) : null,
            'link' => $this->link,
            'is_active' => $this->is_active,
            'date' => $this->dateLabel(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /**
     * Human readable date label like the mobile app carousel.
     */
    private function dateLabel(): string
    {
        $date = $this->created_at;

        if (! $date) {
            return '-';
        }

        if ($date->isToday()) {
            return 'Hari ini';
        }

        return $date->day.' '.self::MONTHS[$date->month].' '.$date->year;
    }
}
