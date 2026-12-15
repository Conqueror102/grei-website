<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Project;
use App\Models\Property;
use App\Support\EnquiryManager;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnquiryController extends Controller
{
    private const SUBJECTS = ['property' => Property::class, 'interior' => Project::class];

    public function store(Request $request)
    {
        if ($request->filled('website')) { // honeypot
            return back()->with('enquiry_sent', true);
        }

        $phoneOnly = in_array($request->input('booking_type'), ['call', 'consult'], true)
            || in_array($request->input('topic'), ['Advisory call', 'Free consult', 'Free introductory phone consultation'], true);
        $stayOwner = $request->input('type') === 'stay_owner';
        $listing = $request->input('booking_type') === 'list';

        $data = $request->validate([
            'booking_type' => [Rule::requiredIf($stayOwner), 'nullable', Rule::in($stayOwner ? ['stay-list'] : ['call', 'consult', 'list'])],
            'type' => ['required', Rule::in($listing ? ['general'] : ['general', 'property', 'interior', 'stay_owner'])],
            'subject_id' => ['nullable', 'integer'],
            'topic' => ['nullable', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => [Rule::requiredIf($phoneOnly || $listing || $stayOwner), 'nullable', 'string', 'max:40', ...($listing || $stayOwner ? ['regex:/^\+?[0-9][0-9\s().-]{5,38}$/D'] : [])],
            'budget' => ['nullable', 'string', 'max:60'],
            'property_type' => [Rule::requiredIf($listing || $stayOwner), 'nullable', 'string', 'max:60', ...($stayOwner ? [Rule::in(['Apartment', 'House', 'Villa', 'Other'])] : ($listing ? [Rule::in(['Residential', 'Commercial', 'Land'])] : []))],
            'timeline' => ['nullable', 'string', 'max:60', ...($listing ? [Rule::in(['Morning · 9–12', 'Midday · 12–3', 'Afternoon · 3–6'])] : [])],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today'],
            'format' => [Rule::requiredIf($phoneOnly), 'nullable', 'string', Rule::in($phoneOnly ? ['Phone'] : ['Phone', 'In person'])],
            'location' => [Rule::requiredIf($listing || $stayOwner), 'nullable', 'string', 'max:120'],
            'interests' => [Rule::requiredIf($listing), 'nullable', 'array', $listing ? 'size:1' : 'max:6'],
            'interests.*' => ['string', 'max:40', ...($listing ? [Rule::in(['Sell', 'Rent'])] : [])],
            'message' => [$stayOwner ? 'nullable' : 'required', 'string', 'max:3000'],
            'proposed_nightly_rate' => ['exclude_unless:type,stay_owner', 'required', 'numeric', 'min:0.01', 'max:999999999.99', 'decimal:0,2'],
            'property_management' => ['exclude_unless:type,stay_owner', 'required', Rule::in(['yes', 'no'])],
        ]);

        $subject = null;
        if (($data['subject_id'] ?? null) && isset(self::SUBJECTS[$data['type']])) {
            $subject = self::SUBJECTS[$data['type']]::published()->findOrFail($data['subject_id']);
        }

        $enquiry = Enquiry::create([
            'type' => $data['type'],
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'topic' => $stayOwner ? 'GREI Stays property submission' : ($listing ? 'Sell & Rent property enquiry' : ($data['topic'] ?? ($subject->title ?? null))),
            'message' => $data['message'] ?? null,
            'meta' => array_filter([
                'budget' => $data['budget'] ?? null,
                'property_type' => $data['property_type'] ?? null,
                'timeline' => $data['timeline'] ?? null,
                'preferred_date' => $data['preferred_date'] ?? null,
                'format' => $data['format'] ?? null,
                'booking_type' => $data['booking_type'] ?? null,
                'location' => $data['location'] ?? null,
                'interests' => isset($data['interests']) ? implode(', ', $data['interests']) : null,
                'proposed_nightly_rate' => $data['proposed_nightly_rate'] ?? null,
                'proposed_rate_currency' => $stayOwner ? config('grei.currency.code') : null,
                'property_management' => $data['property_management'] ?? null,
            ]),
        ]);

        app(EnquiryManager::class)->notify($enquiry);

        return back()->with('enquiry_sent', true)->with('enquiry_flow', $stayOwner ? 'stay-list' : ($data['booking_type'] ?? 'general'));
    }
}
