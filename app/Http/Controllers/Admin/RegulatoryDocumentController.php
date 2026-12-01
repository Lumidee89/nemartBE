<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\RegulatoryDocument;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Compliance documents are sensitive: they are stored on the private "local"
 * disk (storage/app/private) — never under public/ — and only streamed to
 * authorised staff through this controller.
 */
class RegulatoryDocumentController extends Controller
{
    public const TYPES = ['IMPORT_PERMIT', 'END_USER_CERTIFICATE', 'LICENSE', 'TEST_CERTIFICATE', 'OTHER'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function store(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('products.manage');

        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', self::TYPES)],
            'title' => ['required', 'string', 'max:255'],
            'document_number' => ['nullable', 'string', 'max:120'],
            'issued_at' => ['nullable', 'date', 'before_or_equal:today'],
            'expires_at' => ['nullable', 'date', 'after:today'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:10240'],
        ]);

        $file = $request->file('file');
        $path = $file->storeAs(
            "compliance/{$product->id}",
            Str::uuid().'.'.$file->guessExtension(),
            ['disk' => 'local'],
        );

        $doc = $product->regulatoryDocuments()->create([
            ...collect($data)->except('file')->all(),
            'file_path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime' => $file->getMimeType(),
            'bytes' => $file->getSize(),
            'status' => 'PENDING',
            'uploaded_by' => $request->user()->id,
        ]);

        $this->audit->log('compliance.document_uploaded', $product, new: ['document_id' => $doc->id, 'type' => $doc->type]);

        return back()->with('success', 'Document attached. Submit the product for compliance review when ready.');
    }

    public function show(Request $request, RegulatoryDocument $document): StreamedResponse
    {
        abort_unless($request->user()->can('compliance.view') || $request->user()->can('products.manage'), 403);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        $this->audit->log('compliance.document_viewed', $document->product, meta: ['document_id' => $document->id]);

        $name = Str::slug($document->title).'.'.pathinfo($document->file_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->response($document->file_path, $name, [
            'Content-Type' => $document->mime ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function destroy(RegulatoryDocument $document): RedirectResponse
    {
        $this->authorize('products.manage');
        abort_if($document->status === 'VERIFIED', 422, 'Verified documents cannot be deleted.');

        Storage::disk('local')->delete($document->file_path);
        $document->delete();
        $this->audit->log('compliance.document_deleted', $document->product, old: ['document_id' => $document->id]);

        return back()->with('success', 'Document removed.');
    }
}
