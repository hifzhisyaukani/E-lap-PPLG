<?php

namespace App\Http\Controllers;


use App\Models\Student;
use App\Models\Major;
use App\Imports\StudentImport;
use Illuminate\Http\Request;
// use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Yajra\DataTables\Facades\DataTables;


class StudentController extends Controller
{


    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = \App\Models\Student::with('major');

            // Filter Rombel
            if ($request->filled('rombel')) {
                $query->where('rombel', $request->rombel);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    $btn = '<div class="d-flex justify-content-end align-items-center gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm rounded-3 btn-edit" 
                                    data-id="' . $row->id_student . '" 
                                    data-nis="' . $row->nis . '" 
                                    data-name="' . $row->name . '" 
                                    data-id_major="' . $row->id_major . '" 
                                    data-rombel="' . $row->rombel . '" 
                                    data-bs-toggle="modal" data-bs-target="#editSiswaModal">
                                    Edit
                                </button>
                                <form action="' . route('siswa.destroy', $row->id_student) . '" method="POST" onsubmit="return confirm(\'Yakin ingin menghapus data siswa ini?\')">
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

        $majors = \App\Models\Major::all();
        return view('siswa.index', compact('majors'));
    }

    public function create()
    {
        $majors = Major::all();
        return view('siswa.create', compact('majors'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nis' => 'required|unique:students,nis',
            'name' => 'required|string|max:100',
            'id_major' => 'required|exists:majors,id_major',
            'rombel' => 'required|string|max:50',
        ]);

        Student::create($request->all());

        return redirect()->route('siswa.index')->with('success', 'Data siswa berhasil ditambahkan!');
    }

    public function edit(string $id)
    {
        $student = Student::findOrFail($id);
        $majors = Major::all();
        return view('siswa.edit', compact('student', 'majors'));
    }

    public function update(Request $request, string $id)
    {
        $student = Student::findOrFail($id);

        $request->validate([
            'nis' => 'required|unique:students,nis,' . $id . ',id_student',
            'name' => 'required|string|max:100',
            'id_major' => 'required|exists:majors,id_major',
            'rombel' => 'required|string|max:50',
        ]);

        $student->update($request->all());

        return redirect()->route('siswa.index')->with('success', 'Data siswa berhasil diperbarui!');
    }

    public function destroy(string $id)
    {
        $student = Student::findOrFail($id);
        $student->delete();

        return redirect()->route('siswa.index')->with('success', 'Data siswa berhasil dihapus!');
    }

    public function downloadTemplate()
    {
        $templateData = [
            ['nis' => '11111111', 'nama' => 'Budi Santoso', 'jurusan' => 'PPLG', 'rombel' => 'XII PPLG 1'],
            ['nis' => '22222222', 'nama' => 'Siti Rahayu', 'jurusan' => 'PPLG', 'rombel' => 'XII PPLG 2'],
            ['nis' => '33333333', 'nama' => 'Ahmad Fauzi', 'jurusan' => 'PPLG', 'rombel' => 'XI PPLG 1'],
        ];

        return Excel::download(
            new class ($templateData) implements FromArray, WithHeadings, WithStrictNullComparison {
            private array $data;

            public function __construct(array $data)
            {
                $this->data = $data;
            }

            public function array(): array
            {
                return $this->data;
            }

            public function headings(): array
            {
                return ['nis', 'nama', 'jurusan', 'rombel'];
            }
            },
            'template_import_siswa.xlsx'
        );
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'mimes:xlsx,xls,csv'],
        ]);

        $import = new StudentImport();

        Excel::import($import, $request->file('file'));

        $imported = $import->getImportedCount();
        $skipped = $import->getSkippedCount();
        $errors = $import->getErrors();

        $message = "Import selesai: {$imported} data berhasil ditambahkan";

        if ($skipped > 0) {
            $message .= ", {$skipped} data dilewati";
        }

        $response = redirect()->route('siswa.index')->with('success', $message);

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
