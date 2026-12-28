<?php

namespace App\Services;

use App\Models\FoodItem;

class FoodCareGuideService
{
    /**
     * @return array{storage: string, reheat: string, note: string}
     */
    public function forItem(?FoodItem $item): array
    {
        if (! $item) {
            return [
                'storage' => 'Simpan di wadah tertutup dan konsumsi secepatnya setelah diambil.',
                'reheat' => 'Panaskan merata hingga mengepul sebelum disantap.',
                'note' => 'Pastikan aroma dan tekstur masih normal.',
            ];
        }

        if ($item->is_mystery) {
            return [
                'storage' => 'Cek isi kotak setelah dibuka; pisahkan item basah dan kering di wadah bersih.',
                'reheat' => 'Sesuaikan dengan jenis isinya (kukus/teflon untuk lauk, oven/air fryer untuk roti).',
                'note' => 'Prioritaskan konsumsi menu berkuah atau bersantan lebih dulu.',
            ];
        }

        if ($item->item_type === 'durable') {
            return [
                'storage' => 'Simpan di suhu ruang sejuk atau wadah kedap udara hingga 1–2 hari.',
                'reheat' => 'Hangatkan sebentar di teflon/oven/microwave bila ingin tekstur lebih renyah.',
                'note' => 'Hindari terkena sinar matahari langsung atau lembap berlebih.',
            ];
        }

        return [
            'storage' => 'Jika belum langsung dimakan, masukkan ke chiller (kulkas) maks. 12–24 jam.',
            'reheat' => 'Panaskan kembali hingga suhu merata (microwave 1–2 menit atau kukus/teflon).',
            'note' => $item->is_donation
                ? 'Paket donasi: utamakan dibagikan/dikonsumsi pada hari yang sama.'
                : 'Buang jika muncul bau asam, berlendir, atau perubahan rasa.',
        ];
    }
}