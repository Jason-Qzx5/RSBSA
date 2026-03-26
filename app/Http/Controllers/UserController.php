<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\File;

class UserController extends Controller
{
    public function home()
    {
        return view('user.home');
    }

    public function listFiles()
    {
        $files = File::orderBy('created_at', 'desc')->get();
        return view('user.files', compact('files'));
    }

    public function downloadFile($id)
    {
        $file = File::findOrFail($id);
        
        if (!Storage::exists($file->file_path)) {
            return redirect()->route('user.files')->with('error', 'File not found!');
        }

        return Storage::download($file->file_path, $file->file_name);
    }
}
