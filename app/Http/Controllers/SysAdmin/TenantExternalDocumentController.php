<?php

namespace App\Http\Controllers\SysAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantExternalDocumentController extends Controller
{
    protected function tenantExistsOrFail(int $tenant): void
    {
        abort_unless(
            DB::table('tenants')->where('id', $tenant)->exists(),
            404,
            'Tenant no encontrado.'
        );
    }

    public function index(int $tenant)
    {
        $this->tenantExistsOrFail($tenant);

        $row = DB::table('sysadmin_tenants_overview_view')
            ->where('tenant_id', $tenant)
            ->first();

        $documents = DB::table('external_documents as d')
            ->leftJoin('tenant_external_sources as s', 's.id', '=', 'd.source_id')
            ->where('d.tenant_id', $tenant)
            ->orderByDesc('d.id')
            ->select([
                'd.id',
                'd.title',
                'd.document_type',
                'd.url',
                'd.status',
                'd.fetched_at',
                's.name as source_name',
            ])
            ->limit(100)
            ->get();

        return view('sysadmin.tenants.ai-documents.index', compact('row', 'documents'));
    }

    public function create(int $tenant)
    {
        $this->tenantExistsOrFail($tenant);

        $row = DB::table('sysadmin_tenants_overview_view')
            ->where('tenant_id', $tenant)
            ->first();

        $sources = DB::table('tenant_external_sources')
            ->where('tenant_id', $tenant)
            ->where('status', 'active')
            ->orderByDesc('is_primary_for_ai')
            ->orderBy('name')
            ->get();

        return view('sysadmin.tenants.ai-documents.create', compact('row', 'sources'));
    }

public function store(Request $request, int $tenant)
{
    $this->tenantExistsOrFail($tenant);

    $data = $request->validate([
        'source_id' => ['required', 'integer'],
        'title' => ['required', 'string', 'max:255'],
        'document_type' => ['required', 'string', 'max:80'],
        'url' => ['nullable', 'url', 'max:500'],
        'published_at' => ['nullable', 'date'],
        'summary' => ['nullable', 'string'],
        'content_text' => ['nullable', 'string'],
        'file' => ['nullable', 'file', 'max:20480', 'mimes:pdf,txt,md,html,htm,csv'],
        'status' => ['required', 'in:active,inactive'],
    ]);

    $source = DB::table('tenant_external_sources')
        ->where('tenant_id', $tenant)
        ->where('id', (int) $data['source_id'])
        ->first();

    if (! $source) {
        throw ValidationException::withMessages([
            'source_id' => 'La fuente seleccionada no pertenece al tenant.',
        ]);
    }

    $uploadedFile = $request->file('file');
    $extractedText = '';
    $storedPath = null;
    $needsDigest = false;

    $meta = [
        'manual_upload' => true,
        'uploaded_by' => auth()->id(),
    ];

    if ($uploadedFile) {
        $mime = $uploadedFile->getMimeType();
        $ext = Str::lower($uploadedFile->getClientOriginalExtension());

        $storedPath = $uploadedFile->store(
            'private/tenant_'.$tenant.'/external-documents',
            'local'
        );

        $meta = array_merge($meta, [
            'stored_path' => $storedPath,
            'original_name' => $uploadedFile->getClientOriginalName(),
            'mime_type' => $mime,
            'size' => $uploadedFile->getSize(),
        ]);

        if (in_array($ext, ['txt', 'md', 'csv', 'html', 'htm'], true)) {
            $raw = Storage::disk('local')->get($storedPath);

            if (in_array($ext, ['html', 'htm'], true)) {
                $raw = strip_tags($raw);
            }

            $raw = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $raw = preg_replace('/\s+/u', ' ', $raw);
            $extractedText = trim((string) $raw);
        } elseif ($ext === 'pdf') {
            $needsDigest = true;
        }
    }

    $contentText = trim((string) ($data['content_text'] ?? ''));
    if ($contentText === '' && $extractedText !== '') {
        $contentText = $extractedText;
    }

    if ($contentText !== '') {
        $contentText = preg_replace('/\s+/u', ' ', $contentText);
        $contentText = trim((string) $contentText);

        if (mb_strlen($contentText) < 80) {
            throw ValidationException::withMessages([
                'content_text' => 'El texto a indexar es demasiado corto.',
            ]);
        }
    }

    if ($contentText === '' && ! $uploadedFile) {
        throw ValidationException::withMessages([
            'content_text' => 'Debes pegar el texto a indexar o subir un archivo.',
        ]);
    }

    if ($contentText === '' && ! $needsDigest) {
        throw ValidationException::withMessages([
            'content_text' => 'No se pudo obtener texto indexable del archivo. Pega el texto manualmente o usa un PDF con texto legible.',
        ]);
    }

    $meta['needs_digest'] = $needsDigest;
    $meta['digested_at'] = null;

    // URL realmente opcional para documentos manuales
    $normalizedUrl = trim((string) ($data['url'] ?? ''));
    $normalizedUrl = $normalizedUrl !== '' ? preg_replace('/#.*$/', '', $normalizedUrl) : null;

    // Si la URL capturada solo es la página base/fuente, no la uses como URL única del documento
    $sourceBaseUrl = !empty($source->base_url) ? preg_replace('/#.*$/', '', trim((string) $source->base_url)) : null;
    $sourceSearchUrl = !empty($source->search_url) ? preg_replace('/#.*$/', '', trim((string) $source->search_url)) : null;

    if ($normalizedUrl !== null && $uploadedFile) {
        if (
            ($sourceBaseUrl && $normalizedUrl === $sourceBaseUrl) ||
            ($sourceSearchUrl && $normalizedUrl === $sourceSearchUrl)
        ) {
            $meta['reference_url'] = $normalizedUrl;
            $normalizedUrl = null;
        }
    }

    // Si ya existe esa URL en el mismo source, para manual upload la mandamos a meta_json y dejamos url = null
    if ($normalizedUrl !== null) {
        $duplicate = DB::table('external_documents')
            ->where('source_id', (int) $source->id)
            ->where('url', $normalizedUrl)
            ->exists();

        if ($duplicate) {
            if ($uploadedFile) {
                $meta['reference_url'] = $normalizedUrl;
                $normalizedUrl = null;
            } else {
                throw ValidationException::withMessages([
                    'url' => 'Ya existe un documento de esta fuente con esa URL. Déjala vacía si solo es una referencia general del sitio.',
                ]);
            }
        }
    }

    $summary = filled($data['summary'] ?? null)
        ? trim((string) $data['summary'])
        : ($contentText !== '' ? Str::limit($contentText, 1200, '') : 'Documento manual pendiente de digestión.');

    $hashBase = $contentText !== ''
        ? $contentText
        : ('pending-digest|'.$tenant.'|'.($storedPath ?? '').'|'.trim((string) $data['title']));

    $documentId = DB::table('external_documents')->insertGetId([
        'tenant_id' => $tenant,
        'source_id' => (int) $source->id,
        'external_id' => null,
        'document_type' => trim((string) $data['document_type']),
        'title' => trim((string) $data['title']),
        'summary' => $summary,
        'url' => $normalizedUrl,
        'content_text' => $contentText !== '' ? $contentText : '',
        'content_hash' => hash('sha256', $hashBase),
        'published_at' => $data['published_at'] ?? null,
        'fetched_at' => now(),
        'status' => $data['status'],
        'meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if ($contentText !== '') {
        foreach ($this->chunkText($contentText, 1800) as $index => $chunk) {
            DB::table('external_document_chunks')->insert([
                'external_document_id' => $documentId,
                'chunk_index' => $index,
                'chunk_text' => $chunk,
                'token_estimate' => (int) ceil(mb_strlen($chunk) / 4),
                'created_at' => now(),
            ]);
        }
    }

    return redirect()
        ->route('sysadmin.tenants.ai-documents.index', $tenant)
        ->with(
            'ok',
            $needsDigest
                ? 'Documento externo cargado correctamente. Quedó pendiente de digestión con el botón existente.'
                : 'Documento externo cargado e indexado correctamente.'
        );
}
    protected function chunkText(string $text, int $size = 1800): array
    {
        $text = trim($text);

        if ($text === '') {
            return [];
        }

        $chunks = [];
        $offset = 0;
        $length = mb_strlen($text);

        while ($offset < $length) {
            $chunks[] = mb_substr($text, $offset, $size);
            $offset += $size;
        }

        return $chunks;
    }
}