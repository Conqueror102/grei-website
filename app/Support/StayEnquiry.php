<?php

namespace App\Support;

use App\Models\Stay;
use Carbon\CarbonImmutable;

class StayEnquiry
{
    public static function message(Stay $stay, array $data): string
    {
        $lines = [
            'Hello GREI, I would like to enquire about '.$stay->title.'.',
            'Location: '.$stay->location,
            'Check-in: '.CarbonImmutable::parse($data['check_in'])->format('j M Y'),
            'Check-out: '.CarbonImmutable::parse($data['check_out'])->format('j M Y'),
            'Guests: '.$data['guests'],
        ];
        if (! empty($data['purpose'])) {
            $lines[] = 'Purpose: '.ucfirst($data['purpose']);
        }
        if (! empty($data['message'])) {
            $lines[] = 'Notes: '.$data['message'];
        }
        $lines[] = 'Residence: '.route('stays.show', $stay);
        $lines[] = 'Please confirm availability and current pricing. This is an enquiry, not a confirmed booking.';

        return implode("\n", $lines);
    }
}
