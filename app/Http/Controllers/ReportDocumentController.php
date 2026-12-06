<?php

namespace App\Http\Controllers;

use App\Models\ReportDocument;
use Illuminate\Http\Request;

class ReportDocumentController extends Controller
{
    
    public function index()
    {
          $query = ReportDocument::query();
     $reportDocuments = $query->orderBy('id')->paginate(20);
        return response()->json($reportDocuments);
    }

    public function store(Request $request)
    {
     $data = $request->validate([
        'report_id' => 'required|exists:reports,id',
        'document'  => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // بحد أقصى 5MB
    ]);
      $path = $request->file('document')->store('report_documents', 'public');

    $reportDocument = ReportDocument::create([
        'report_id'     => $data['report_id'],
        'document_path' => $path,
    ]);
        return response()->json($reportDocument, 201);
    }


    public function show(ReportDocument $reportDocument)
    {
      return response()->json($reportDocument->load('report'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ReportDocument $reportDocument)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ReportDocument $reportDocument)
    {
        //
    }
}
