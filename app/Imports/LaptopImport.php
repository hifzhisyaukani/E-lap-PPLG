<?php

namespace App\Imports;

use App\Models\Laptop;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Validators\Failure;

class LaptopImport implements ToModel, WithBatchInserts, WithChunkReading, WithHeadingRow, WithValidation
{
    use Importable, SkipsFailures;

    protected int $importedCount = 0;

    protected int $skippedCount = 0;

    protected array $errors = [];

    public function model(array $row): ?Model
    {
        // Cek ID Barang (L001, L002, dst)
        $existingLaptop = Laptop::where('serial_number', $row['id_barang'])->first();

        if ($existingLaptop) {
            $this->skippedCount++;
            $this->errors[] = "Baris ID Barang {$row['id_barang']}: Sudah terdaftar di sistem";

            return null;
        }

        $this->importedCount++;

        return new Laptop([
            'asset_code' => Laptop::generateAssetCode(),
            'name' => $row['nama_barang'],
            'serial_number' => $row['id_barang'], // Disimpan ke kolom serial_number di DB
            'condition' => strtolower($row['kondisi']),
            'status' => strtolower($row['status']),
            'room' => $row['ruangan'] ?? null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_barang' => 'required|string|max:100',
            'id_barang' => 'required|string|max:100',
            'kondisi' => 'required|in:baik,kurang_baik,rusak',
            'status' => 'required|in:tersedia,dipinjam,ujian,maintenance',
            'ruangan' => 'nullable|string|max:100',
        ];
    }

    public function customValidationMessages()
    {
        return [
            'nama_barang.required' => 'Nama Barang wajib diisi',
            'id_barang.required' => 'ID Barang wajib diisi',
            'kondisi.required' => 'Kondisi wajib diisi (baik/kurang_baik/rusak)',
            'kondisi.in' => 'Penulisan kondisi salah',
            'status.required' => 'Status wajib diisi (tersedia/dipinjam/ujian/maintenance)',
            'status.in' => 'Penulisan status salah',
        ];
    }

    public function onFailure(Failure ...$failures)
    {
        foreach ($failures as $failure) {
            $this->skippedCount++;
            $row = $failure->row();
            $attribute = $failure->attribute();
            $errors = $failure->errors();
            $this->errors[] = "Baris {$row} kolom '{$attribute}': ".implode(', ', $errors);
        }
    }

    public function batchSize(): int
    {
        return 100;
    }

    public function chunkSize(): int
    {
        return 100;
    }

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }

    public function getSkippedCount(): int
    {
        return $this->skippedCount;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
