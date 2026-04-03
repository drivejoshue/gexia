<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ManagerReusableDocumentController extends Controller
{
    protected array $allowedCodes = [
        'INE_REPRESENTANTE',
        'PODER_NOTARIAL',
    ];

      private function tenantId(): int
{
    return (int) session('current_tenant_id');
}


     public function index()
    {
        $user = auth()->user();
        abort_if(!$user, 401);

        $tenantId = $this->tenantId();

        $definitions = DB::table('requirement_definitions')
            ->whereIn('code', $this->allowedCodes)
            ->orderByRaw("FIELD(code, 'INE_REPRESENTANTE', 'PODER_NOTARIAL')")
            ->select([
                'id',
                'code',
                'name',
                'description',
            ])
            ->get()
            ->map(function ($def) use ($user, $tenantId) {
                $def->current = DB::table('user_reusable_documents as urd')
                    ->join('attachments as a', 'a.id', '=', 'urd.attachment_id')
                    ->where('urd.tenant_id', $tenantId)
                    ->where('urd.user_id', $user->id)
                    ->where('urd.document_key', $def->code)
                    ->where('urd.status', 'active')
                    ->where('a.scope_type', 'user_reusable')
                    ->where('a.owner_user_id', $user->id)
                    ->where('a.tenant_id', $tenantId)
                    ->select([
                        'urd.id as reusable_id',
                        'urd.attachment_id',
                        'urd.document_key',
                        'urd.label',
                        'urd.status',
                        'a.file_name',
                        'a.file_path',
                        'a.mime_type',
                        'a.file_size',
                        'a.created_at',
                    ])
                    ->first();

                return $def;
            });

        return view('portal.manager_reusable.index', [
            'definitions' => $definitions,
        ]);
    }

  public function store(Request $request, string $code)
{
    abort_unless(in_array($code, $this->allowedCodes, true), 404);

    $request->validate([
        'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
    ], [
        'file.required' => 'Selecciona un archivo.',
        'file.mimes'    => 'El archivo debe ser PDF, JPG, JPEG o PNG.',
        'file.max'      => 'El archivo no debe pesar más de 10 MB.',
    ]);

    $user = auth()->user();
    abort_if(!$user, 401);

    $tenantId = $this->tenantId();

    $definition = DB::table('requirement_definitions')
        ->where('code', $code)
        ->first();

    abort_if(!$definition, 404, 'No se encontró la definición del documento.');

    $file = $request->file('file');

    // CAPTURAR ANTES DE move()
    $originalName = $file->getClientOriginalName();
    $mimeType = $file->getClientMimeType();
    $fileSize = $file->getSize();
    $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');

    $fileName = now()->format('Ymd_His')
        . '_' . $code
        . '_' . \Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(6))
        . '.' . $ext;

    $dir = 'private/tenant_' . $tenantId . '/manager-reusable';
    $absoluteDir = storage_path('app/' . $dir);

    \Illuminate\Support\Facades\File::ensureDirectoryExists($absoluteDir);

    // mover al destino final
    $file->move($absoluteDir, $fileName);

    $storedPath = $dir . '/' . $fileName;

    DB::transaction(function () use (
        $user,
        $tenantId,
        $definition,
        $code,
        $fileName,
        $storedPath,
        $mimeType,
        $fileSize
    ) {
        $attachmentId = DB::table('attachments')->insertGetId([
            'tenant_id'                 => $tenantId,
            'project_id'                => null,
            'procedure_id'              => null,
            'procedure_stage_state_id'  => null,
            'procedure_requirement_id'  => null,
            'requirement_definition_id' => $definition->id,
            'uploaded_by'               => $user->id,
            'owner_user_id'             => $user->id,
            'file_name'                 => $fileName,
            'file_path'                 => $storedPath,
            'mime_type'                 => $mimeType,
            'file_size'                 => $fileSize,
            'document_type'             => 'manager_reusable',
            'document_key'              => $code,
            'scope_type'                => 'user_reusable',
            'uploaded_via_link_id'      => null,
            'created_at'                => now(),
            'updated_at'                => now(),
        ]);

        $existing = DB::table('user_reusable_documents')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->where('document_key', $code)
            ->first();

        $payload = [
            'tenant_id'     => $tenantId,
            'user_id'       => $user->id,
            'attachment_id' => $attachmentId,
            'document_key'  => $code,
            'label'         => $definition->name,
            'status'        => 'active',
            'updated_at'    => now(),
        ];

        if ($existing) {
            DB::table('user_reusable_documents')
                ->where('id', $existing->id)
                ->update($payload);
        } else {
            $payload['created_at'] = now();

            DB::table('user_reusable_documents')->insert($payload);
        }
    });

    return back()->with('ok', 'Documento reutilizable guardado correctamente.');
}
}