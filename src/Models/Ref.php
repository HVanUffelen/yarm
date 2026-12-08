<?php

namespace Yarm\Yarm\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\HtmlString;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use Yarm\Yarm\Models\Child_parent;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Http\Controllers\FileController;
use Yarm\Yarm\Http\Controllers\SQLRelated\AddWhereController;
use Yarm\Yarm\Http\Controllers\SQLRelated\JoinController;
use Yarm\Yarm\Http\Controllers\SQLRelated\SortController;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Yarm\Yarm\Services\ReferenceDataCache;
use Yarm\Yarm\Services\ReferenceDataResolver;
use Yarm\Yarm\Services\RefIdAllocator;
use Yarm\Yarm\Services\RefRelationCleanupService;
use Yarm\Yarm\Contracts\SearchIndex;
use Yarm\Yarm\Services\ExtensionRegistry;

class Ref extends Model
{
    protected static function booted(): void
    {
        static::creating(function (Ref $ref): void {
            app(RefIdAllocator::class)->assignSafeId($ref);
        });

        static::deleting(function (Ref $ref): void {
            app(RefRelationCleanupService::class)->deleteFor($ref);
            app(ExtensionRegistry::class)->apply('reference.deleting', null, $ref);
        });
    }

    //protected $guarded = ['_token'];
    ///change to needed fields :id,name
    //protected $with = ['places', 'language_target', 'modifier', 'files', 'identifiers', 'groups', 'names'];


    public static function preloadCitationListFlags($rows): void
    {
        if (is_array($rows)) {
            return;
        }

        $refs = method_exists($rows, 'getCollection') ? $rows->getCollection() : collect($rows);

        if ($refs->isEmpty()) {
            return;
        }

        $refsById = $refs->keyBy('id');
        $refIds = $refsById->keys()->all();
        $readAccess = app(\Yarm\Yarm\Services\SearchRecordAccess::class);
        $readable = $readAccess->scopeRecords(Ref::query()->select('refs.id'), request());
        $visibilityKey = $readAccess->visibilityKey(request());
        foreach ($refs as $ref) {
            $ref->setAttribute('_prefetched_read_visibility', $visibilityKey);
            $ref->setAttribute('_prefetched_child_pubs', false);
            $ref->setAttribute('_prefetched_parent_pubs', false);
            $ref->setAttribute('_prefetched_translations', false);
            $ref->setAttribute('_prefetched_adaptations', false);
            $ref->setAttribute('_prefetched_antho_chapters', false);
        }
        $refIds = (clone $readable)->whereIn('refs.id', $refIds)->pluck('refs.id')->all();
        $refs = $refs->whereIn('id', $refIds);
        $refsById = $refs->keyBy('id');

        $childPublicationParents = DB::table('child_parent')
            ->join('refs as child_refs', 'child_refs.id', '=', 'child_parent.child_pub_id')
            ->joinSub(clone $readable, 'readable_children', fn ($join) => $join->on('readable_children.id', '=', 'child_refs.id'))
            ->whereIn('child_parent.parent_id', $refIds)
            ->where('child_refs.primarytxt', '=', 'false')
            ->pluck('child_parent.parent_id')
            ->unique();

        foreach ($childPublicationParents as $refId) {
            $refsById[$refId]?->setAttribute('_prefetched_child_pubs', true);
        }

        $parentPublicationChildren = DB::table('child_parent')
            ->join('refs as parent_refs', 'parent_refs.id', '=', 'child_parent.parent_id')
            ->joinSub(clone $readable, 'readable_parents', fn ($join) => $join->on('readable_parents.id', '=', 'parent_refs.id'))
            ->whereIn('child_parent.child_pub_id', $refIds)
            ->where('parent_refs.primarytxt', '=', 'true')
            ->pluck('child_parent.child_pub_id')
            ->unique();

        foreach ($parentPublicationChildren as $refId) {
            $refsById[$refId]?->setAttribute('_prefetched_parent_pubs', true);
        }

        $translationIds = DB::table('child_parent')
            ->joinSub(clone $readable, 'readable_parents', fn ($join) => $join->on('readable_parents.id', '=', 'child_parent.parent_id'))
            ->joinSub(clone $readable, 'readable_children', fn ($join) => $join->on('readable_children.id', '=', 'child_parent.child_tr_id'))
            ->where(function ($query) use ($refIds) {
                $query->whereIn('parent_id', $refIds)
                    ->where('child_tr_id', '!=', 0);
            })
            ->orWhere(function ($query) use ($refIds) {
                $query->whereIn('child_tr_id', $refIds)
                    ->where('child_tr_id', '!=', 0);
            })
            ->get(['parent_id', 'child_tr_id']);

        foreach ($translationIds as $row) {
            if (isset($refsById[$row->parent_id])) {
                $refsById[$row->parent_id]->setAttribute('_prefetched_translations', true);
            }
            if (isset($refsById[$row->child_tr_id])) {
                $refsById[$row->child_tr_id]->setAttribute('_prefetched_translations', true);
            }
        }

        $adaptationIds = DB::table('child_parent')
            ->joinSub(clone $readable, 'readable_parents', fn ($join) => $join->on('readable_parents.id', '=', 'child_parent.parent_id'))
            ->joinSub(clone $readable, 'readable_children', fn ($join) => $join->on('readable_children.id', '=', 'child_parent.child_adapt_id'))
            ->where(function ($query) use ($refIds) {
                $query->whereIn('parent_id', $refIds)
                    ->where('child_adapt_id', '!=', 0);
            })
            ->orWhere(function ($query) use ($refIds) {
                $query->whereIn('child_adapt_id', $refIds)
                    ->where('child_adapt_id', '!=', 0);
            })
            ->get(['parent_id', 'child_adapt_id']);

        foreach ($adaptationIds as $row) {
            if (isset($refsById[$row->parent_id])) {
                $refsById[$row->parent_id]->setAttribute('_prefetched_adaptations', true);
            }
            if (isset($refsById[$row->child_adapt_id])) {
                $refsById[$row->child_adapt_id]->setAttribute('_prefetched_adaptations', true);
            }
        }

        $bookWholeId = app(ReferenceDataResolver::class)->typeId('Book Whole');
        $authorRoleId = app(ReferenceDataResolver::class)->roleId('author');
        $anthologyTitles = $refs
            ->filter(fn ($ref) => (int) $ref->type_id === $bookWholeId && !empty($ref->title))
            ->pluck('title')
            ->unique()
            ->values();

        if ($anthologyTitles->isNotEmpty()) {
            $containers = $readAccess->scopeRecords(Ref::query(), request())
                ->whereIn('container', $anthologyTitles->all())
                ->pluck('container')
                ->unique();

            foreach ($refs as $ref) {
                if ($containers->contains($ref->title)) {
                    $ref->setAttribute('_prefetched_antho_chapters', true);
                }
            }
        }

        $authorNameIdsByRef = [];
        foreach ($refs as $ref) {
            if ($ref->primarytxt != 'true') {
                continue;
            }

            $authorNameId = $ref->relationLoaded('names')
                ? $ref->names->first(fn ($name) => (int) ($name->pivot->role_id ?? 0) === $authorRoleId)?->id
                : null;

            if ($authorNameId) {
                $authorNameIdsByRef[$ref->id] = $authorNameId;
            }
        }

        if ($authorNameIdsByRef !== []) {
            $keywordIdsByNameId = Keyword::whereIn('name_id', array_values($authorNameIdsByRef))
                ->pluck('id', 'name_id');

            if ($keywordIdsByNameId->isNotEmpty()) {
                $keywordLanguagePairs = DB::table('keyword_ref')
                    ->join('refs as keyword_refs', 'keyword_refs.id', '=', 'keyword_ref.ref_id')
                    ->joinSub(clone $readable, 'readable_keywords', fn ($join) => $join->on('readable_keywords.id', '=', 'keyword_refs.id'))
                    ->whereIn('keyword_ref.keyword_id', $keywordIdsByNameId->values()->all())
                    ->select('keyword_ref.keyword_id', 'keyword_refs.language_target_id')
                    ->distinct()
                    ->get();

                $keywordMatches = [];
                foreach ($keywordLanguagePairs as $pair) {
                    $keywordMatches[$pair->keyword_id . '|' . $pair->language_target_id] = true;
                }

                foreach ($refs as $ref) {
                    $authorNameId = $authorNameIdsByRef[$ref->id] ?? null;
                    $keywordId = $authorNameId ? ($keywordIdsByNameId[$authorNameId] ?? null) : null;
                    if ($keywordId && isset($keywordMatches[$keywordId . '|' . $ref->language_target_id])) {
                        $ref->setAttribute('_prefetched_child_pubs', true);
                    }
                }
            }
        }

        app(ExtensionRegistry::class)->first('reference.preload-citation-list-flags', $refs);
    }

    public function checkChildPubs()
    {
        if ($this->hasCurrentCitationFlag('_prefetched_child_pubs')) {
            return (bool) $this->attributes['_prefetched_child_pubs'];
        }

        $pubs = app(\Yarm\Yarm\Services\SearchRecordAccess::class)
            ->scopeQuery($this->children('child_pub_id')->where('refs.primarytxt', '=', 'false'), request())->exists();
        if ($this->primarytxt != 'true') return $pubs;

        $refsViaKeywords = $this->checkChildrenKeyword(1, request());
        return $pubs || count($refsViaKeywords) > 0;
    }

    public function checkChildrenKeyword(?int $limit = 10, ?\Illuminate\Http\Request $readRequest = null)
    {
        $authorRoleId = app(ReferenceDataResolver::class)->roleId('author');
        $name_id = $this->names()->where('name_ref.role_id', '=', $authorRoleId)->pluck('name_id')->first();
        if (isset($name_id)) {
            $keyword = Keyword::where('name_id', '=', $name_id)->first();
            if (isset($keyword)) {
                $query = $keyword->refs()
                    ->where('refs.language_target_id', '=', $this->language_target_id)
                    ->orderBy('created_at', 'DESC');

                if ($readRequest !== null) {
                    $query = app(\Yarm\Yarm\Services\SearchRecordAccess::class)->scopeQuery($query, $readRequest);
                }

                if ($limit !== null) {
                    $query->take($limit);
                }

                $refs = $query->get();
            }
        }
        return $refs ?? [];
    }

    public function checkParentPubs()
    {
        if ($this->hasCurrentCitationFlag('_prefetched_parent_pubs')) {
            return (bool) $this->attributes['_prefetched_parent_pubs'];
        }

        return app(\Yarm\Yarm\Services\SearchRecordAccess::class)
            ->scopeQuery($this->parents('child_pub_id')->where('refs.primarytxt', '=', 'true'), request())->exists();
    }

    public function checkTranslations()
    {
        if ($this->hasCurrentCitationFlag('_prefetched_translations')) {
            return (bool) $this->attributes['_prefetched_translations'];
        }

        $access = app(\Yarm\Yarm\Services\SearchRecordAccess::class);
        return $access->scopeQuery($this->children('child_tr_id'), request())->exists()
            || $access->scopeQuery($this->parents('child_tr_id'), request())->exists();
    }

    public function checkAdaptations()
    {
        if ($this->hasCurrentCitationFlag('_prefetched_adaptations')) {
            return (bool) $this->attributes['_prefetched_adaptations'];
        }

        $access = app(\Yarm\Yarm\Services\SearchRecordAccess::class);
        return $access->scopeQuery($this->children('child_adapt_id'), request())->exists()
            || $access->scopeQuery($this->parents('child_adapt_id'), request())->exists();
    }

    public function checkIdentifiersFiles()
    {
        $this->loadMissing(['files', 'identifiers']);

        if (auth()->user()?->isWebsite()) {
            return (($this->files->filter(fn ($file) => File::isVisibleToWebsite($file))->count() > 0 || count($this->identifiers))) ? true : false;
        } elseif (auth()->user()) {
            return ((count($this->files) > 0 || count($this->identifiers))) ? true : false;

        }
        return false;
    }

    public function pictureCover()
    {
        $this->loadMissing('files');

        if ($this->files->count() === 0) {
            return null;
        }

        return $this->files
            ->first(function ($f) {
                $name = strtolower($f->name ?? '');
                $comment = strtolower($f->comment ?? '');

                $isImage = str_ends_with($name, '.jpg')
                    || str_ends_with($name, '.png')
                    || str_ends_with($name, '.jpeg');

                return $isImage
                    && str_contains($comment, 'cover')
                    && !str_contains($comment, 'covernf')
                    && ((auth()->user() && !auth()->user()->isWebsite())
                        || ((int) $this->status_id === (int) app(\Yarm\Yarm\Services\ReferenceDataResolver::class)->statusId('Checked')
                            && File::isPublicCoverAllowed($f, $this)));
            });
    }

    public function checkAntho_Chapters()
    {
        if ($this->hasCurrentCitationFlag('_prefetched_antho_chapters')) {
            return (bool) $this->attributes['_prefetched_antho_chapters'];
        }

        if ((int) $this->type_id === app(ReferenceDataResolver::class)->typeId('Book Whole'))
            if (app(\Yarm\Yarm\Services\SearchRecordAccess::class)
                ->scopeQuery(Ref::where('container', '=', $this->title), request())->exists())
                return true;
            else
                return false;

        return false;
    }

    private function hasCurrentCitationFlag(string $flag): bool
    {
        return array_key_exists($flag, $this->attributes)
            && ($this->attributes['_prefetched_read_visibility'] ?? null)
                === app(\Yarm\Yarm\Services\SearchRecordAccess::class)->visibilityKey(request());
    }


    public function hash($author = null)
    {

        $fields = ['title', 'container', 'year', 'edition'];
        $refData = $this->prepareDataset(false, false);

        if ($author == null)
            $hashData[] = $refData['author'] ?? null;
        else
            $hashData[] = $author;

        foreach ($fields as $field) {
            if (isset($refData[$field]) && !empty($refData[$field]))
                $hashData[] = strval($refData[$field]);
            else
                $hashData[] = null;
        }

        $hash = sha1(serialize($hashData));

        return $hash;
    }

    public function childrenTypesForHistory($type = false)
    {
        return $this->belongsToMany(Ref::class, 'child_parent', 'parent_id', $type)
            ->where($type, '!=', 0)->pluck($type);
    }

    public function parents($type)
    {
        return $this->belongsToMany(Ref::class, 'child_parent', $type, 'parent_id')
            ->withTimestamps();
    }

    public function children($type)
    {
        return $this->belongsToMany(Ref::class, 'child_parent', 'parent_id', $type)
            ->withTimestamps();
    }

    public function getChildParentsFormatted($select, $type)
    {
        if ($select == 'parents')
            $childParentids = $this->parents($type)->get();
        else
            $childParentids = $this->children($type)->get();


        $out = [];
        foreach ($childParentids as $childParentid) {
            if (isset($childParentid->names()->first()->name))
                $name = $childParentid->names()->first()->name . ", " . $name = $childParentid->names()->first()->first_name;
            else
                $name = 'Unknown';
            if ($childParentid->edition >= 1)
                $edition = ", " . $childParentid->edition . " ed.";
            else
                $edition = '';

            $out[$childParentid->id] = ($childParentid->primarytxt == 'true' ? 'Prim.: ' : 'Sec.: ') . "[ID = " . $childParentid->id . "] " . $name . ": " . $childParentid->title . " - " . $childParentid->publisher . " (" . $childParentid->year . $edition . ")";
        }

        return $out;
    }

    public function modifier()
    {
        return $this->hasOne(\App\Models\User::class, 'id', 'modifier_id');
    }

    public function creator()
    {
        return $this->hasOne(\App\Models\User::class, 'id', 'user_id');
    }

    public function places()
    {
        return $this->belongsToMany(Place::class, 'place_ref')
            ->withTimestamps();
    }

    public function placesOriginal()
    {
        return $this->belongsToMany(Place::class, 'place_ref', 'ref_id', 'place_original_id')
            ->withTimestamps();
    }

    public function identifiers($api = false)
    {
        if ($api == true) {
            return $this->hasMany(Identifier::class, 'ref_id')->select('identifier_type_id', 'value', 'comment', 'license_id');
        } else
            return $this->hasMany(Identifier::class, 'ref_id');

    }

    public function files()
    {
        return $this->hasMany(File::class, 'ref_id');
    }

    public function language_source()
    {
        return $this->hasOne(Language::class, 'id', 'language_source_id');
    }

    public function language_target()
    {
        return $this->hasOne(Language::class, 'id', 'language_target_id');
    }

    public function names()
    {
        return $this->belongsToMany(Name::class, 'name_ref')->withPivot('role_id', 'position')->withTimestamps();
    }

    public function genre()
    {
        return $this->hasOne(Genre::class, 'id', 'genre_id');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'name_ref')->withPivot('role_id', 'position')->withTimestamps();
    }

    public function status()
    {
        return $this->hasOne(Statuse::class, 'id', 'status_id');
    }

    public function type()
    {
        return $this->hasOne(Type::class, 'id', 'type_id');
    }


    public function groups($api = false)
    {
        if ($api == true) {
            return $this->belongsToMany(Group::class, 'group_ref')->select('group_id', 'name');
        } else
            return $this->belongsToMany(Group::class, 'group_ref');
    }


    private function keywordsRelation(): BelongsToMany
    {
        return $this->belongsToMany(Keyword::class, 'keyword_ref');
    }

    // Keep the API-facing relation name stable.
    public function keywords4Api(): BelongsToMany
    {
        return $this->keywords()->select('keyword_id', 'name', 'translation', 'name_id');
    }

    // Backward-compatible alias used across existing UI/services.
    public function keywordItems(): BelongsToMany
    {
        return $this->keywordsRelation();
    }

    public function keywords(): BelongsToMany
    {
        return $this->keywordsRelation();
    }

    static function showRecentPublications($number)
    {
        $authorRoleId = ReferenceDataCache::roles()
            ->where('name', 'author')
            ->pluck('id')
            ->first();

        $authorSortSubquery = DB::table('name_ref as nr_author')
            ->join('names as n_author', 'n_author.id', '=', 'nr_author.name_id')
            ->where('nr_author.role_id', '=', $authorRoleId)
            ->selectRaw('nr_author.ref_id, MIN(n_author.name) as author_name')
            ->groupBy('nr_author.ref_id');

        return self::query()
            ->leftJoinSub($authorSortSubquery, 'author_sort', function ($join) {
                $join->on('author_sort.ref_id', '=', 'refs.id');
            })
            ->select('refs.*')
            ->orderBy('refs.created_at', 'desc')
            ->orderBy('author_sort.author_name', 'asc')
            ->orderBy('refs.title', 'asc')
            ->orderBy('refs.publisher', 'asc')
            ->orderBy('refs.year', 'asc')
            ->orderBy('refs.edition', 'asc')
            ->take($number)
            ->get();
    }

    public static function sendMailOnError($function, $error, $e, $id)
    {
        $administrator = config('yarm.sys_administrator');
        if (!is_string($administrator) || trim($administrator) === '') {
            return;
        }

        Mail::raw($function . $error . '(' . $e . ')', function ($m) use ($administrator, $id, $error) {
            $m->to($administrator)->subject($error . '! Id =' . $id);
        });
    }

    public static function getLanguageFromES($ids)
    {

        try {
            $searchIndex = app(SearchIndex::class);
            if (!$searchIndex->available()) {
                return false;
            }

            return $searchIndex->detectedLanguage($ids);
        } catch (\Throwable $e) {
            //FileController::sendMailOnError('Model Refs - download Citation from ES ', ' / Error reading ES ', $e->getMessage() . '), ' . $ids[0], '');
            return false;
        }
    }


    public static function downloadCitationES($ids)
    {
        if (strtolower((string) Style::getNameStyle()) !== 'yarm') {
            return false;
        }

        try {
            $searchIndex = app(SearchIndex::class);
            if (!$searchIndex->available()) {
                return false;
            }

            return $searchIndex->citation($ids);
        } catch (\Throwable $e) {
            FileController::sendMailOnError('Model Refs - download Citation from ES ', ' / Error reading ES ', $e->getMessage() . '), ' . $ids[0], '');
            return false;
        }
    }


    public
    function prepareDataForCitation()
    {
        $data = $this->prepareDataset(false, true);

        //preformat Names/Roles - all formats

        //if more then 3 persons, cut string after the first person (first '; ') + et al.
        if (!empty($data['author'])) {
            $data['author_full'] = $data['author'];
            $data['author'] = $this->personsEtAl($data['author'], 3);
        }
        if (!empty($data['editor'])) {
            $data['editor_full'] = $data['editor'];
            $data['editor'] = $this->personsEtAl($data['editor'], 10);
        }
        if (!empty($data['illustrator'])) {
            $data['illustrator'] = $this->personsEtAl($data['illustrator'], 3);
        }
        if (!empty($data['translator'])) {
            $data['translator'] = $this->personsEtAl($data['translator'], 3);
        }

        //add comments for translator and illustrator - all formats
        if (!empty($data['illustrator']) and !empty($data['comments_on_illustrations']))
            $illustrator = $data['illustrator'] . ' [' . $data['comments_on_illustrations'] . ']';
        if (empty($data['illustrator']) and !empty($data['comments_on_illustrations']))
            $illustrator = $data['comments_on_illustrations'];
        if (!empty($data['translator']) and !empty($data['comments_on_translation']))
            $translator = $data['translator'] . ' [' . $data['comments_on_translation'] . ']';
        if (empty($data['translator']) and !empty($data['comments_on_translation']))
            $translator = $data['comments_on_translation'];

        //add comments for preface_postface
        if (!empty($data['preface_postface'])) {
            if (!empty($data['comments_on_preface_postface']))
                $preface_postface = $data['preface_postface'] . ' [ ' . $data['comments_on_preface_postface'] . ']';
        } else {
            if (!empty($data['comments_on_preface_postface']))
                $preface_postface = '[' . $data['comments_on_publication'] . ']';
        }

        //check if title or subtitle ends with '!' or '?'
        $data['titleNoDot'] = false;
        if ($data['subtitle'] != '') {
            if ($data['subtitle'][-1] == '!' or $data['subtitle'][-1] == '?') {
                $data['titleNoDot'] = true;
            } else {
                if ($data['title'][-1] == '!' or $data['title'][-1] == '?') {
                    $data['titleNoDot'] = true;
                }
            }
        }

        //check pages on '–'
        if (strpos($data['pages'], '–') == true)
            $data['usePp'] = true;
        else
            $data['usePp'] = false;

        //concatenate issue
        $issue = '';
        if (!empty($data['issue'])) {
            if (!empty($data['issue_title']))
                $issue = ' (' . $data['issue_title'] . '';
            if (!empty($data['volume']))
                $issue .= $data['volume'] . ')';
            else
                $issue .= ')';
        } else {
            if (!empty($data['issue_title'])) {
                $issue = $data['issue_title'];
                if (!empty($data['volume']))
                    $issue .= $data['volume'] . ')';
                else
                    $issue .= ')';
            } else {
                if (!empty($data['volume']))
                    $issue = ' (' . $data['volume'] . ')';
            }
        }

        /* if (!empty($data['physical_description']))
             $data['physical_description'] = '[' . $data['physical_description'] . ']';*/

        //add subtitle - all formats
        if (!empty($data['subtitle']))
            $data['title'] .= ' - ' . $data['subtitle'];

        return $data;

    }

    private
    function personsEtAl($string, $max)
    {
        //if more then 3 persons, cut string after the first person (first '; ') + et al.
        if (count_chars($string)[59] > $max) {
            $string = mb_substr($string, 0, strpos($string, '; '), "UTF-8") . ' et al. ';
        }
        return $string;
    }

    public
    function prepareSlimDataset($criterion)
    {
        $arrayFormPersons = [];
        $role = Role::where('name', '=', $criterion)->first();

        $dataSet = [];

        if (isset($role)) {
            $persons = $this->names()->get();
            $string = '';
            $first = true;
            foreach ($persons as $person) {
                if ($person->original['pivot_role_id'] == $role['id']) {
                    if (!$first)
                        $string .= '; ';
                    $first = false;

                    if (isset($person['first_name']) and !empty($person['first_name'])) {
                        $string .= $person['name'] . ', ' . preg_replace("/#.*/", '', $person['first_name']);
                    } else {
                        $string .= $person['name'];
                    }
                }
            }
            if (empty($string)) {
                $arrayFormPersons[$role['name']] = 'null';
            } else {
                $arrayFormPersons[$role['name']] = $string;
            }
            $dataSet = $arrayFormPersons;
        } else {
            switch ($criterion) {
                case 'type':
                    $dataSet[$criterion] = $this->type->name ?? 'Book Whole';
                    break;
                case 'language_source':
                    $dataSet[$criterion] = $this->language_source->name ?? '';
                    break;
                case 'language_target':
                    $dataSet[$criterion] = $this->language_target->name ?? '';
                    break;
                case 'place':
                    $dataSet[$criterion] = $this->places->first()->name ?? '';
                    break;
                default:
                    $dataSet[$criterion] = $this->$criterion;
                    break;
            }
        }

        $dataSet['id'] = $this->id;

        return $dataSet;
    }

    private function createLifedata($person)
    {

        $birthYear = $person['birth_year'];
        $deathYear = $person['death_year'];
        $lifeData = '';

        if (!empty($birthYear)) {
            if (!empty($deathYear)) {
                $lifeData = ' (' . $birthYear . ' - ' . $deathYear . ')';
            } else {
                $lifeData = ' (' . $birthYear . ' - )';
            }
        }
        return $lifeData;
    }

    private
    function createStringWithNames($persons, $role)
    {

        $first = true;
        $string = '';
        $stringWithLifedata = '';
        $lifeData = '';

        foreach ($persons as $person) {

            if ($person->original['pivot_role_id'] == $role['id']) {

                if (!$first) {
                    $string .= '; ';
                    $stringWithLifedata .= '; ';
                }
                $first = false;

                $lifeData = $this->createLifedata($person);

                if (isset($person['first_name']) and !empty($person['first_name'])) {
                    $string .= $person['name'] . ', ' . preg_replace("/#.*/", '', $person['first_name']);
                    $stringWithLifedata .= $person['name'] . ', ' . preg_replace("/#.*/", '', $person['first_name']) . $lifeData;

                } else {
                    $string .= $person['name'];
                    $stringWithLifedata .= $person['name'] . $lifeData;
                }
            }
        }
        return [$string, $stringWithLifedata];
    }

    private
    function makeArrayWithPersons($persons, $role)
    {

        $namesWithInfo = [];
        $name = '';

        foreach ($persons as $person) {
            if ($person->original['pivot_role_id'] == $role['id']) {
                if (isset($person['first_name']) and !empty($person['first_name'])) {
                    $name .= $person['name'] . ', ' . preg_replace("/#.*/", '', $person['first_name']);
                } else {
                    $name .= $person['name'];
                }
                $viaf_id = (isset($person->VIAF_id)) ? $person->VIAF_id : 'null';
                $id = (isset($person->id)) ? $person->id : 'null';
                $wikidata_id = (isset($person->WIKIDATA_id)) ? $person->WIKIDATA_id : 'null';
                $namesWithInfo[] = ["Name" => $name, "yarm_id" => $id, "viaf_id" => $viaf_id, "wikidata_id" => $wikidata_id];
                $name = '';
            }
        }
        return $namesWithInfo;

    }

    public function convertMarkdownToHTML($string, bool $websiteOutput = false)
    {
        $string=app(\Yarm\Yarm\Services\ExtensionRegistry::class)->apply('import.notes-display-normalize',(string)$string);
        if ($websiteOutput) $string=app(\Yarm\Yarm\Services\ImportNoteService::class)->removeImporterNotes($string);
        if ($websiteOutput) {
            $imagePath = '/' . strtolower(config('yarm.sys_name')) . '/image?filename=';
            $absoluteImagePrefix = rtrim(config('app.url'), '/') . $imagePath;
            $string = str_replace($absoluteImagePrefix, $imagePath, (string) $string);
        }

        $importerNoteBlocks = [];
        $importReviewCompleted = (str_contains((string) $string, 'Language review:')
                || str_contains((string) $string, 'Classification review required'))
            && (int) $this->status_id > 0
            && (int) $this->status_id === (int) app(ReferenceDataResolver::class)->statusId('Checked');
        $string = preg_replace_callback(
            '/\[YARM_IMPORTER_NOTE_START\](.*?)\[YARM_IMPORTER_NOTE_END\]/su',
            function (array $matches) use (&$importerNoteBlocks, $importReviewCompleted): string {
                $token = 'YARM_IMPORTER_NOTE_' . count($importerNoteBlocks);
                $lines = array_values(array_filter(array_map(
                    static fn ($line): string => trim((string) $line),
                    preg_split('/\R/u', trim((string) ($matches[1] ?? ''))) ?: []
                )));
                $heading = array_shift($lines) ?: 'Importer changes during import';
                $items = array_values(array_filter($lines, static fn ($line): bool => str_starts_with($line, '- ')));
                if ($importReviewCompleted && str_contains((string) ($matches[1] ?? ''), '"import_information"')) {
                    // Checked is the editor's completed review. Secondary records
                    // legitimately leave the primary/literature flags unset.
                    // Suppress only resolved review reminders, not source evidence
                    // or unrelated import problems; never rewrite stored notes.
                    $items = array_values(array_filter($items, static fn ($line): bool =>
                        !preg_match('/^-\s*(?:Language review:|Classification review required\b)/iu', $line)));
                }
                $itemHtml = implode('', array_map(
                    static fn ($line): string => '<li>' . e(ltrim(mb_substr($line, 2))) . '</li>',
                    $items
                ));
                if (str_contains((string) ($matches[1] ?? ''), '"import_information"')) {
                    // Evidence is shown through the package's expandable details section.
                    $importerNoteBlocks[$token] = $itemHtml === '' ? ''
                        : '<div class="alert alert-warning yarm-importer-note" role="alert" data-yarm-importer-note="1">'
                            . '<strong>'.e(__('Import needs attention')).'</strong><ul class="mb-0">'.$itemHtml.'</ul></div>';
                    return "\n\n".$token."\n\n";
                }
                $importerNoteBlocks[$token] = '<div class="alert alert-danger yarm-importer-note" role="alert" data-yarm-importer-note="1">'
                    . '<strong>' . e($heading) . '</strong>'
                    . ($itemHtml !== '' ? '<ul class="mb-0">' . $itemHtml . '</ul>' : '')
                    . '</div>';

                return "\n\n" . $token . "\n\n";
            },
            (string) $string
        ) ?? (string) $string;

        $environment = new Environment([
            'allow_unsafe_links' => false,
            'html_input' => 'escape',
            'max_nesting_level' => 50
        ]);

        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new TableExtension);
        $environment->addExtension(new AttributesExtension());

        $converter = new MarkdownConverter($environment);

        $html = new HtmlString($converter->convert($string)->getContent());
        $html = str_replace('\\</p>', '</p>', $html);
        $html = preg_replace('/<a(?![^>]*\btarget=)/i', '<a target="_blank" rel="noopener noreferrer"', (string) $html);
        $html = preg_replace(
            '/<p>(Auto-check failed:.*?)<\/p>/isu',
            '<p class="text-danger font-weight-bold">$1</p>',
            (string) $html
        );

        foreach ($importerNoteBlocks as $token => $block) {
            $html = str_replace('<p>' . $token . '</p>', $block, (string) $html);
            $html = str_replace($token, $block, (string) $html);
        }

        return $html;

    }

//    public
//    function prepareDataset_old($json = false, $convNote2HTML = false)
//    {
//        $infoWithLifedata = '';
//        $arrayFormPersons = [];
//        $persons = [];
//
//        $roles =  Role::roles();
//
//        $group_ids = $this->relationLoaded('groups')
//                   ? $this->getRelation('groups')->pluck('pivot.group_id')->all() ?? []
//                   : $this->groups()->pluck('group_id') ?? [];
//
//        $persons = $this->relationLoaded('names')
//            ?$this->getRelation('names') ?? []
//            : $this->names()->get() ?? [];
//
//        foreach ($roles as $role) {
//            $string = '';
//            $stringWithInfo = '';
//            $first = true;
//
//            $roleNameAndId = [];
//            $roleNameAndId['name'] = $role;
//            $roleNameAndId['id'] = array_search($role, $roles) + 1;
//
//            if ($json)
//                $info = self::makeArrayWithPersons($persons, $roleNameAndId);
//            else {
//                list($info,$infoWithLifedata) = self::createStringWithNames($persons, $roleNameAndId);
//            }
//
//            if (!empty($info)) {
//                $arrayFormPersons[$roleNameAndId['name']] = $info;
//                $arrayFormPersons[$roleNameAndId['name'] . '_withLifedata'] = $infoWithLifedata;
//            } else {
//                if ($json == false) {
//                    $arrayFormPersons[$roleNameAndId['name']] = '';
//                } else
//                    $arrayFormPersons[$roleNameAndId['name']] = 'null';
//            }
//        }
//
//        $dataSet = $arrayFormPersons;
//
//
//        //$dataSet['groups'] = Group::findMany($group_ids);
//        $dataSet['groups'] = $this->relationLoaded('groups') ? $this->getRelation('groups') : Group::findMany($group_ids) ?? [];
//
//        if (isset($this->modifier->name))
//            $dataSet['modifier'] = $this->modifier->name;
//        else
//            $dataSet['modifier'] = 'Admin';
//
//        if (isset($this->creator->name))
//            $dataSet['creator'] = $this->creator->name;
//        else
//            $dataSet['creator'] = 'Admin';
//
//        if (isset($this->type->name))
//            $dataSet['type'] = $this->type->name;
//        else
//            $dataSet['type'] = 'Book Whole';
//
//        $dataSet['geoPlace'] = $this->relationLoaded('places')
//            ? $this->getRelation('places')->first()->name ?? ''
//            : $this->places()->first()->name ?? '';
//
//        $dataSet['language_target'] = cache()->has('languages_all')
//            ? cache::get('languages_all')->where('id', $this->language_target_id)->first()->name ?? 'Unknown'
//            : $this->language_target()->pluck('name')->first() ?? 'Unknown';
//
//        $dataSet['language_source'] = cache()->has('languages_all')
//            ? cache::get('languages_all')->where('id', $this->language_source_id)->first()->name ?? 'Unknown'
//            : $this->language_source()->pluck('name')->first() ?? 'Unknown';
//
//        if (isset($this->genre->name))
//            $dataSet['genre'] = $this->genre->name;
//        else
//            $dataSet['genre'] = '';
//
//        $dataSet['keywords'] = $this->relationLoaded('keywords')
//            ? $this->getRelation('keywords')->pluck('name')->all() ?? ''
//            : $this->keywords()->pluck('keywords.name')->toArray() ?? '';
//
//        $asher = $this->relationLoaded('keywords')
//        ? $this->getRelation('keywords')->filter(fn ($k) => Str::startsWith($k->name ?? '', 'BT '))
//            ->pluck('name')
//            ->first() ?? null
//        : $this->keywords()->where('keywords.name', 'like', 'BT %')->pluck('keywords.name')->first() ?? null;
//
//        if (isset($asher)) {
//            $dataSet['asherNr'] = str_replace('BT ','', $asher);
//        } else {
//            $dataSet['asherNr'] = '';
//        }
//
//        $typesWithUrl = [3, 4, 8, 11, 21, 22, 24, 26, 29, 30, 31];
//
//        $dataSet['url'] = [];
//        $dataSet['doi'] = [];
//
//        $identifiersType11 = $this->relationLoaded('identifiers')
//            ? $this->getRelation('identifiers')?->where('identifier_type_id', 11)->all() ?? null
//            : $this->identifiers()->where('identifier_type_id', '=', 11)->get() ?? null;
//
//        $identifiersType3 = $this->relationLoaded('identifiers')
//            ? $this->getRelation('identifiers')?->where('identifier_type_id', 3)->all() ?? null
//            : $this->identifiers()->where('identifier_type_id', '=', 3)->get() ?? null;
//
//            if (isset($identifiersType11)) {
//                foreach ($identifiersType11 as $identifier11) {
//                    $dataSet['url'][] = $identifier11->value;
//                }
//            }
//            if (isset($identifiersType3)) {
//                foreach ($identifiersType3 as $identifier3) {
//                    $dataSet['doi'][] = $identifier3->value;
//                }
//            }
//        }
//
//        $exclude = ['name2', 'alternativeNames2', 'VIAF_id2', 'ISNI_id2', 'WIKIDATA_id2', 'gender2', 'nationality2', 'birth_year2', 'death_year2', 'name11', 'alternativeNames11', 'VIAF_id11', 'ISNI_id11', 'WIKIDATA_id11', 'gender11', 'nationality11', 'birth_year11', 'death_year11', 'name', 'first_name', 'roles', 'position'];
//
//        foreach (array_keys($this->attributes) as $entry) {
//            if (!in_array($entry, $exclude))
//                //if ($entry != 'name' and $entry != 'first_name' and $entry != 'roles' and $entry != 'position')
//                $dataSet[$entry] = $this[$entry];
//        }
//
//        $dataSet['types'] = cache()->has('types')
//        ? cache::get('types')->pluck('name')
//        : Type::where('enabled', '=', 'true')->pluck('name');
//
//        $dataSet['specialRoles'] = ['composer', 'director', 'producer', 'txtwriter'];
//        $dataSet['showNoTypes'] = ['Abstract', 'Book Chapter', 'Book Whole', 'Comic', 'Conference Article', 'Conference Volume', 'Graphic Novel', 'Manual',
//            'Manuscript', 'Map', 'Miscellaneous', 'Newspaper Article', 'Patent', 'Website'];
//
//        //Convert Markdown in Notes to html
//        if (isset($this->notes) and ($json == false && $convNote2HTML == true)) {
//            $dataSet['notes'] = $this->convertMarkdownToHTML($this->notes);
//        }
//
//        return $dataSet;
//    }

    /**
     * @param bool $json When true, produce array payloads for person roles.
     * @param bool $convNote2HTML When true (and not JSON), converts notes Markdown to HTML.
     * @param bool $websiteOutput When true, render local image-note links relative to the current host.
     * @return array
     */
    public function prepareDataset(bool $json = false, bool $convNote2HTML = false, bool $websiteOutput = false): array
    {
        $arrayFormPersons = [];
        $roles = Role::roles();
        $groupsEnabled = ReferenceDataCache::groups();
        $typesEnabled = ReferenceDataCache::types();
        $languagesAll = ReferenceDataCache::languages();

        $groups = $this->relationLoaded('groups')
            ? ($this->getRelation('groups') ?? collect())
            : $this->groups()->get();

        $group_ids = $groups->pluck('pivot.group_id')->filter()->all()
            ?: $groups->pluck('id')->all();

        $persons = $this->relationLoaded('names')
            ? $this->getRelation('names') ?? []
            : $this->names()->get() ?? [];

        // Build per-role info
        foreach ($roles as $index => $role) {
            $roleInfo = [
                'name' => $role,
                'id' => app(ReferenceDataResolver::class)->roleId($role),
            ];

            if ($json) {
                $info = self::makeArrayWithPersons($persons, $roleInfo);
                $infoWithLifedata = ''; // not used in JSON mode
            } else {
                [$info, $infoWithLifedata] = self::createStringWithNames($persons, $roleInfo);
            }

            if (!empty($info)) {
                $arrayFormPersons[$role] = $info;
                $arrayFormPersons[$role . '_withLifedata'] = $infoWithLifedata ?? '';
            } else {
                $arrayFormPersons[$role] = $json ? 'null' : '';
            }
        }

        $dataSet = $arrayFormPersons;

        //$dataSet['groups']
        $dataSet['groups'] = $this->relationLoaded('groups')
            ? $groups
            : $groupsEnabled->whereIn('id', $group_ids)->values();

        // Modifier / Creator / Type
        $dataSet['modifier'] = $this->modifier->name ?? 'Admin';
        $dataSet['creator'] = $this->creator->name ?? 'Admin';
        //$dataSet['type']= $this->type->name ?? 'Book Whole';

        // Types (prefer cache)
        $dataSet['types'] = $typesEnabled->pluck('name')->all();

        $dataSet['type'] = data_get($typesEnabled->firstWhere('id', $this->type_id), 'name', 'Book Whole');

        // Geo place name (safe)
        $dataSet['geoPlace'] = $this->relationLoaded('places')
            ? $this->getRelation('places')?->first()?->name ?? ''
            : $this->places()->first()->name ?? '';

        $dataSet['language_target'] = data_get($languagesAll->firstWhere('id', $this->language_target_id), 'name', 'Unknown');

        $dataSet['language_source'] = data_get($languagesAll->firstWhere('id', $this->language_source_id), 'name', 'Unknown');

        // Genre
        $dataSet['genre'] = $this->genre->name ?? '';

        // Keywords list
        $dataSet['keywords'] = $this->relationLoaded('keywords')
            ? ($this->getRelation('keywords')?->pluck('name')->all() ?? [])
            : $this->keywords()->pluck('keywords.name')->toArray() ?? [];

        // Asher number (first keyword starting with "BT ")
        $asher = $this->relationLoaded('keywords')
            ? $this->getRelation('keywords')
                ->first(fn($k) => Str::startsWith($k->name ?? '', 'BT '))
                ?->name
            : $this->keywords()
                ->where('keywords.name', 'like', 'BT %')
                ->value('keywords.name');

        $dataSet['asherNr'] = $asher ? str_replace('BT ', '', $asher) : '';

        // URL/DOI identifiers are generic reference data. Presentation
        // packages decide whether and how to display them.
        $dataSet['url'] = [];
        $dataSet['doi'] = [];

        $urlIdentifierTypeId = app(ReferenceDataResolver::class)->identifierTypeId('url');
        $doiIdentifierTypeId = app(ReferenceDataResolver::class)->identifierTypeId('DOI');
        $identifiersType11 = $this->relationLoaded('identifiers')
            ? $this->getRelation('identifiers')?->where('identifier_type_id', $urlIdentifierTypeId)->all() ?? []
            : $this->identifiers()->where('identifier_type_id', '=', $urlIdentifierTypeId)->get();

        $identifiersType3 = $this->relationLoaded('identifiers')
            ? $this->getRelation('identifiers')?->where('identifier_type_id', $doiIdentifierTypeId)->all() ?? []
            : $this->identifiers()->where('identifier_type_id', '=', $doiIdentifierTypeId)->get();

        foreach ($identifiersType11 as $identifier11) {
            $dataSet['url'][] = $identifier11->value;
        }
        foreach ($identifiersType3 as $identifier3) {
            $dataSet['doi'][] = $identifier3->value;
        }

        // Copy attributes except excluded ones
        $exclude = [
            'name2', 'alternativeNames2', 'VIAF_id2', 'ISNI_id2', 'WIKIDATA_id2', 'gender2',
            'nationality2', 'birth_year2', 'death_year2', 'name11', 'alternativeNames11',
            'VIAF_id11', 'ISNI_id11', 'WIKIDATA_id11', 'gender11', 'nationality11',
            'birth_year11', 'death_year11', 'name', 'first_name', 'roles', 'position',
        ];

        foreach (array_keys($this->attributes) as $key) {
            if (!in_array($key, $exclude, true)) {
                $dataSet[$key] = $this[$key];
            }
        }


        // Misc flags
        $dataSet['specialRoles'] = ['composer', 'director', 'producer', 'txtwriter'];
        $dataSet['showNoTypes'] = [
            'Abstract', 'Book Chapter', 'Book Whole', 'Comic', 'Conference Article',
            'Conference Volume', 'Graphic Novel', 'Manual', 'Manuscript', 'Map',
            'Miscellaneous', 'Newspaper Article', 'Patent', 'Website',
        ];

        // Convert Markdown in notes to HTML (only when not JSON)
        if (!empty($this->notes) && !$json && $convNote2HTML) {
            $dataSet['notes'] = $this->convertMarkdownToHTML($this->notes, $websiteOutput);
        }

        return $dataSet;
    }

    public
    function RolesWithNames($api = false)
    {

        $data = $this->names()->get();
        $roles = ReferenceDataCache::roles()->sortBy('name')->values();
        $RolesWithPersons = [];

        foreach ($roles as $role) {
            $RolesWithPersons[$role['name']] = [];
        }
        foreach ($data as $name) {
            $hasData = false;
            foreach ($name->getFillable() as $attr) {
                if ($attr != 'id' && $attr != 'name' && $attr != 'first_name' && $attr != 'checked' && $attr != 'auto_success') {
                    if ($name[$attr] != null || $name[$attr] != '') $hasData = true;
                }
            }
            foreach ($roles as $r) {
                if ($name->original['pivot_role_id'] == $r['id']) {
                    if ($api == true) {
                        $nameFields = ['id', 'name', 'first_name', 'VIAF_id', 'WIKIDATA_id',
                            'ISNI_id', 'GND_id', 'ORCID_id', 'gender', 'address', 'nationality',
                            'birth_year', 'death_year', 'information'];
                        $values = [];
                        foreach ($nameFields as $field) {
                            if (isset($name[$field])) {
                                $values[$field] = $name[$field];
                            }
                        }
                        $RolesWithPersons[$r['name']][] = $values;
                    } else {
                        $RolesWithPersons[$r['name']][] = [
                            'id' => $name['id'],
                            'name' => $name['name'],
                            'first_name' => $name['first_name'],
                            'has_data' => $hasData
                        ];
                    }
                }
            }
        }

        return $RolesWithPersons;
    }


    public
    function list_names_columns($table)
    {
        $columns_names = DB::getSchemaBuilder()->getColumnListing($table);
        return $columns_names;
    }

    public
    function reformatFirstName($name)
    {
        $lastName = explode(',', $name)[0];

        if (count(explode(',', $name)) > 1) {
            return $lastName . ', ' . self::refactorFirstName(explode(',', $name)[1]);
        } else {
            return $lastName;
        }
    }

    public
    function reformatFirstNameAlt($name)
    {
        if (strpos($name, ',') !== false) {
            $lastName = explode(',', $name)[0];
            if (count(explode(',', $name)) > 1) {
                return self::refactorFirstName(explode(',', $name)[1]) . '&nbsp;' . $lastName;
            } else {
                return $lastName;
            }
        } else {
            return $name;
        }
    }

    public
    function reformatFullName($name)
    {
        $lastName = explode(',', $name)[0];

        if (count(explode(',', $name)) > 1) {
            return explode(',', $name)[1] . '&nbsp;' . $lastName;
        } else {
            return $lastName;
        }
    }

    function refactorFirstName($firstName)
    {
        $arrayNonFirstNames = ['de', 'van', 'di', 'del', 'da', 'degli', 'dalla', 'zu', 'von', 'von', 'zu', 'vom', 'zum', 'vom', 'und', 'zum', 'der', 'dem', 'de', 'd’', 'du', 'des', 'van', 'de', 'ter'];
        $firstName = trim($firstName);
        $firstNameShort = '';

        foreach (explode(' ', $firstName) as $firstNamePart) {
            if ($firstNamePart) {
                if ($firstNamePart[0] == '(' or ($firstNamePart == 'et' && strpos($firstName, 'al.') !== false))
                    break;
                if (strpos($firstName, 'et al.') !== false) {
                    if (strpos($firstName, '-')) {
                        $firstNameShort = $firstNameShort . $this->splitFirstnames($firstNamePart) . '.' . ' et al.';
                    } else {
                        $firstNameShort = $firstNameShort . strtoupper(mb_substr($firstNamePart, 0, 1, "UTF-8")) . '.' . ' et al.';
                    }
                } else {
                    if (strpos($firstName, '-')) {
                        $firstNameShort = $firstNameShort . $this->splitFirstnames($firstNamePart) . '';
                    } else {
                        if (in_array($firstNamePart, $arrayNonFirstNames)) {
                            $firstNameShort .= ' ' . $firstNamePart;
                        } else {
                            $firstNameShort .= strtoupper(mb_substr($firstNamePart, 0, 1)) . '.';
                        }
                    }

                }

            }
        }
        return $firstNameShort;
    }

    private
    function splitFirstnames($firstName)
    {
        $fns_string = '';
        $start = 0;
        foreach (explode('-', $firstName) as $fn) {
            if ($start == 0) {
                $fns_string .= strtoupper(mb_substr($fn, 0, 1, "UTF-8")) . '.';
                $start++;
            } else {
                $fns_string .= '-' . strtoupper(mb_substr($fn, 0, 1, "UTF-8")) . '.';
            }
        }
        return $fns_string;
    }


    public
    function NamesWithData()
    {
        if ($this->relationLoaded('names')) {
            $names = $this->names
                ->filter(fn($item) => !is_null($item['WIKIDATA_id'])
                    || !is_null($item['VIAF_id'])
                    || !is_null($item['ISNI_id'])
                    || !is_null($item['GND_id'])
                    || !is_null($item['ORCHID_id'])
                );
        } else {
            $query = $this->names();
            $query->Where(function ($query) {
                $query->orWhereNotNull('WIKIDATA_id');
                $query->orWhereNotNull('VIAF_id');
                $query->orWhereNotNull('ISNI_id');
                $query->orWhereNotNull('GND_id');
                $query->orWhereNotNull('ORCID_id');
            });
            $names = $query->get();
        }

        return $names;

    }

    public function getFilesWithTxt()
    {
        $this->loadMissing('files');

        return $this->files
            ->filter(fn ($f) => Str::endsWith(Str::lower($f->name), ['.txt', '.pdf']))
            ->count();
    }
    public
    static function getChaptersList($id)
    {
        $ref = Ref::find($id);
        return self::getChapters($ref->title);
    }

    public
    static function getChapters($title)
    {
        $resolver = app(ReferenceDataResolver::class);
        $authorRoleId = $resolver->roleId('author');

        $authorSubquery = DB::table('name_ref as nr_author')
            ->leftJoin('names as n_author', 'n_author.id', '=', 'nr_author.name_id')
            ->where('nr_author.role_id', '=', $authorRoleId)
            ->groupBy('nr_author.ref_id')
            ->selectRaw('nr_author.ref_id, MIN(n_author.name) as name1, MIN(n_author.first_name) as fname1, MIN(nr_author.position) as position, MIN(nr_author.role_id) as role_id');

        $query = Ref::select('refs.id', 'chapter_author.name1', 'chapter_author.fname1', 'chapter_author.position', 'chapter_author.role_id', 'refs.*');
        $query->leftJoinSub($authorSubquery, 'chapter_author', function ($join) {
            $join->on('chapter_author.ref_id', '=', 'refs.id');
        });
        $query->orderBy('name1', 'asc');
        $query->orderBy('fname1', 'asc');
        $query->orderBy('refs.title', 'asc');
        $query->orderBy('role_id', 'asc');
        $query->where('container', '=', $title);
        $query->where('type_id', '=', $resolver->typeId('Book Chapter'));
        $query->where('position', '=', 1);

        return $query->distinct()->get();

    }

    public
    static function getChildrenSecondary($ref_id, ?\Illuminate\Http\Request $readRequest = null): array
    {
        return Child_parent::getChildrenSecondariesForRef($ref_id, $readRequest);
    }

    public
    static function getParentsPrimary($ref_id): array
    {
        return Child_parent::getParentsPrimaryForRef($ref_id);
    }

    public
    static function getTranslations($ref_id): array
    {
        return Child_parent::getParentAndChildrenByType($ref_id, 'tr');
    }

    public
    static function getAdaptations($ref_id): array
    {
        return Child_parent::getParentAndChildrenByType($ref_id, 'adapt');
    }
}
