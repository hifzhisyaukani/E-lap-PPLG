<?php

namespace App\Http\Controllers;

use App\Imports\TeacherImport;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;

use App\Models\Teacher;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables; // Wajib dipanggil

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        // Kalau request-nya dari AJAX (DataTables)
        if ($request->ajax()) {
            $data = Teacher::query();

            return DataTables::of($data)
                ->addIndexColumn() // Bikin nomor urut otomatis
                ->addColumn('action', function ($row) {
                    // Bikin tombol Edit & Hapus
                    // Tombol Edit ngirim data lewat atribut data-* biar gampang ditangkap Javascript
                    $btn = '<div class="d-flex justify-content-end align-items-center gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm rounded-3 btn-edit" 
                                    data-id="' . $row->id_teacher . '" 
                                    data-name="' . $row->name . '" 
                                    data-subject="' . $row->subject . '" 
                                    data-phone="' . $row->phone . '" 
                                    data-bs-toggle="modal" data-bs-target="#editGuruModal">
                                    Edit
                                </button>
                                <form action="' . route('guru.destroy', $row->id_teacher) . '" method="POST" onsubmit="return confirm(\'Yakin ingin menghapus data guru ini?\')">
                                    ' . csrf_field() . '
                                    ' . method_field("DELETE") . '
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-3">Hapus</button>
                                </form>
                            </div>';
                    return $btn;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('guru.index');
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:100', 'subject' => 'nullable|string|max:100', 'phone' => 'nullable|string|max:20']);
        Teacher::create($request->all());
        return redirect()->route('guru.index')->with('success', 'Data guru berhasil ditambahkan!');
    }

    public function update(Request $request, string $id)
    {
        $teacher = Teacher::findOrFail($id);
        $request->validate(['name' => 'required|string|max:100', 'subject' => 'nullable|string|max:100', 'phone' => 'nullable|string|max:20']);
        $teacher->update($request->all());
        return redirect()->route('guru.index')->with('success', 'Data guru berhasil diperbarui!');
    }

    public function destroy(string $id)
    {
        $teacher = Teacher::findOrFail($id);
        $teacher->delete();
        return redirect()->route('guru.index')->with('success', 'Data guru berhasil dihapus!');
    }

    public function downloadTemplate()
    {
        $templateData = [
            ['nama_guru' => 'Budi Santoso, S.Kom', 'mata_pelajaran' => 'Produktif PPLG', 'no_hp' => '081234567890'],
            ['nama_guru' => 'Siti Aminah, M.Pd', 'mata_pelajaran' => 'Bahasa Inggris', 'no_hp' => '089876543210'],
        ];

        return Excel::download(
            new class ($templateData) implements FromArray, WithHeadings, WithStrictNullComparison {
            private array $data;
            public function __construct(array $data)
            {
                $this->data = $data; }
            public function array(): array
            {
                return $this->data; }
            public function headings(): array
            {
                return ['nama_guru', 'mata_pelajaran', 'no_hp']; }
            },
            'template_import_guru.xlsx'
        );
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'mimes:xlsx,xls,csv']]);

        $import = new TeacherImport();
        Excel::import($import, $request->file('file'));

        $imported = $import->getImportedCount();
        $skipped = $import->getSkippedCount();
        $errors = $import->getErrors();

        $message = "Import selesai: {$imported} data berhasil ditambahkan";
        if ($skipped > 0) {
            $message .= ", {$skipped} data dilewati";
        }

        $response = redirect()->route('guru.index')->with('success', $message);

        if (!empty($errors)) {
            $errorMessage = 'Detail error: ' . implode('; ', array_slice($errors, 0, 10));
            if (count($errors) > 10) {
                $errorMessage .= ' ... dan ' . (count($errors) - 10) . ' error lainnya';
            }
            $response->with('import_errors', $errorMessage);
        }

        return $response;
    }
}