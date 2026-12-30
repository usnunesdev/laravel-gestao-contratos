<?php

namespace App\Actions\Documents;

use App\Models\Contract;
use App\Models\Document;
use App\Models\Measurement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StoreContractDocument
{
    public function handle(User $actor, Contract $contract, UploadedFile $file, ?Measurement $measurement = null): Document
    {
        abort_unless($actor->hasAnyRole(['administrator', 'manager', 'inspector']), 403);
        abort_unless($actor->hasRole('administrator') || $actor->agency_id === $contract->agency_id, 403);

        if ($measurement !== null) {
            abort_unless($measurement->contract_id === $contract->getKey(), 422);
        }

        Validator::make(['file' => $file], ['file' => ['required', 'file', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:5120']])->validate();
        $mimeType = $file->getMimeType();
        $clientExtension = strtolower($file->getClientOriginalExtension());
        $signature = file_get_contents($file->getRealPath(), false, null, 0, 8);
        if (! is_string($signature)) {
            throw ValidationException::withMessages(['file' => 'Não foi possível identificar o conteúdo do arquivo.']);
        }

        $validSignatures = [
            'application/pdf' => ['extensions' => ['pdf'], 'signature' => str_starts_with($signature, '%PDF-')],
            'image/jpeg' => ['extensions' => ['jpg', 'jpeg'], 'signature' => str_starts_with($signature, "\xFF\xD8\xFF")],
            'image/png' => ['extensions' => ['png'], 'signature' => str_starts_with($signature, "\x89PNG\r\n\x1A\n")],
        ];
        if (! isset($validSignatures[$mimeType]) || ! in_array($clientExtension, $validSignatures[$mimeType]['extensions'], true) || ! $validSignatures[$mimeType]['signature']) {
            throw ValidationException::withMessages(['file' => 'O conteúdo não corresponde a um PDF, JPEG ou PNG aceito.']);
        }

        $path = $file->storeAs('contracts/'.$contract->getKey(), Str::uuid().'.'.$clientExtension, 'private');
        if ($path === false) {
            throw new RuntimeException('Não foi possível armazenar o arquivo.');
        }

        try {
            return DB::transaction(fn (): Document => Document::query()->create([
                'contract_id' => $contract->getKey(),
                'measurement_id' => $measurement?->getKey(),
                'uploaded_by' => $actor->getKey(),
                'disk' => 'private',
                'path' => $path,
                'original_name' => mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', basename($file->getClientOriginalName())) ?: 'documento', 0, 180),
                'mime_type' => $mimeType,
                'size_bytes' => $file->getSize(),
            ]));
        } catch (\Throwable $exception) {
            Storage::disk('private')->delete($path);
            throw $exception;
        }
    }
}
