                            {{-- Scheduling --}}
                            <fieldset class="book-group">
                                <legend class="book-legend"><span>{{ $scheduleNumber }}</span>{{ $for === 'list' ? 'Schedule a consultation' : 'When suits you?' }}</legend>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <label><span class="zr-label">Preferred date</span>
                                        <input type="date" name="preferred_date" class="zr-input" min="{{ now()->toDateString() }}" value="{{ $old('preferred_date', now()->addDays(2)->toDateString()) }}">
                                    </label>
                                    <div>
                                        <span class="zr-label">Meeting format</span>
                                        <div class="grid {{ $for === 'list' ? 'grid-cols-2' : 'grid-cols-1' }} gap-2">
                                            @foreach (($for === 'list' ? ['In person' => 'buildings', 'Phone' => 'phone'] : ['Phone' => 'phone']) as $label => $icon)
                                                <label class="zr-choice zr-choice-stack">
                                                    <input type="radio" name="format" value="{{ $label }}" @checked($old('format', $loop->first ? $label : null) === $label)>
                                                    <span><i class="ph-duotone ph-{{ $icon }}"></i>{{ $label }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <span class="zr-label">Time of day</span>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach (($for === 'list' ? ['Morning · 9–12', 'Midday · 12–3', 'Afternoon · 3–6'] : ['Morning · 9–12', 'Midday · 12–3', 'Afternoon · 3–6', 'Any time']) as $slot)
                                            <label class="zr-choice">
                                                <input type="radio" name="timeline" value="{{ $slot }}" @checked($old('timeline', $for === 'list' ? null : 'Any time') === $slot)>
                                                <span>{{ $slot }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </fieldset>

