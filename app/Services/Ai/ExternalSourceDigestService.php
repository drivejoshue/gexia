<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class ExternalSourceDigestService
{
    public function runNow(int $tenantId, int $sourceId): array
    {
        $source = DB::table('tenant_external_sources')
            ->where('tenant_id', $tenantId)
            ->where('id', $sourceId)
            ->first();

        abort_unless($source, 404, 'Fuente externa no encontrada.');

        $config = json_decode($source->config_json ?: '{}', true) ?: [];
        $maxPages = max(1, (int) ($config['max_pages_per_run'] ?? 20));
        $allowedDomains = collect($config['allowed_domains'] ?? [])
            ->map(fn ($d) => Str::lower(trim((string) $d)))
            ->filter()
            ->values()
            ->all();

        $onlyPaths = collect($config['only_paths'] ?? [])
            ->map(fn ($p) => trim((string) $p))
            ->filter()
            ->values()
            ->all();

        $respectRobots = (int) ($config['respect_robots'] ?? 0) === 1;

        $verifySsl = array_key_exists('verify_ssl', $config)
            ? (bool) $config['verify_ssl']
            : !app()->environment('local');

        $runId = DB::table('external_sync_runs')->insertGetId([
            'tenant_id' => $tenantId,
            'source_id' => $sourceId,
            'status' => 'running',
            'started_at' => now(),
            'documents_seen' => 0,
            'documents_created' => 0,
            'documents_updated' => 0,
            'documents_failed' => 0,
            'created_at' => now(),
        ]);

        $seen = 0;
        $created = 0;
        $updated = 0;
        $failed = 0;

        $seedUrls = collect([
            $source->base_url,
            $source->search_url,
        ])->filter()->unique()->values()->all();

        $queue = $seedUrls;
        $visited = [];

        try {
            while (!empty($queue) && count($visited) < $maxPages) {
                $url = array_shift($queue);

                if (!is_string($url) || trim($url) === '') {
                    continue;
                }

                $url = $this->normalizeUrl($url);

                if (isset($visited[$url])) {
                    continue;
                }

                if (!$this->isAllowedUrl($url, $allowedDomains, $onlyPaths)) {
                    continue;
                }

                $visited[$url] = true;
                $seen++;

                try {
                    $request = Http::timeout(45)
                        ->withHeaders([
                            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
                            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                            'Accept-Language' => 'es-MX,es;q=0.9,en;q=0.8',
                            'Cache-Control' => 'no-cache',
                            'Pragma' => 'no-cache',
                        ]);

                    if (!$verifySsl) {
                        $request = $request->withoutVerifying();
                    }

                    $response = $request->get($url);

                    if (!$response->successful()) {
                        $failed++;
                        $this->appendRunError($runId, '['.$url.'] HTTP '.$response->status());
                        continue;
                    }

                    $contentType = Str::lower((string) $response->header('Content-Type', ''));

                    if (!Str::contains($contentType, ['text/html', 'application/xhtml+xml'])) {
                        $failed++;
                        $this->appendRunError($runId, '['.$url.'] Content-Type no soportado: '.$contentType);
                        continue;
                    }

                    $html = (string) $response->body();
                    $title = $this->extractTitle($html) ?: $url;
                    $text = $this->extractText($html);

                    if ($this->looksBlockedByRobots($title, $text, $html)) {
                        $failed++;
                        $this->appendRunError($runId, '['.$url.'] Página bloqueada o challenge detectado. Título: '.$title);
                        continue;
                    }

                    if (mb_strlen($text) < 80) {
                        $failed++;
                        $this->appendRunError($runId, '['.$url.'] Texto extraído insuficiente ('.mb_strlen($text).' caracteres). Título: '.$title);
                        continue;
                    }

                    $summary = Str::limit($text, 1200, '');
                    $contentHash = hash('sha256', $text);

                    $existing = DB::table('external_documents')
                        ->where('tenant_id', $tenantId)
                        ->where('source_id', $sourceId)
                        ->where('url', $url)
                        ->first();

                    if ($existing) {
                        DB::table('external_documents')
                            ->where('id', $existing->id)
                            ->update([
                                'external_id' => null,
                                'document_type' => 'website_page',
                                'title' => $title,
                                'summary' => $summary ?: null,
                                'url' => $url,
                                'content_text' => $text,
                                'content_hash' => $contentHash,
                                'published_at' => null,
                                'fetched_at' => now(),
                                'status' => 'active',
                                'meta_json' => json_encode([
                                    'source_key' => $source->source_key,
                                    'synced_manually' => true,
                                    'content_type' => $contentType,
                                    'verify_ssl' => $verifySsl,
                                    'title' => $title,
                                ], JSON_UNESCAPED_UNICODE),
                                'updated_at' => now(),
                            ]);

                        $documentId = (int) $existing->id;
                        $updated++;
                    } else {
                        $documentId = DB::table('external_documents')->insertGetId([
                            'tenant_id' => $tenantId,
                            'source_id' => $sourceId,
                            'external_id' => null,
                            'document_type' => 'website_page',
                            'title' => $title,
                            'summary' => $summary ?: null,
                            'url' => $url,
                            'content_text' => $text,
                            'content_hash' => $contentHash,
                            'published_at' => null,
                            'fetched_at' => now(),
                            'status' => 'active',
                            'meta_json' => json_encode([
                                'source_key' => $source->source_key,
                                'synced_manually' => true,
                                'content_type' => $contentType,
                                'verify_ssl' => $verifySsl,
                                'title' => $title,
                            ], JSON_UNESCAPED_UNICODE),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        $created++;
                    }

                    DB::table('external_document_chunks')
                        ->where('external_document_id', $documentId)
                        ->delete();

                    $chunks = $this->chunkText($text, 1800);

                    foreach ($chunks as $index => $chunk) {
                        DB::table('external_document_chunks')->insert([
                            'external_document_id' => $documentId,
                            'chunk_index' => $index,
                            'chunk_text' => $chunk,
                            'token_estimate' => (int) ceil(mb_strlen($chunk) / 4),
                            'created_at' => now(),
                        ]);
                    }

                    $links = $this->extractLinks($html, $url);

                    foreach ($links as $link) {
                        if (
                            !isset($visited[$link]) &&
                            !in_array($link, $queue, true) &&
                            $this->isAllowedUrl($link, $allowedDomains, $onlyPaths)
                        ) {
                            $queue[] = $link;
                        }
                    }
                } catch (\Throwable $e) {
                    $failed++;
                    $this->appendRunError($runId, '['.$url.'] EXCEPTION: '.Str::limit($e->getMessage(), 800, ''));
                    Log::warning('AI external source sync item failed', [
                        'tenant_id' => $tenantId,
                        'source_id' => $sourceId,
                        'url' => $url,
                        'message' => $e->getMessage(),
                    ]);
                }
            }

            DB::table('external_sync_runs')
                ->where('id', $runId)
                ->update([
                    'status' => $failed > 0 ? 'partial' : 'ok',
                    'finished_at' => now(),
                    'documents_seen' => $seen,
                    'documents_created' => $created,
                    'documents_updated' => $updated,
                    'documents_failed' => $failed,
                ]);

            DB::table('tenant_external_sources')
                ->where('id', $sourceId)
                ->update([
                    'last_synced_at' => now(),
                    'updated_at' => now(),
                ]);

            return [
                'seen' => $seen,
                'created' => $created,
                'updated' => $updated,
                'failed' => $failed,
                'run_id' => $runId,
            ];
        } catch (\Throwable $e) {
            DB::table('external_sync_runs')
                ->where('id', $runId)
                ->update([
                    'status' => 'error',
                    'finished_at' => now(),
                    'documents_seen' => $seen,
                    'documents_created' => $created,
                    'documents_updated' => $updated,
                    'documents_failed' => $failed,
                    'error_message' => Str::limit($e->getMessage(), 5000, ''),
                ]);

            Log::error('AI external source sync failed', [
                'tenant_id' => $tenantId,
                'source_id' => $sourceId,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    protected function appendRunError(int $runId, string $message): void
    {
        $existing = (string) DB::table('external_sync_runs')
            ->where('id', $runId)
            ->value('error_message');

        $merged = trim($existing.($existing !== '' ? "\n" : '').$message);

        DB::table('external_sync_runs')
            ->where('id', $runId)
            ->update([
                'error_message' => Str::limit($merged, 12000, ''),
            ]);
    }

    protected function normalizeUrl(string $url): string
    {
        $url = trim($url);

        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }

        return preg_replace('/#.*$/', '', $url) ?: $url;
    }

    protected function isAllowedUrl(string $url, array $allowedDomains, array $onlyPaths = []): bool
    {
        $host = Str::lower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);

        if (!empty($allowedDomains)) {
            $domainOk = false;

            foreach ($allowedDomains as $domain) {
                if ($host === $domain || Str::endsWith($host, '.'.$domain)) {
                    $domainOk = true;
                    break;
                }
            }

            if (!$domainOk) {
                return false;
            }
        }

        if (!empty($onlyPaths)) {
            foreach ($onlyPaths as $prefix) {
                if (Str::startsWith($path, $prefix)) {
                    return true;
                }
            }
            return false;
        }

        return true;
    }

    protected function looksBlockedByRobots(string $title, string $text, string $html): bool
{
    $titleLower = Str::lower($title);
    $textLower = Str::lower(Str::limit($text, 2000, ''));
    $htmlLower = Str::lower(Str::limit($html, 6000, ''));

    if (Str::contains($titleLower, [
        'access denied',
        'attention required',
        'just a moment',
        'captcha',
        'radware',
        'request blocked',
    ])) {
        return true;
    }

    if (Str::contains($htmlLower, [
        'captcha',
        '/cdn-cgi/challenge',
        'cf-chl-',
        'request blocked',
        'radware',
        'incident id',
        'made us think that you are a bot',
        'please solve this captcha',
        'request unblock to the website',
        'previously detected malicious behavior',
        'your activity and behavior on this site made us think that you are a bot',
        'access to this site made us think that you are a bot',
    ])) {
        return true;
    }

    if (Str::contains($textLower, [
        'radware captcha page',
        'we apologize for the inconvenience',
        'made us think that you are a bot',
        'incident id',
        'request unblock',
        'access denied',
        'request blocked',
        'forbidden',
        'captcha',
        'blocked',
    ])) {
        return true;
    }

    return false;
}

    protected function extractTitle(string $html): ?string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            return trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        return null;
    }

    protected function extractText(string $html): string
    {
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', ' ', $html);
        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', ' ', $html);
        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text);

        return trim((string) $text);
    }

    protected function extractLinks(string $html, string $baseUrl): array
    {
        $links = [];

        if (preg_match_all('/<a[^>]+href=["\']([^"\']+)["\']/i', $html, $matches)) {
            foreach ($matches[1] as $href) {
                $href = trim((string) $href);

                if (
                    $href === '' ||
                    str_starts_with($href, 'javascript:') ||
                    str_starts_with($href, 'mailto:') ||
                    str_starts_with($href, 'tel:')
                ) {
                    continue;
                }

                $absolute = $this->toAbsoluteUrl($href, $baseUrl);
                if ($absolute) {
                    $links[] = $this->normalizeUrl($absolute);
                }
            }
        }

        return array_values(array_unique($links));
    }

    protected function toAbsoluteUrl(string $href, string $baseUrl): ?string
    {
        if (preg_match('/^https?:\/\//i', $href)) {
            return $href;
        }

        $base = parse_url($baseUrl);
        if (!$base || empty($base['scheme']) || empty($base['host'])) {
            return null;
        }

        if (str_starts_with($href, '/')) {
            return $base['scheme'].'://'.$base['host'].$href;
        }

        $path = $base['path'] ?? '/';
        $dir = rtrim(str_replace('\\', '/', dirname($path)), '/');
        $dir = $dir === '.' ? '' : $dir;

        return $base['scheme'].'://'.$base['host'].$dir.'/'.$href;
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


    protected function digestPendingManualDocuments(int $tenantId, int $sourceId, int $runId): array
{
    $seen = 0;
    $created = 0;
    $updated = 0;
    $failed = 0;

    $documents = DB::table('external_documents')
        ->where('tenant_id', $tenantId)
        ->where('source_id', $sourceId)
        ->where(function ($q) {
            $q->where('meta_json', 'like', '%"manual_upload":true%')
              ->orWhere('meta_json', 'like', '%"manual_upload": true%');
        })
        ->orderBy('id')
        ->get();

    foreach ($documents as $doc) {
        $meta = json_decode($doc->meta_json ?: '{}', true) ?: [];
        $storedPath = trim((string) ($meta['stored_path'] ?? ''));
        $needsDigest = (bool) ($meta['needs_digest'] ?? false);

        $hasChunks = DB::table('external_document_chunks')
            ->where('external_document_id', $doc->id)
            ->exists();

        $mustProcess =
            $storedPath !== '' &&
            (
                $needsDigest ||
                trim((string) $doc->content_text) === '' ||
                ! $hasChunks
            );

        if (! $mustProcess) {
            continue;
        }

        $seen++;

        try {
            $text = $this->extractStoredDocumentText($storedPath);

            if (mb_strlen($text) < 80) {
                $failed++;
                $this->appendRunError(
                    $runId,
                    '[manual-doc '.$doc->id.'] Texto insuficiente tras digestión del archivo: '.($meta['original_name'] ?? $storedPath)
                );
                continue;
            }

            $summary = Str::limit($text, 1200, '');
            $meta['needs_digest'] = false;
            $meta['digested_at'] = now()->toDateTimeString();

            DB::table('external_documents')
                ->where('id', $doc->id)
                ->update([
                    'summary' => $summary,
                    'content_text' => $text,
                    'content_hash' => hash('sha256', $text),
                    'fetched_at' => now(),
                    'status' => 'active',
                    'meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);

            $this->rebuildDocumentChunks((int) $doc->id, $text);
            $updated++;
        } catch (\Throwable $e) {
            $failed++;
            $this->appendRunError(
                $runId,
                '[manual-doc '.$doc->id.'] EXCEPTION: '.Str::limit($e->getMessage(), 800, '')
            );

            Log::warning('AI manual external document digest failed', [
                'tenant_id' => $tenantId,
                'source_id' => $sourceId,
                'document_id' => $doc->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    return [
        'seen' => $seen,
        'created' => $created,
        'updated' => $updated,
        'failed' => $failed,
    ];
}


protected function extractStoredDocumentText(string $storedPath): string
{
    if (!Storage::disk('local')->exists($storedPath)) {
        throw new \RuntimeException('No existe el archivo físico: '.$storedPath);
    }

    $ext = Str::lower(pathinfo($storedPath, PATHINFO_EXTENSION));

    if (in_array($ext, ['txt', 'md', 'csv'], true)) {
        $raw = Storage::disk('local')->get($storedPath);
        $raw = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $raw = preg_replace('/\s+/u', ' ', $raw);

        return trim((string) $raw);
    }

    if (in_array($ext, ['html', 'htm'], true)) {
        $raw = Storage::disk('local')->get($storedPath);
        $raw = strip_tags($raw);
        $raw = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $raw = preg_replace('/\s+/u', ' ', $raw);

        return trim((string) $raw);
    }

    if ($ext === 'pdf') {
        return $this->extractPdfText(Storage::disk('local')->path($storedPath));
    }

    throw new \RuntimeException('Tipo de archivo no soportado para digestión manual: '.$ext);
}

protected function extractPdfText(string $absolutePath): string
{
    if (!is_file($absolutePath)) {
        throw new \RuntimeException('PDF no encontrado en disco: '.$absolutePath);
    }

    // Requiere smalot/pdfparser si está instalado.
    if (!class_exists(\Smalot\PdfParser\Parser::class)) {
        throw new \RuntimeException(
            'No está instalada la librería de lectura PDF. Instala: composer require smalot/pdfparser'
        );
    }

    $parser = new \Smalot\PdfParser\Parser();
    $pdf = $parser->parseFile($absolutePath);
    $text = $pdf->getText();

    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text);
    $text = trim((string) $text);

    if ($text === '') {
        throw new \RuntimeException('El PDF no contiene texto extraíble o viene escaneado como imagen.');
    }

    return $text;
}

protected function rebuildDocumentChunks(int $documentId, string $text): void
{
    DB::table('external_document_chunks')
        ->where('external_document_id', $documentId)
        ->delete();

    foreach ($this->chunkText($text, 1800) as $index => $chunk) {
        DB::table('external_document_chunks')->insert([
            'external_document_id' => $documentId,
            'chunk_index' => $index,
            'chunk_text' => $chunk,
            'token_estimate' => (int) ceil(mb_strlen($chunk) / 4),
            'created_at' => now(),
        ]);
    }
}




}