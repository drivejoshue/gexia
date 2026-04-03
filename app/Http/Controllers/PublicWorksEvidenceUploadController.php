<?php

namespace App\Http\Controllers;

use App\Services\History\ProcedureHistoryService;
use App\Services\Procedures\WorksEvidenceService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PublicWorksEvidenceUploadController extends Controller
{
    public function show(string $token, WorksEvidenceService $service)
    {
        $payload = $service->getPublicUploadPayloadForView($token);

        return view('public.works-evidence-upload', [
            'link' => $payload['link'],
            'documents' => $payload['documents'],
            'canUpload' => $payload['can_upload'],
            'requiredPending' => $payload['required_pending'],
            'allRequiredUploaded' => $payload['all_required_uploaded'],
            'isClosed' => $payload['is_closed'],
        ]);
    }

    public function store(
        Request $request,
        string $token,
        WorksEvidenceService $service,
        ProcedureHistoryService $history
    ) {
        $payload = $service->getPublicUploadPayloadOrFail($token);
        $documents = collect($payload['documents'] ?? []);

        if ($documents->isEmpty()) {
            throw ValidationException::withMessages([
                'files' => 'Este enlace no tiene documentos habilitados para carga pública.',
            ]);
        }

        $rules = [];
        $messages = [];

        foreach ($documents as $doc) {
            $key = (string) ($doc['document_key'] ?? '');
            if ($key === '') {
                continue;
            }

            $rules["files.$key"] = ['nullable', 'file', 'max:30720'];

            $label = (string) ($doc['name'] ?? $key);
            $messages["files.$key.file"] = "El archivo de {$label} no es válido.";
            $messages["files.$key.max"] = "El archivo de {$label} excede el tamaño máximo permitido (30 MB).";
        }

        $request->validate($rules, $messages);

        $files = (array) ($request->file('files') ?? []);
        $uploaded = 0;

        foreach ($documents as $doc) {
            $key = (string) ($doc['document_key'] ?? '');

            if ($key === '' || !array_key_exists($key, $files) || empty($files[$key])) {
                continue;
            }

            $service->savePublicStageDocumentFromLink(
                token: $token,
                documentKey: $key,
                file: $files[$key],
                history: $history,
            );

            $uploaded++;
        }

        if ($uploaded === 0) {
            throw ValidationException::withMessages([
                'files' => 'Selecciona al menos un archivo para enviar.',
            ]);
        }

        $freshPayload = $service->getPublicUploadPayloadForView($token);
        $requiredPending = (int) ($freshPayload['required_pending'] ?? 0);

        $message = $uploaded === 1
            ? 'Se envió 1 archivo correctamente.'
            : "Se enviaron {$uploaded} archivos correctamente.";

        if ($requiredPending > 0) {
            $message .= " Aún faltan {$requiredPending} requeridos por subir.";
        } else {
            $message .= ' Ya están cargados todos los requeridos. Ahora puedes finalizar y salir.';
        }

        return redirect()
            ->route('public.works-evidence.show', ['token' => $token])
            ->with('ok', $message);
    }

    public function finish(
        string $token,
        WorksEvidenceService $service,
        ProcedureHistoryService $history
    ) {
        $service->finishPublicUploadLink($token, $history);

        return redirect()
            ->route('public.works-evidence.show', ['token' => $token])
            ->with('ok', 'Las evidencias quedaron confirmadas y el enlace fue cerrado. Ya no se permiten más cargas.');
    }
}