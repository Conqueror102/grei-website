<?php

namespace App\Support;

use App\Models\MediaAsset;
use App\Models\Project;
use App\Models\Property;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ContentFields
{
    public static function rules(string $kind): array
    {
        $rules = ['title' => ['required', 'string', 'max:180'], 'slug' => ['required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', 'max:180'], 'seo_title' => ['nullable', 'string', 'max:180'], 'seo_description' => ['nullable', 'string', 'max:500'], 'share_image' => ['nullable', 'string', 'max:255']];
        if ($kind === 'page') {
            return $rules + ['content' => ['required', 'array']];
        }
        $rules += ['location' => ['required', 'string', 'max:180'], 'summary' => ['required', 'string', 'max:500'], 'gallery' => ['required', 'array', 'min:1', 'max:20'], 'gallery.*' => ['required', 'string', 'max:255'], 'featured' => ['required', 'boolean'], 'sort' => ['required', 'integer', 'min:0', 'max:65535'], 'area_sqm' => ['nullable', 'integer', 'min:0', 'max:10000000']];
        if ($kind === 'property') {
            $rules += ['city' => ['required', 'string', 'max:60'], 'category' => ['required', Rule::in(array_keys(Property::CATEGORIES))], 'listing_type' => ['required', Rule::in(array_keys(Property::LISTING_TYPES))], 'price' => ['nullable', 'integer', 'min:0', 'max:999999999999'], 'price_suffix' => ['nullable', 'string', 'max:80'], 'bedrooms' => ['nullable', 'integer', 'min:0', 'max:100'], 'bathrooms' => ['nullable', 'integer', 'min:0', 'max:100'], 'description' => ['required', 'string', 'max:15000'], 'features' => ['present', 'array', 'max:30'], 'features.*' => ['string', 'max:200'], 'status' => ['required', Rule::in(['available', 'under_offer', 'sold', 'let', 'withdrawn'])]];
        } elseif ($kind === 'project') {
            $rules += ['sector' => ['required', Rule::in(array_keys(Project::SECTORS))], 'year' => ['required', 'integer', 'min:1900', 'max:2100'], 'brief' => ['required', 'string', 'max:15000'], 'approach' => ['required', 'string', 'max:15000'], 'outcome' => ['required', 'string', 'max:15000'], 'scope' => ['present', 'array', 'max:30'], 'scope.*' => ['string', 'max:200']];
        } else {
            unset($rules['area_sqm']);
            $rules += ['city' => ['required', 'string', 'max:60'], 'type' => ['required', 'string', 'max:80'], 'nightly_rate' => ['required', 'integer', 'min:0', 'max:999999999'], 'min_nights' => ['required', 'integer', 'min:1', 'max:365'], 'max_guests' => ['required', 'integer', 'min:1', 'max:20'], 'bedrooms' => ['required', 'integer', 'min:0', 'max:100'], 'bathrooms' => ['required', 'integer', 'min:0', 'max:100'], 'description' => ['required', 'string', 'max:15000'], 'amenities' => ['present', 'array', 'max:30'], 'amenities.*' => ['string', 'max:200'], 'check_in' => ['required', 'date_format:H:i'], 'check_out' => ['required', 'date_format:H:i']];
        }

        return $rules;
    }

    public static function fields(string $kind): array
    {
        return array_values(array_filter(array_keys(self::rules($kind)), fn ($key) => ! str_contains($key, '.')));
    }

    public static function validate(string $kind, array $data, ?Model $record = null): array
    {
        $data = validator($data, self::rules($kind))->validate();
        $data = Arr::only($data, self::fields($kind));
        foreach ($data as $key => $value) {
            if (is_string($value) && ! in_array($key, ['slug', 'share_image'], true)) {
                $data[$key] = strip_tags($value);
            }
        }
        $images = array_merge($data['gallery'] ?? [], [$data['share_image'] ?? null]);
        if ($kind === 'page') {
            $definitions = config('page_content.'.$data['slug'], []);
            $clean = [];
            foreach ($data['content'] as $key => $value) {
                $value = $value ?? '';
                if (! isset($definitions[$key]) || ! is_string($value) || mb_strlen($value) > 5000) {
                    throw ValidationException::withMessages(['content' => 'Use the defined page fields and plain text up to 5,000 characters.']);
                }$clean[$key] = strip_tags($value);
                if (($definitions[$key]['type'] ?? '') === 'image') {
                    $images[] = $value;
                }
            }$data['content'] = $clean;
        }
        foreach ($images as $image) {
            if (! MediaLibrary::validReference($image)) {
                throw ValidationException::withMessages(['gallery' => 'Select an available library image or an existing website image.']);
            }
        }
        foreach (array_keys($data['amenities'] ?? []) as $key) {
            if (! preg_match('/^[a-z0-9-]{1,50}$/D', $key)) {
                throw ValidationException::withMessages(['amenities' => 'Amenity icon names must use letters, numbers and hyphens.']);
            }
        }

        return $data;
    }

    public static function imageOptions(?Model $record = null): array
    {
        $options = MediaAsset::orderByDesc('id')->limit(1000)->get()->mapWithKeys(fn ($m) => ['media:'.$m->uuid => $m->name.' — '.$m->alt])->all();
        foreach (array_unique(array_merge($record?->gallery ?? [], $record?->draft_data['gallery'] ?? [], array_values(config('grei.images')), [$record?->share_image])) as $ref) {
            if ($ref && MediaLibrary::validReference($ref)) {
                $options[$ref] ??= $ref;
            }
        }

        return $options;
    }

    public static function schema(string $kind): array
    {
        $schema = [Hidden::make('lock_version')->default(1), TextInput::make('title')->required()->maxLength(180), TextInput::make('slug')->required()->maxLength(180)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D')->readOnly($kind === 'page')];
        if ($kind === 'page') {
            $schema[] = Section::make('Page copy and imagery')->schema(function (?Model $record): array {
                $fields = [];
                foreach (config('page_content.'.$record?->slug, []) as $key => $definition) {
                    $fields[] = ($definition['type'] ?? '') === 'image' ? Select::make('content.'.$key)->label($definition['label'])->options(fn () => self::imageOptions($record))->searchable()->default($definition['default']) : Textarea::make('content.'.$key)->label($definition['label'])->rows(3)->maxLength(5000)->default($definition['default']);
                }

                return $fields;
            })->columnSpanFull();
        } else {
            $schema[] = TextInput::make('location')->required()->maxLength(180);
            if ($kind !== 'project') {
                $schema[] = TextInput::make('city')->required()->maxLength(60);
            }
            if ($kind === 'property') {
                $schema[] = Select::make('category')->options(Property::CATEGORIES)->required();
                $schema[] = Select::make('listing_type')->options(Property::LISTING_TYPES)->required();
                $schema[] = Select::make('status')->options(array_combine(['available', 'under_offer', 'sold', 'let', 'withdrawn'], ['Available', 'Under offer', 'Sold', 'Let', 'Withdrawn']))->default('available')->required();
                $schema[] = TextInput::make('price')->numeric()->minValue(0)->helperText('Leave empty for price on application.');
                $schema[] = TextInput::make('price_suffix')->maxLength(80);
                $schema[] = TagsInput::make('features')->default([]);
            } elseif ($kind === 'project') {
                $schema[] = Select::make('sector')->options(Project::SECTORS)->required();
                $schema[] = TextInput::make('year')->numeric()->default(now()->year)->required();
                $schema[] = TagsInput::make('scope')->default([]);
            } else {
                $schema[] = TextInput::make('type')->required()->maxLength(80);
                foreach (['nightly_rate' => 0, 'min_nights' => 1, 'max_guests' => 2] as $field => $default) {
                    $schema[] = TextInput::make($field)->numeric()->minValue($field === 'nightly_rate' ? 0 : 1)->default($default)->required();
                }$schema[] = KeyValue::make('amenities')->keyLabel('Icon name, e.g. wifi')->valueLabel('Amenity')->default([]);
                $schema[] = TextInput::make('check_in')->default('15:00')->required();
                $schema[] = TextInput::make('check_out')->default('11:00')->required();
            }
            if ($kind !== 'project') {
                foreach (['bedrooms', 'bathrooms'] as $field) {
                    $schema[] = TextInput::make($field)->numeric()->minValue(0)->default(1);
                }
            } else {
                $schema[] = TextInput::make('area_sqm')->numeric()->minValue(0);
            }
            if ($kind === 'property') {
                $schema[] = TextInput::make('area_sqm')->numeric()->minValue(0);
            }
            $schema[] = Textarea::make('summary')->required()->maxLength(500)->columnSpanFull();
            foreach ($kind === 'project' ? ['brief', 'approach', 'outcome'] : ['description'] as $field) {
                $schema[] = Textarea::make($field)->required()->rows(5)->maxLength(15000)->columnSpanFull();
            }
            $schema[] = Repeater::make('gallery')->simple(Select::make('image')->options(fn (?Model $record) => self::imageOptions($record))->searchable()->required())->reorderable()->minItems(1)->maxItems(20)->required()->helperText('First image is the cover. Drag rows to change the order. Upload new photos in Media assets.')->columnSpanFull();
            $schema[] = Toggle::make('featured')->default(false)->required();
            $schema[] = TextInput::make('sort')->numeric()->minValue(0)->default(0)->required();
        }

        return [...$schema, TextInput::make('seo_title')->label('Sharing title')->maxLength(180), Textarea::make('seo_description')->label('Sharing description')->maxLength(500), Select::make('share_image')->options(fn (?Model $record) => self::imageOptions($record))->searchable()];
    }
}
