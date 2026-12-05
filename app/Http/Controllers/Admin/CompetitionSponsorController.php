<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompetitionEvent;
use App\Models\CompetitionSponsor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CompetitionSponsorController extends Controller
{
    /**
     * Tampilkan daftar sponsor kegiatan lomba per edisi event.
     */
    public function index(Request $request): View
    {
        $events = CompetitionEvent::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $selectedEventId = $request->query('event_id')
            ?: ($events->firstWhere('is_active', true)?->id ?: $events->first()?->id);

        $selectedEvent = $events->firstWhere('id', $selectedEventId) ?: $events->first();

        $sponsors = collect();
        if ($selectedEvent) {
            $sponsors = CompetitionSponsor::where('competition_event_id', $selectedEvent->id)
                ->orderByRaw("CASE tier WHEN 'main' THEN 1 WHEN 'supporting' THEN 2 WHEN 'media_partner' THEN 3 ELSE 4 END")
                ->orderBy('order_position')
                ->orderBy('id')
                ->get();
        }

        $tierOptions = CompetitionSponsor::tierOptions();

        return view('admin.competition.sponsors.index', compact('events', 'selectedEvent', 'sponsors', 'tierOptions'));
    }

    /**
     * Simpan data sponsor baru beserta unggahan logo.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'competition_event_id' => 'required|exists:competition_events,id',
            'name' => 'required|string|max:150',
            'subtitle' => 'nullable|string|max:150',
            'tier' => 'required|in:main,supporting,media_partner',
            'logo_file' => 'required|image|mimes:jpeg,png,jpg,webp,svg|max:5120',
            'website_url' => 'nullable|url|max:255',
            'order_position' => 'nullable|integer|min:0|max:999',
            'is_active' => 'nullable|boolean',
        ]);

        $logoPath = $request->file('logo_file')->store('competition/sponsors', 'public');

        CompetitionSponsor::create([
            'competition_event_id' => $validated['competition_event_id'],
            'name' => $validated['name'],
            'subtitle' => $validated['subtitle'] ?? null,
            'tier' => $validated['tier'],
            'logo_path' => $logoPath,
            'website_url' => $validated['website_url'] ?? null,
            'order_position' => $validated['order_position'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.competition-sponsors.index', ['event_id' => $validated['competition_event_id']])
            ->with('success', "Sponsor \"{$validated['name']}\" berhasil ditambahkan!");
    }

    /**
     * Perbarui data sponsor dan logo (opsional).
     */
    public function update(Request $request, CompetitionSponsor $sponsor): RedirectResponse
    {
        $validated = $request->validate([
            'competition_event_id' => 'required|exists:competition_events,id',
            'name' => 'required|string|max:150',
            'subtitle' => 'nullable|string|max:150',
            'tier' => 'required|in:main,supporting,media_partner',
            'logo_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:5120',
            'website_url' => 'nullable|url|max:255',
            'order_position' => 'nullable|integer|min:0|max:999',
            'is_active' => 'nullable|boolean',
        ]);

        $data = [
            'competition_event_id' => $validated['competition_event_id'],
            'name' => $validated['name'],
            'subtitle' => $validated['subtitle'] ?? null,
            'tier' => $validated['tier'],
            'website_url' => $validated['website_url'] ?? null,
            'order_position' => $validated['order_position'] ?? $sponsor->order_position,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : false,
        ];

        if ($request->hasFile('logo_file')) {
            if (
                $sponsor->logo_path
                && ! str_starts_with($sponsor->logo_path, 'http://')
                && ! str_starts_with($sponsor->logo_path, 'https://')
                && ! str_starts_with($sponsor->logo_path, '/')
                && Storage::disk('public')->exists($sponsor->logo_path)
            ) {
                Storage::disk('public')->delete($sponsor->logo_path);
            }

            $data['logo_path'] = $request->file('logo_file')->store('competition/sponsors', 'public');
        }

        $sponsor->update($data);

        return redirect()->route('admin.competition-sponsors.index', ['event_id' => $sponsor->competition_event_id])
            ->with('success', "Data sponsor \"{$sponsor->name}\" berhasil diperbarui.");
    }

    /**
     * Hapus sponsor kegiatan lomba beserta file logonya.
     */
    public function destroy(CompetitionSponsor $sponsor): RedirectResponse
    {
        $eventId = $sponsor->competition_event_id;
        $name = $sponsor->name;

        $sponsor->delete();

        return redirect()->route('admin.competition-sponsors.index', ['event_id' => $eventId])
            ->with('success', "Sponsor \"{$name}\" berhasil dihapus.");
    }
}
