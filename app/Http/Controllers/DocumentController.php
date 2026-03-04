<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Document;

class DocumentController extends Controller
{
    public function fetchAllDocuments() {
        $documents = Document::get();

        return response()->json($documents);
    }
}
