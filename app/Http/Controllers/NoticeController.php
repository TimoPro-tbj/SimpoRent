<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Notice;
use App\Models\Property;
use App\Models\StaffMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoticeController extends Controller
{
    private function resolveOwnerId(Request $request): int
    {
        $user = $request->user();
        $staffLink = StaffMember::where('user_id', $user->id)->orWhere('email', $user->email)->first();

        return $staffLink ? $staffLink->owner_id : $user->id;
    }

    public function index(Request $request): View
    {
        $ownerId = $this->resolveOwnerId($request);
        $properties = Property::where('user_id', $ownerId)->orderBy('name')->get();
        $notices = Notice::where('user_id', $ownerId)->with('property')->latest()->get();

        return view('notices.index', [
            'properties' => $properties,
            'notices' => $notices,
        ]);
    }

    public function create(Request $request): View
    {
        $ownerId = $this->resolveOwnerId($request);
        $properties = Property::where('user_id', $ownerId)->orderBy('name')->get();

        return view('notices.create', [
            'properties' => $properties,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'property_id' => ['nullable', 'exists:properties,id'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $ownerId = $this->resolveOwnerId($request);

        $notice = Notice::create([
            'user_id' => $ownerId,
            'property_id' => $validated['property_id'] ?? null,
            'title' => trim($validated['title']),
            'body' => trim($validated['body']),
            'status' => 'issued',
        ]);

        (new AuditLog())->record(
            'Created tenant notice',
            $notice->title,
            null,
            ['notice_id' => $notice->id],
            $ownerId
        );

        return redirect()->route('notices.index')->with('status', 'Notice published.');
    }

    public function show(Notice $notice): View
    {
        $notice->load('property');

        return view('notices.show', [
            'notice' => $notice,
        ]);
    }

    public function issue(Request $request, Notice $notice): RedirectResponse
    {
        $ownerId = $this->resolveOwnerId($request);
        $notice->update(['status' => 'issued']);

        (new AuditLog())->record(
            'Issued tenant notice',
            $notice->title,
            null,
            ['notice_id' => $notice->id, 'status' => 'issued'],
            $ownerId
        );

        return back()->with('status', 'Notice marked as issued.');
    }
}