<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BankRequest;
use App\Http\Resources\BankResource;
use App\Models\Bank;
use Illuminate\Http\JsonResponse;

class BankController extends Controller
{
    public function index()
    {
        return BankResource::collection(Bank::orderByDesc('id')->get());
    }

    public function store(BankRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_at'] = now();
        $bank = Bank::create($data);

        return (new BankResource($bank))
            ->additional(['message' => 'Data bank berhasil ditambahkan'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): BankResource
    {
        return new BankResource(Bank::findOrFail($id));
    }

    public function update(BankRequest $request, int $id): BankResource
    {
        $bank = Bank::findOrFail($id);
        $bank->update($request->validated());

        return (new BankResource($bank))
            ->additional(['message' => 'Data bank berhasil diperbarui']);
    }

    public function destroy(int $id): JsonResponse
    {
        Bank::findOrFail($id)->delete();

        return response()->json(['message' => 'Data bank berhasil dihapus']);
    }
}