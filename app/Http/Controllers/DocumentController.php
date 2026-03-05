<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Document;
use Illuminate\Support\Facades\Auth;

class DocumentController extends Controller
{
    public function getDocuments() {
        $user = Auth::user();
        $documents = Document::get();

        return view('documents.show', compact('documents'));
    }
}
