<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JenisTugasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $usage = [
            'tugas' => (int) ($this->tugas_count ?? 0),
        ];

        return [
            'id'             => $this->id,
            'nama_tugas'     => $this->nama_tugas,
            'tipe_aktivitas' => $this->tipe_aktivitas,
            'deskripsi'      => $this->deskripsi,
            'estimasi_menit' => $this->estimasi_menit,
            'status'         => $this->status ?? 'active',
            'usage'          => $usage,
            'is_used'        => array_sum($usage) > 0,
        ];
    }
}