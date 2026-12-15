<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Property;
use App\Models\Stay;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home()
    {
        return view('pages.home', [
            'properties' => Property::published()->ordered()->take(3)->get(),
            'project' => Project::published()->ordered()->first(),
            'projects' => Project::published()->ordered()->skip(1)->take(2)->get(),
            'stays' => Stay::published()->ordered()->take(3)->get(),
        ]);
    }

    public function about()
    {
        return view('pages.about');
    }

    public function contact()
    {
        return view('pages.contact', ['topic' => request('topic')]);
    }

    public function book()
    {
        $for = in_array(request('for'), ['call', 'consult', 'list'], true) ? request('for') : 'call';

        if ($for === 'list') {
            return redirect()->route('sell-rent', status: 301);
        }

        return view('pages.book', ['for' => $for]);
    }

    public function sellRent(): View
    {
        return view('pages.book', ['for' => 'list']);
    }

    public function staysOwner(): View
    {
        return view('stays.list-property');
    }
}
