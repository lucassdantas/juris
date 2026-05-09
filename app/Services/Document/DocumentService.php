<?php

namespace App\Services\Document;

use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DocumentService
{
    public function upload(UploadedFile $file, array $data, User $user): Document
    {
    $path =$file->store("workspaces/{$user->workspace_id}/processes/{$data['process_id']}", config('filesystems.default'));

        return Document::create([
            ...$data,
            'workspace_id' => $user->workspace_id,
            'uploaded_by' => $user->id,
            'file_path' => $path,
            'file_disk' => config('filesystems.default'),
            'file_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
        ]);
    }
}
