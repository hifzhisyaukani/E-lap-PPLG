<?php

namespace App\Imports;

use App\Models\Teacher;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Validators\Failure;

class TeacherImport implements ToModel, WithHeadingRow, WithValidation, WithBatchInserts, WithChunkReading
{
    use Importable, SkipsFailures;

    protected int $importedCount = 0;
    protected int $skippedCount = 0;
    protected array $errors = [];

    public function model(array $row): ?Model
    {
        // Cek apakah guru dengan nama yang sama persis sudah ada
        $existingTeacher = Teacher::where('name', $row['nama_guru'])->first();

        if ($existingTeacher) {
            $this->skippedCount++;
            $this->errors[] = "Baris Nama {$row['nama_guru']}: Sudah terdaftar di sistem";
            return null;
        }

        $this->importedCount++;

        return new Teacher([
            'name' => $row['nama_guru'],
            'subject' => $row['mata_pelajaran'] ?? null,
            'phone' => $row['no_hp'] ?? null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_guru' => 'required|string|max:100',
            'mata_pelajaran' => 'nullable|string|max:100',
            'no_hp' => 'nullable',
        ];
    }

    public function customValidationMessages()
    {
        return [
            'nama_guru.required' => 'Nama Guru wajib diisi',
        ];
    }

    public function onFailure(Failure ...$failures)
    {
        foreach ($failures as $failure) {
            $this->skippedCount++;
            $row = $failure->row();
            $attribute = $failure->attribute();
            $errors = $failure->errors();
            $this->errors[] = "Baris {$row} kolom '{$attribute}': " . implode(', ', $errors);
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