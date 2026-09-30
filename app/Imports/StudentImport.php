<?php

namespace App\Imports;

use App\Models\Major;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
//ini untuk performa
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
//ini untuk import
use Maatwebsite\Excel\Concerns\Importable;
//ini untuk error
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Validators\Failure;

class StudentImport implements ToModel, WithHeadingRow, WithValidation, WithBatchInserts, WithChunkReading
{
    use Importable, SkipsFailures;

    protected int $importedCount = 0;
    protected int $skippedCount = 0;
    protected array $errors = [];

    public function model(array $row): ?\Illuminate\Database\Eloquent\Model
    {
        $major = Major::where('name_major', $row['jurusan'])->first();

        if (!$major) {
            $this->skippedCount++;
            $this->errors[] = "Baris NIS {$row['nis']}: Jurusan '{$row['jurusan']}' tidak ditemukan";
            return null;
        }

        $existingStudent = Student::where('nis', $row['nis'])->first();

        if ($existingStudent) {
            $this->skippedCount++;
            $this->errors[] = "Baris NIS {$row['nis']}: NIS sudah terdaftar (Nama: {$existingStudent->name})";
            return null;
        }

        $this->importedCount++;

        return new Student([
            'nis' => $row['nis'],
            'name' => $row['nama'],
            'id_major' => $major->id_major,
            'rombel' => $row['rombel'],
        ]);
    }

    public function rules(): array
    {
        return [
            'nis' => 'required|max:8',
            'nama' => 'required|string|max:100',
            'jurusan' => 'required|string|max:100',
            'rombel' => 'required|string|max:50',
        ];
    }

    public function customValidationMessages()
    {
        return [
            'nis.required' => 'NIS wajib diisi',
            'nama.required' => 'Nama wajib diisi',
            'jurusan.required' => 'Jurusan wajib diisi',
            'rombel.required' => 'Rombel wajib diisi',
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