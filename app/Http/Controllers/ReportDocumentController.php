<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ServesReportFiles;
use App\Models\ReportDocument;
use App\Models\Report;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
class ReportDocumentController extends Controller
{
    use ServesReportFiles;
    
    public function index(Request $request)
    {
        $reportDocuments = ReportDocument::visibleTo($request->user())
            ->withTrashed($request->user()->role === 'admin') // only the admin sees deleted documents
            ->orderBy('document_id')
            ->paginate(20);
        return response()->json($reportDocuments);
    }

    public function store(Request $request)
    {
     $data = $request->validate([
        'report_id' => 'required|exists:reports,report_id',
        'document'  => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // بحد أقصى 5MB
    ]);
        abort_unless(Report::visibleTo($request->user())->whereKey($data['report_id'])->exists(), 404, 'Report not found');
      $path = $request->file('document')->store('report_documents', self::REPORT_FILES_DISK);

    $reportDocument = ReportDocument::create([
        'report_id'     => $data['report_id'],
        'document_url'  => $path,
    ]);
        return response()->json($reportDocument, 201);
    }


    public function show(Request $request, int $reportDocument)
    {
        $reportDocument = ReportDocument::visibleTo($request->user())
            ->withTrashed($request->user()->role === 'admin')
            ->findOrFail($reportDocument);
      return response()->json($reportDocument->load('report'));
    }

    /**
     * GET /report-documents/{id}/file: the document itself (pdf or image).
     * Same visibleTo as show(), so another supervisor's document is 404.
     */
    public function file(Request $request, int $reportDocument)
    {
        $reportDocument = ReportDocument::visibleTo($request->user())
            ->withTrashed($request->user()->role === 'admin')
            ->findOrFail($reportDocument);
        return $this->reportFileResponse($reportDocument->document_url);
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
                Storage::disk(self::REPORT_FILES_DISK)->delete($reportDocument->document_url);
            }
            $data['document_url'] = $request->file('document')->store('report_documents', self::REPORT_FILES_DISK);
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
        $isAdmin = $request->user()->role === 'admin';
        $reportDocument = ReportDocument::visibleTo($request->user())
            ->withTrashed($isAdmin)
            ->findOrFail($reportDocument);

        $document = DB::transaction(function () use ($reportDocument, $isAdmin) {
            // the visit stays locked until the end, so an approve at the same moment waits
            $visit = Visit::lockForUpdate()->findOrFail($reportDocument->report->visit_id);

            // read it again with a lock: an admin may have moved it to another report
            $document = ReportDocument::withTrashed($isAdmin)
                ->where('report_id', $reportDocument->report_id)
                ->lockForUpdate()
                ->find($reportDocument->document_id);
            abort_if($document === null, 404, 'Document not found');

            // one that is already soft deleted is not part of the approved report
            abort_if($visit->status === 'submitted' && ! $document->trashed(), 409, 'An approved report keeps its photos and documents');

            if ($isAdmin) {
                $document->forceDelete(); // for good, also when it was soft deleted before
            } else {
                $document->delete(); // soft delete: the row gets deleted_at, and the file stays
            }

            return $document;
        });

        if ($isAdmin) {
            Storage::disk(self::REPORT_FILES_DISK)->delete($document->document_url);
        }

        return response()->json(null, 204);
    }
}
