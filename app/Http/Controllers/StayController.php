<?php

namespace App\Http\Controllers;

use App\Contracts\StayBookingProvider;
use App\Models\Stay;
use App\Support\ContactLinks;
use App\Support\StayEnquiry;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class StayController extends Controller
{
    public function __construct(private StayBookingProvider $booking) {}

    public function index(Request $request)
    {
        $search = $request->validate([
            'city' => ['nullable', 'string', 'max:60'],
            'check_in' => ['nullable', 'date', 'after_or_equal:today'],
            'check_out' => ['nullable', 'date', 'after:check_in'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $stays = Stay::published()->ordered()
            ->when($search['city'] ?? null, fn ($q, $v) => $q->where('city', $v))
            ->when($search['guests'] ?? null, fn ($q, $v) => $q->where('max_guests', '>=', $v))
            ->get();

        // Drop stays the provider knows are unavailable (request mode knows nothing, so keeps all).
        if (! empty($search['check_in']) && ! empty($search['check_out'])) {
            $in = CarbonImmutable::parse($search['check_in']);
            $out = CarbonImmutable::parse($search['check_out']);
            $stays = $stays->reject(fn (Stay $s) => $this->booking->isAvailable($s, $in, $out) === false)->values();
        }

        return view('stays.index', [
            'stays' => $stays,
            'search' => $search,
            'cities' => Stay::published()->distinct()->orderBy('city')->pluck('city'),
            'mode' => $this->booking->mode(),
        ]);
    }

    public function show(Stay $stay)
    {
        return view('stays.show', [
            'stay' => $stay,
            'mode' => $this->booking->mode(),
            'others' => Stay::published()->ordered()->whereKeyNot($stay->id)->take(2)->get(),
        ]);
    }

    public function request(Request $request, Stay $stay): RedirectResponse
    {
        $destination = route('stays.show', $stay).'#request';
        if ($request->filled('website')) {
            return redirect($destination);
        }

        $data = $request->validate([
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1', 'max:'.$stay->max_guests],
            'purpose' => ['nullable', 'in:business,leisure,relocation'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->booking->quote($stay, CarbonImmutable::parse($data['check_in']), CarbonImmutable::parse($data['check_out']), (int) $data['guests']);
        } catch (InvalidArgumentException $e) {
            return redirect($destination)->withInput()->withErrors(['check_out' => $e->getMessage()]);
        }

        $message = StayEnquiry::message($stay, $data);
        if ($url = ContactLinks::whatsapp($message)) {
            return redirect()->away($url, 303);
        }

        return redirect($destination)->withInput()->with('stay_enquiry_message', $message);
    }
}
