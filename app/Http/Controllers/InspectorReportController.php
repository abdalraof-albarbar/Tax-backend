<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FindsInspectorEmployee;
use App\Http\Controllers\Concerns\ServesReportFiles;
use App\Models\ReportDocument;
use App\Models\ReportPhoto;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InspectorReportController extends Controller
{
    use FindsInspectorEmployee;
    use ServesReportFiles;

    public function addPhoto(Request $request, int $visit)
    {
        $report = $this->reportForVisit($request, $visit);
        $data = $request->validate([
            'photo' => 'required|file|mimes:jpg,jpeg,png|max:5120',
        ]);

        $photo = DB::transaction(function () use ($report, $data) {
            // the visit stays locked until the end, so a cancel at the same moment waits
            $visit = Visit::lockForUpdate()->findOrFail($report->visit_id);
            abort_if($visit->status !== 'started', 409, 'This visit is not started');

            $path = $data['photo']->store('report_photos', self::REPORT_FILES_DISK);

            return ReportPhoto::create(['report_id' => $report->report_id, 'photo_url' => $path]);
        });

        return response()->json($photo, 201);
    }

    public function addDocument(Request $request, int $visit)
    {
        $report = $this->reportForVisit($request, $visit);
        $data = $request->validate([
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $document = DB::transaction(function () use ($report, $data) {
            // the visit stays locked until the end, so a cancel at the same moment waits
            $visit = Visit::lockForUpdate()->findOrFail($report->visit_id);
            abort_if($visit->status !== 'started', 409, 'This visit is not started');

            $path = $data['document']->store('report_documents', self::REPORT_FILES_DISK);

            return ReportDocument::create(['report_id' => $report->report_id, 'document_url' => $path]);
        });

        return response()->json($document, 201);
    }

    // Soft delete: it is hidden from the inspector and the supervisor, and the file stays
    public function deletePhoto(Request $request, int $visit, int $reportPhoto)
    {
        $report = $this->reportForVisit($request, $visit);

        DB::transaction(function () use ($report, $reportPhoto) {
            // the visit stays locked until the end, so a cancel at the same moment waits
            $visit = Visit::lockForUpdate()->findOrFail($report->visit_id);
            abort_if($visit->status !== 'started', 409, 'This visit is not started');

            $report->photos()->findOrFail($reportPhoto)->delete();
        });

        return response()->json(null, 204);
    }

    // GET /visits/{visit}/report/photos/{photo}/file: only a photo of this
    // inspector's own visit; any other id is 404.
    public function photoFile(Request $request, int $visit, int $reportPhoto)
    {
        $photo = $this->reportForVisit($request, $visit)->photos()->findOrFail($reportPhoto);

        return $this->reportFileResponse($photo->photo_url);
    }

    // Soft delete: it is hidden from the inspector and the supervisor, and the file stays
    public function deleteDocument(Request $request, int $visit, int $reportDocument)
    {
        $report = $this->reportForVisit($request, $visit);

        DB::transaction(function () use ($report, $reportDocument) {
            // the visit stays locked until the end, so a cancel at the same moment waits
            $visit = Visit::lockForUpdate()->findOrFail($report->visit_id);
            abort_if($visit->status !== 'started', 409, 'This visit is not started');

            $report->documents()->findOrFail($reportDocument)->delete();
        });

        return response()->json(null, 204);
    }

    public function documentFile(Request $request, int $visit, int $reportDocument)
    {
        $document = $this->reportForVisit($request, $visit)->documents()->findOrFail($reportDocument);

        return $this->reportFileResponse($document->document_url);
    }

    private function reportForVisit(Request $request, int $visit)
    {
        $found = $this->employee($request)->visits()->findOrFail($visit);
        $report = $found->report;

        abort_if($report === null, 404, 'This visit has no report yet');

        return $report;
    }
}
