<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FindsInspectorEmployee;
use App\Http\Controllers\Concerns\ServesReportFiles;
use App\Models\ReportDocument;
use App\Models\ReportPhoto;
use Illuminate\Http\Request;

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
        $path = $data['photo']->store('report_photos', self::REPORT_FILES_DISK);
        $photo = ReportPhoto::create(['report_id' => $report->report_id, 'photo_url' => $path]);

        return response()->json($photo, 201);
    }

    public function addDocument(Request $request, int $visit)
    {
        $report = $this->reportForVisit($request, $visit);
        $data = $request->validate([
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
        $path = $data['document']->store('report_documents', self::REPORT_FILES_DISK);
        $document = ReportDocument::create(['report_id' => $report->report_id, 'document_url' => $path]);

        return response()->json($document, 201);
    }

    // GET /visits/{visit}/report/photos/{photo}/file: only a photo of this
    // inspector's own visit; any other id is 404.
    public function photoFile(Request $request, int $visit, int $reportPhoto)
    {
        $photo = $this->reportForVisit($request, $visit)->photos()->findOrFail($reportPhoto);

        return $this->reportFileResponse($photo->photo_url);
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
