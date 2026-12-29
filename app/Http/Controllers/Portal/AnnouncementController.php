<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\SchoolAnnouncement;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function index(Request $request): View
    {
        $this->ensureAdmin();

        $search = trim((string) $request->query('q', ''));
        $audience = (string) $request->query('audience', '');

        $announcements = SchoolAnnouncement::with('author.userprofile')
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('content', 'like', "%{$search}%"))
            ->when(in_array($audience, ['all', 'teachers', 'students'], true), fn ($q) => $q->where('audience', $audience))
            ->orderByDesc('is_pinned')
            ->latest('published_at')
            ->paginate(15)
            ->withQueryString();

        return view('portal.admin.announcements', compact('announcements', 'search', 'audience'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'content' => ['required', 'string', 'max:5000'],
            'audience' => ['required', 'in:all,teachers,students'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        SchoolAnnouncement::create([
            'school_id' => $this->tenant->id(),
            'created_by' => Auth::id(),
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'audience' => $validated['audience'],
            'is_pinned' => $request->boolean('is_pinned'),
            'published_at' => now(),
        ]);

        return redirect()->route('lms.admin.announcements.index')
            ->with('success', 'Pengumuman sekolah berhasil dipublikasikan.');
    }

    public function togglePin(int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $ann = SchoolAnnouncement::findOrFail($id);
        $ann->update(['is_pinned' => ! $ann->is_pinned]);

        return back()->with('success', $ann->is_pinned ? 'Pengumuman disematkan (Pin).' : 'Sematkan dilepas.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->ensureAdmin();

        SchoolAnnouncement::findOrFail($id)->delete();

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }

    private function ensureAdmin(): void
    {
        if (! in_array((int) Auth::user()->usergroup_id, [
            User::SITEADMIN_USERGROUP_ID,
            User::SCHOOLADMIN_USERGROUP_ID,
        ], true)) {
            abort(403, 'Hanya Admin Sekolah yang dapat mengelola pengumuman.');
        }
    }
}
