<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PerusahaanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'nama_perusahaan' => $this->nama_perusahaan,
            'npwp'            => $this->npwp,
            'nama_npwp'       => $this->nama_npwp,
            'alamat_npwp'     => $this->alamat_npwp,
            'alamat'          => $this->alamat,
            'logo'            => $this->logo,
            'kontak'          => $this->kontak,
            'email'           => $this->email,
        ];
    }
}