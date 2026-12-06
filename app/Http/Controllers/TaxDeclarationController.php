<?php

namespace App\Http\Controllers;

use App\Models\TaxDeclaration;
use Illuminate\Http\Request;

class TaxDeclarationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
          $query = TaxDeclaration::query();
     $taxDeclarations = $query->orderBy('declaration_id')->paginate(20);
        return response()->json($taxDeclarations);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(TaxDeclaration $taxDeclaration)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TaxDeclaration $taxDeclaration)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TaxDeclaration $taxDeclaration)
    {
        //
    }
}
