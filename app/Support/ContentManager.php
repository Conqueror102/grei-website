<?php

namespace App\Support;

use App\Models\ContentRevision;
use App\Models\Project;
use App\Models\Property;
use App\Models\SitePage;
use App\Models\SlugRedirect;
use App\Models\Stay;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContentManager
{
    public const TYPES = ['property' => Property::class, 'project' => Project::class, 'stay' => Stay::class, 'page' => SitePage::class];

    public static function kind(Model $record): string
    {
        return array_search($record::class, self::TYPES, true) ?: throw new \InvalidArgumentException('Unsupported content.');
    }

    public static function snapshot(Model $record): array
    {
        return Arr::only($record->attributesToArray(), ContentFields::fields(self::kind($record)));
    }

    public static function editData(Model $record): array
    {
        return ($record->draft_data ?? self::snapshot($record)) + ['lock_version' => $record->lock_version];
    }

    public function create(User $actor, string $kind, array $data): Model
    {
        $class = self::TYPES[$kind] ?? abort(404);
        Gate::forUser($actor->refresh())->authorize('create', $class);
        $data = ContentFields::validate($kind, $data);

        return DB::transaction(function () use ($class, $data, $actor, $kind): Model {
            $this->checkSlug($kind, $data['slug']);
            $record = $class::create($data + ['is_published' => false, 'draft_data' => $data]);
            app(MediaLibrary::class)->sync($record, $data, 'draft');
            $this->revision($record, $data, 'draft.created', $actor);

            return $record;
        });
    }

    public function save(User $actor, Model $record, array $data, int $version): Model
    {
        Gate::forUser($actor->refresh())->authorize('update', $record);

        return DB::transaction(function () use ($actor, $record, $data, $version): Model {
            $record = $this->locked($record, $version);
            $kind = self::kind($record);
            $data = ContentFields::validate($kind, $data, $record);
            $this->checkSlug($kind, $data['slug'], $record);
            if ($kind === 'page' && $data['slug'] !== $record->slug) {
                throw ValidationException::withMessages(['slug' => 'Page addresses are fixed.']);
            }
            $record->forceFill(['draft_data' => $data, 'lock_version' => $record->lock_version + 1])->save();
            app(MediaLibrary::class)->sync($record, $data, 'draft');
            $this->revision($record, $data, 'draft.saved', $actor);

            return $record;
        });
    }

    public function publish(User $actor, Model $record, int $version): void
    {
        Gate::forUser($actor->refresh())->authorize('publish', $record);
        DB::transaction(function () use ($actor, $record, $version): void {
            $record = $this->locked($record, $version);
            $kind = self::kind($record);
            $data = ContentFields::validate($kind, $record->draft_data ?? self::snapshot($record), $record);
            $this->checkSlug($kind, $data['slug'], $record);
            if ($record->is_published) {
                $this->revision($record, self::snapshot($record), 'published.previous', $actor);
            }
            if ($record->slug !== $data['slug']) {
                SlugRedirect::updateOrCreate(['content_type' => $kind, 'slug' => $record->slug], ['content_id' => $record->id]);
            }
            $record->forceFill($data + ['draft_data' => null, 'is_published' => true, 'archived_at' => null, 'published_at' => now(), 'lock_version' => $record->lock_version + 1])->save();
            app(MediaLibrary::class)->sync($record, $data, 'published');
            app(MediaLibrary::class)->sync($record, [], 'draft');
            $this->revision($record, $data, 'content.published', $actor);
        });
    }

    public function archive(User $actor, Model $record, int $version, bool $restore = false): void
    {
        Gate::forUser($actor->refresh())->authorize('publish', $record);
        abort_if($record instanceof SitePage, 403);
        DB::transaction(function () use ($actor, $record, $version, $restore): void {
            $record = $this->locked($record, $version);
            $record->forceFill(['is_published' => false, 'archived_at' => $restore ? null : now(), 'lock_version' => $record->lock_version + 1])->save();
            AdminAudit::record($restore ? 'content.restored' : 'content.archived', $actor, null, ['content_type' => self::kind($record), 'content_id' => $record->id]);
        });
    }

    public function duplicate(User $actor, Model $record): Model
    {
        Gate::forUser($actor->refresh())->authorize('update', $record);
        abort_if($record instanceof SitePage, 403);
        $data = $record->draft_data ?? self::snapshot($record);
        $data['slug'] = mb_substr($data['slug'], 0, 160).'-copy-'.strtolower(Str::random(6));
        $data['title'] = mb_substr($data['title'], 0, 170).' (copy)';

        return $this->create($actor, self::kind($record), $data);
    }

    public function restoreRevision(User $actor, Model $record, int $revisionId, int $version): Model
    {
        Gate::forUser($actor->refresh())->authorize('update', $record);
        $revision = ContentRevision::where('content_type', self::kind($record))->where('content_id', $record->id)->findOrFail($revisionId);

        return $this->save($actor, $record, $revision->data, $version);
    }

    private function locked(Model $record, int $version): Model
    {
        $record = $record->newQuery()->whereKey($record->id)->lockForUpdate()->firstOrFail();
        if ($record->lock_version !== $version) {
            throw ValidationException::withMessages(['lock_version' => 'Another person changed this record. Close and reopen it before saving.']);
        }

        return $record;
    }

    private function checkSlug(string $kind, string $slug, ?Model $record = null): void
    {
        $query = self::TYPES[$kind]::where('slug', $slug);
        if ($record) {
            $query->whereKeyNot($record->id);
        }
        $redirect = SlugRedirect::where('content_type', $kind)->where('slug', $slug)->when($record, fn ($q) => $q->where('content_id', '!=', $record->id));
        if ($query->exists() || $redirect->exists()) {
            throw ValidationException::withMessages(['slug' => 'This address is already in use or reserved by a redirect.']);
        }
    }

    private function revision(Model $record, array $data, string $event, User $actor): void
    {
        $revision = ContentRevision::create(['content_type' => self::kind($record), 'content_id' => $record->id, 'data' => $data, 'event' => $event, 'actor_id' => $actor->id]);
        app(MediaLibrary::class)->sync($revision, $data, 'revision');
        AdminAudit::record($event, $actor, null, ['content_type' => self::kind($record), 'content_id' => $record->id]);
    }
}
