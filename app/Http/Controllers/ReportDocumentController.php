<?php

namespace App\Http\Controllers;

use App\Models\ReportDocument;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class ReportDocumentController extends Controller
{
    
    public function index(Request $request)
    {
        $reportDocuments = ReportDocument::visibleTo($request->user())->orderBy('document_id')->paginate(20);
        return response()->json($reportDocuments);
    }

    public function store(Request $request)
    {
     $data = $request->validate([
        'report_id' => 'required|exists:reports,report_id',
        'document'  => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // بحد أقصى 5MB
    ]);
        abort_unless(Report::visibleTo($request->user())->whereKey($data['report_id'])->exists(), 404, 'Report not found');
      $path = $request->file('document')->store('report_documents', 'public');

    $reportDocument = ReportDocument::create([
        'report_id'     => $data['report_id'],
        'document_url'  => $path,
    ]);
        return response()->json($reportDocument, 201);
    }


    public function show(Request $request, int $reportDocument)
    {
        $reportDocument = ReportDocument::visibleTo($request->user())->findOrFail($reportDocument);
      return response()->json($reportDocument->load('report'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $reportDocument)
    {
        $reportDocument = ReportDocument::visibleTo($request->user())->findOrFail($reportDocument);
        $data = $request->validate([
            'report_id' => 'sometimes|required|exists:reports,report_id',
            'document'  => 'sometimes|required|file|mimes:pdf,jpg,jpeg,png|max:5120', // بحد أقصى 5MB
        ]);

        if (isset($data['report_id'])) {
            abort_unless(Report::visibleTo($request->user())->whereKey($data['report_id'])->exists(), 404, 'Report not found');
        }

        if ($request->hasFile('document')) {
            // حذف الملف القديم إذا كان موجودًا
            if ($reportDocument->document_url) {
                Storage::disk('public')->delete($reportDocument->document_url);
            }
            $data['document_url'] = $request->file('document')->store('report_documents', 'public');
        }
        unset($data['document']);

        $reportDocument->update($data);
        return response()->json($reportDocument);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $reportDocument)
    {
        $reportDocument = ReportDocument::visibleTo($request->user())->findOrFail($reportDocument);
        Storage::disk('public')->delete($reportDocument->document_url);
        $reportDocument->delete();
        return response()->json(null, 204);
    }
}
