<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $type = $request->query('type', 'all');

        $documents = Document::query()
            ->with('onboardingCase.companyProfile')
            ->when($type !== 'all', fn ($query) => $query->where('document_type', $type))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('original_filename', 'like', "%{$search}%")
                        ->orWhereHas('onboardingCase', function ($case) use ($search) {
                            $case->where('reference_number', 'like', "%{$search}%")
                                ->orWhereHas('companyProfile', function ($profile) use ($search) {
                                    $profile->where('data->company_name', 'like', "%{$search}%");
                                });
                        });
                });
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        /** @var LengthAwarePaginator $documents */
        return view('internal.documents.index', compact('documents', 'search', 'type'));
    }

    public function download(Document $document): StreamedResponse
    {
        return $document->disk()->download($document->file_path, $document->original_filename);
    }
}
