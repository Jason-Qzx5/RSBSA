<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\File;

class FileController extends Controller
{
    public function uploadForm()
    {
        return view('upload');
    }

    public function uploadFile(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:102400',
        ]);

        $uploadedFile = $request->file('file');
        $fileName = $uploadedFile->getClientOriginalName();
        $path = $uploadedFile->store('public/uploads');

        File::create([
            'file_name' => $fileName,
            'file_path' => $path,
        ]);

        return redirect()->route('files.index')->with('success', 'File uploaded successfully!');
    }

    public function listFiles()
    {
        $files = File::orderBy('created_at', 'desc')->get();
        return view('files', compact('files'));
    }

    public function deleteFile($id)
    {
        $file = File::findOrFail($id);
        
        if (Storage::exists($file->file_path)) {
            Storage::delete($file->file_path);
        }
        
        $file->delete();

        return redirect()->route('files.index')->with('success', 'File deleted successfully!');
    }

    public function downloadFile($id)
    {
        $file = File::findOrFail($id);
        
        if (!Storage::exists($file->file_path)) {
            return redirect()->route('files.index')->with('error', 'File not found!');
        }

        return Storage::download($file->file_path, $file->file_name);
    }
}
