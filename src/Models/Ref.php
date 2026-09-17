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
use Yarm\Icontxt\Support\IConTxt\IConTxtCommon;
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
use Yarm\Yarm\Support\ElasticsearchSupport;

class Ref extends Model
{
    private const ICONTXT_COMMON_HELPER_SERVICE = 'Yarm\\Icontxt\\Services\\IConTxt\\IConTxtCommonHelperService';

    //Todo Wait for Update Laravelista/Comments
    //use Commentable;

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
        $readyReusableIConTxtRefIds = self::readyReusableIConTxtRefIdsForListing($refs);

        foreach ($refs as $ref) {
            $ref->setAttribute('_prefetched_child_pubs', false);
            $ref->setAttribute('_prefetched_parent_pubs', false);
            $ref->setAttribute('_prefetched_translations', false);
            $ref->setAttribute('_prefetched_adaptations', false);
            $ref->setAttribute('_prefetched_antho_chapters', false);
            $ref->setAttribute(
                '_prefetched_ready_icontxt_files',
                self::hasReadyIConTxtFileInLoadedFiles($ref) || isset($readyReusableIConTxtRefIds[$ref->id])
            );
            $ref->setAttribute('_prefetched_ready_icontxt_info_files', self::hasReadyIConTxtInfoFileInLoadedFiles($ref));
        }

        $childPublicationParents = DB::table('child_parent')
            ->join('refs as child_refs', 'child_refs.id', '=', 'child_parent.child_pub_id')
            ->whereIn('child_parent.parent_id', $refIds)
            ->where('child_refs.primarytxt', '=', 'false')
            ->pluck('child_parent.parent_id')
            ->unique();

        foreach ($childPublicationParents as $refId) {
            $refsById[$refId]?->setAttribute('_prefetched_child_pubs', true);
        }

        $parentPublicationChildren = DB::table('child_parent')
            ->join('refs as parent_refs', 'parent_refs.id', '=', 'child_parent.parent_id')
            ->whereIn('child_parent.child_pub_id', $refIds)
            ->where('parent_refs.primarytxt', '=', 'true')
            ->pluck('child_parent.child_pub_id')
            ->unique();

        foreach ($parentPublicationChildren as $refId) {
            $refsById[$refId]?->setAttribute('_prefetched_parent_pubs', true);
        }

        $translationIds = DB::table('child_parent')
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

        $anthologyTitles = $refs
            ->filter(fn ($ref) => $ref->type_id == 6 && !empty($ref->title))
            ->pluck('title')
            ->unique()
            ->values();

        if ($anthologyTitles->isNotEmpty()) {
            $containers = DB::table('refs')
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
                ? $ref->names->first(fn ($name) => (int) ($name->pivot->role_id ?? 0) === 2)?->id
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
    }

    private static function hasReadyIConTxtFileInLoadedFiles(Ref $ref): bool
    {
        if (!$ref->relationLoaded('files')) {
            return false;
        }

        $helper = self::iConTxtCommonHelper();
        if ($helper === null) {
            return false;
        }

        return $ref->files->contains(function ($file) use ($helper) {
            return File::isIConTxtFile($file)
                && !File::isIConTxtInfoFile($file)
                && $helper->storedFileStatus($file) === self::iConTxtStatusReady();
        });
    }

    private static function hasReadyIConTxtInfoFileInLoadedFiles(Ref $ref): bool
    {
        if (!$ref->relationLoaded('files')) {
            return false;
        }

        $helper = self::iConTxtCommonHelper();
        if ($helper === null) {
            return false;
        }

        return $ref->files->contains(function ($file) use ($helper) {
            return File::isIConTxtInfoFile($file)
                && $helper->storedFileStatus($file) === self::iConTxtStatusReady();
        });
    }

    private static function readyReusableIConTxtRefIdsForListing($refs): array
    {
        if (!auth()->check()) {
            return [];
        }

        $helper = self::iConTxtCommonHelper();
        if ($helper === null) {
            return [];
        }

        $pathsByRef = [];
        $refIdsByPath = [];
        $singleRefLookup = $refs->count() === 1;

        foreach ($refs as $ref) {
            if ($ref->primarytxt !== 'true') {
                continue;
            }

            if ($singleRefLookup) {
                $ref->loadMissing(['names', 'places']);
            }

            $names = $ref->relationLoaded('names') ? $ref->names : collect();
            $country = $ref->relationLoaded('places')
                ? trim((string) ($ref->places->first()?->country ?? ''))
                : '';

            foreach ($names as $name) {
                $roleId = (int) ($name->pivot->role_id ?? 0);
                $base = trim((string) $name->name) . '_ID' . (int) $name->id;
                if ($base === '_ID0') {
                    continue;
                }

                $folders = match ($roleId) {
                    2 => ['authors', 'RAuthor_transnationals'],
                    7 => ['editors'],
                    8 => ['illustrators'],
                    11 => ['translators'],
                    default => [],
                };

                foreach ($folders as $folder) {
                    $pathsByRef[$ref->id][] = 'iConTxt/' . $folder . '/' . $base . '.txt';
                }

                if ($roleId === 2) {
                    if ($country !== '') {
                        $pathsByRef[$ref->id][] = 'iConTxt/RAuthor_nationals/' . $base . '_' . $country . '.txt';
                    }
                    $pathsByRef[$ref->id][] = 'iConTxt/RAuthor_nationals/' . $base . '.txt';
                }
            }

            $publisher = trim((string) ($ref->publisher ?? ''));
            if ($publisher !== '') {
                if ($country !== '') {
                    $pathsByRef[$ref->id][] = 'iConTxt/publishers/' . $publisher . '_ID0_' . $country . '.txt';
                }
                $pathsByRef[$ref->id][] = 'iConTxt/publishers/' . $publisher . '_ID0.txt';
                $pathsByRef[$ref->id][] = 'iConTxt/publishers/' . $publisher . '.txt';
            }

            $title = trim((string) ($ref->title ?? ''));
            if ($title !== '') {
                $contributor = $names->first(fn ($name) => in_array((int) ($name->pivot->role_id ?? 0), [2, 7, 11], true));
                $titleBase = $contributor
                    ? $title . '_' . trim((string) $contributor->name) . '_ID' . (int) $contributor->id
                    : $title . '_anonymous_ID0';

                $pathsByRef[$ref->id][] = 'iConTxt/contents/' . $titleBase . '.txt';
                $pathsByRef[$ref->id][] = 'iConTxt/contents/' . $title . '.txt';
                $pathsByRef[$ref->id][] = 'iConTxt/RBook_transnationals/' . $titleBase . '.txt';
                $pathsByRef[$ref->id][] = 'iConTxt/RBook_transnationals/' . $title . '.txt';
                if ($country !== '') {
                    $pathsByRef[$ref->id][] = 'iConTxt/RBook_nationals/' . $titleBase . '_' . $country . '.txt';
                }
                $pathsByRef[$ref->id][] = 'iConTxt/RBook_nationals/' . $titleBase . '.txt';
                $pathsByRef[$ref->id][] = 'iConTxt/RBook_nationals/' . $title . '.txt';
            }
        }

        foreach ($pathsByRef as $refId => $paths) {
            foreach (array_unique($paths) as $path) {
                $refIdsByPath[$path][$refId] = true;
            }
        }

        if ($refIdsByPath === []) {
            return [];
        }

        $readyRefIds = [];
        foreach (array_chunk(array_keys($refIdsByPath), 500) as $paths) {
            $files = File::whereIn('name', $paths)->get(['name', 'comment']);
            foreach ($files as $file) {
                if ($helper->storedFileStatus($file) !== self::iConTxtStatusReady()) {
                    continue;
                }

                foreach ($refIdsByPath[(string) $file->name] ?? [] as $refId => $_) {
                    $readyRefIds[$refId] = true;
                }
            }
        }

        return $readyRefIds;
    }

    private static function iConTxtCommonHelper(): ?object
    {
        if (!class_exists(self::ICONTXT_COMMON_HELPER_SERVICE)) {
            return null;
        }

        return app(self::ICONTXT_COMMON_HELPER_SERVICE);
    }

    private static function iConTxtStatusReady(): string
    {
        return class_exists(self::ICONTXT_COMMON_HELPER_SERVICE)
            ? constant(self::ICONTXT_COMMON_HELPER_SERVICE . '::STATUS_READY')
            : 'ready';
    }

    private static function iConTxtStatusMissing(): string
    {
        return class_exists(self::ICONTXT_COMMON_HELPER_SERVICE)
            ? constant(self::ICONTXT_COMMON_HELPER_SERVICE . '::STATUS_MISSING')
            : 'missing';
    }

    public function hasReadyIConTxtFilesForListing(): bool
    {
        if (array_key_exists('_prefetched_ready_icontxt_files', $this->attributes)) {
            return (bool) $this->attributes['_prefetched_ready_icontxt_files'];
        }

        $this->loadMissing('files');

        return self::hasReadyIConTxtFileInLoadedFiles($this)
            || isset(self::readyReusableIConTxtRefIdsForListing(collect([$this]))[$this->id]);
    }

    public function hasReadyIConTxtInfoFilesForListing(): bool
    {
        if (array_key_exists('_prefetched_ready_icontxt_info_files', $this->attributes)) {
            return (bool) $this->attributes['_prefetched_ready_icontxt_info_files'];
        }

        $this->loadMissing('files');

        return self::hasReadyIConTxtInfoFileInLoadedFiles($this);
    }

    public function checkChildPubs()
    {
        if (array_key_exists('_prefetched_child_pubs', $this->attributes)) {
            return (bool) $this->attributes['_prefetched_child_pubs'];
        }

        $pubs = ((count($this->children('child_pub_id')->where('primarytxt', '=', 'false')->get()) > 0)) ? true : false;
        if ($this->primarytxt != 'true') return $pubs;

        $refsViaKeywords = $this->checkChildrenKeyword();
        return $pubs || count($refsViaKeywords) > 0;
    }

    public function checkChildrenKeyword(?int $limit = 10)
    {
        $name_id = $this->names()->where('name_ref.role_id', '=', 2)->pluck('name_id')->first();
        if (isset($name_id)) {
            $keyword = Keyword::where('name_id', '=', $name_id)->first();
            if (isset($keyword)) {
                $query = $keyword->refs()
                    ->where('refs.language_target_id', '=', $this->language_target_id)
                    ->orderBy('created_at', 'DESC');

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
        if (array_key_exists('_prefetched_parent_pubs', $this->attributes)) {
            return (bool) $this->attributes['_prefetched_parent_pubs'];
        }

        return ((count($this->parents('child_pub_id')->where('primarytxt', '=', 'true')->get()) > 0)) ? true : false;
    }

    public function checkTranslations()
    {
        if (array_key_exists('_prefetched_translations', $this->attributes)) {
            return (bool) $this->attributes['_prefetched_translations'];
        }

        return ((count($this->children('child_tr_id')->get()) > 0) || (count($this->parents('child_tr_id')->get()) > 0)) ? true : false;
    }

    public function checkAdaptations()
    {
        if (array_key_exists('_prefetched_adaptations', $this->attributes)) {
            return (bool) $this->attributes['_prefetched_adaptations'];
        }

        return ((count($this->children('child_adapt_id')->get()) > 0) || (count($this->parents('child_adapt_id')->get()) > 0)) ? true : false;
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
                    && !str_contains($comment, 'covernf');
            });
    }

    public function checkAntho_Chapters()
    {
        if (array_key_exists('_prefetched_antho_chapters', $this->attributes)) {
            return (bool) $this->attributes['_prefetched_antho_chapters'];
        }

        if ($this->type_id == 6)
            if (count(REF::where('container', '=', $this->title)->get()) > 0)
                return true;
            else
                return false;

        return false;
    }


    public function hash($author = null)
    {

        $fields = ['title', 'container', 'year', 'edition'];
        $refData = $this->prepareDataset(false, false);

        if ($author == null)
            $hashData[] = $refData['author'];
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


    public function comments()
    {
        return $this->hasMany(\Yarm\Comments\Models\Comment::class, 'commentable_id')
            ->whereIn('commentable_type', \Yarm\Comments\Models\Comment::refModelTypes())
            ->orderBy('created_at');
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
        Mail::raw($function . $error . '(' . $e . ')', function ($m) use ($id, $error) {
            $m->to(config('yarm.sys_administrator'))->subject($error . '! Id =' . $id);
        });
    }

    public static function getLanguageFromES($ids)
    {

        try {
            $es = ElasticsearchSupport::model();
            if ($es === null) {
                return false;
            }
            $index_name = env('ELASTICSEARCH_INDEX', 'refs');
            $foundInEs = $es->getLanguage($index_name, $ids);
            if (isset($foundInEs) && count($foundInEs['hits']['hits']) == 0) {
                return false;
            } else {
                if ($foundInEs["hits"]["hits"][0]["_source"]["attachment"]["language"])
                    return $foundInEs["hits"]["hits"][0]["_source"]["attachment"]["language"];
                else
                    return ('Error');
            }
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
            $es = ElasticsearchSupport::model();
            if ($es === null) {
                return false;
            }
            $index_name = env('ELASTICSEARCH_INDEX', 'refs');
            $foundInEs = $es->getCitation($index_name, $ids);
            if (!is_array($foundInEs)) {
                return false;
            }

            if (count($foundInEs['hits']['hits'] ?? []) == 0) {
                return false;
            } else {
                return $foundInEs["hits"]["hits"][0]["_source"]["citation"] ?? false;
            }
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
        if ($websiteOutput) {
            $imagePath = '/' . strtolower(config('yarm.sys_name')) . '/image?filename=';
            $absoluteImagePrefix = rtrim(config('app.url'), '/') . $imagePath;
            $string = str_replace($absoluteImagePrefix, $imagePath, (string) $string);
        }

        $importerNoteBlocks = [];
        $string = preg_replace_callback(
            '/\[YARM_IMPORTER_NOTE_START\](.*?)\[YARM_IMPORTER_NOTE_END\]/su',
            function (array $matches) use (&$importerNoteBlocks): string {
                $token = 'YARM_IMPORTER_NOTE_' . count($importerNoteBlocks);
                $lines = array_values(array_filter(array_map(
                    static fn ($line): string => trim((string) $line),
                    preg_split('/\R/u', trim((string) ($matches[1] ?? ''))) ?: []
                )));
                $heading = array_shift($lines) ?: 'Importer changes during import';
                $items = array_values(array_filter($lines, static fn ($line): bool => str_starts_with($line, '- ')));
                $itemHtml = implode('', array_map(
                    static fn ($line): string => '<li>' . e(ltrim(mb_substr($line, 2))) . '</li>',
                    $items
                ));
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
//        $tieck = cache()->has('groups_enabled')
//            ? cache::get('groups_enabled')->where('name','Tieck')->count()
//            : count($this->groups()->where('name','Tieck')->get()) ?? 0 ;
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
//        if (in_array($this->type_id, $typesWithUrl) or $json == true or $tieck >= 1) {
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

        $tieck = $groups->contains(fn ($group) => ($group->name ?? null) === 'Tieck');

        $persons = $this->relationLoaded('names')
            ? $this->getRelation('names') ?? []
            : $this->names()->get() ?? [];

        // Build per-role info
        foreach ($roles as $index => $role) {
            $roleInfo = ['name' => $role, 'id' => $index + 1];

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

        // URL/DOI identifiers (types 11 and 3) when applicable
        $typesWithUrl = [3, 4, 8, 11, 21, 22, 24, 26, 29, 30, 31];
        $dataSet['url'] = [];
        $dataSet['doi'] = [];

        if (in_array($this->type_id, $typesWithUrl, true) || $json === true || $tieck) {

            $identifiersType11 = $this->relationLoaded('identifiers')
                ? $this->getRelation('identifiers')?->where('identifier_type_id', 11)->all() ?? null
                : $this->identifiers()->where('identifier_type_id', '=', 11)->get() ?? null;

            $identifiersType3 = $this->relationLoaded('identifiers')
                ? $this->getRelation('identifiers')?->where('identifier_type_id', 3)->all() ?? null
                : $this->identifiers()->where('identifier_type_id', '=', 3)->get() ?? null;

            foreach ($identifiersType11 as $identifier11) {
                $dataSet['url'][] = $identifier11->value;
            }
            foreach ($identifiersType3 as $identifier3) {
                $dataSet['doi'][] = $identifier3->value;
            }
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

    //toDo move to iConTxt??
    public function getFilesWithTxt()
    {
        $this->loadMissing('files');

        return $this->files
            ->filter(fn ($f) => Str::endsWith(Str::lower($f->name), ['.txt', '.pdf']))
            ->count();
    }


    //todo move to iConTxt??
    public
    // Currently unused in the codebase. Keep behavior stable until the broader iConTxt cleanup pass.
    function getFilesIConTxt()
    {
        $primary = ($this->primarytxt == 'true') ? true : false;
        $iConTxt = (config('icontxt.icontxt_present') == true) ? true : false;
        $data = [];
        if ($primary == false and $iConTxt == true) {
            $count = $this->getFilesWithTxt();
            if ($count > 0)
                return true;
            else
                return false;
        } elseif ($primary == true and $iConTxt == true) {
            self::populateRecordData($data, $this);
            $persons = array_column($data, '0');
            foreach ($persons as $person) {
                if (($person['hasStoredReadyContent'] ?? $person['noError'] ?? false) == true)
                    return true;
            }
            if (
                (isset($data['hasStoredReadyPublisher']) && $data['hasStoredReadyPublisher'] == true)
                || (isset($data['hasStoredReadyTitle']) && $data['hasStoredReadyTitle'] == true)
                || (isset($data['publisher_noError']) && $data['publisher_noError'] == true)
                || (isset($data['title_noError']) && $data['title_noError'] == true)
            ) {
                return true;
            } else {
                return false;
            }
        } else
            return false;
    }

    public static function populateRecordData(array &$data, Ref $ref): void
    {
        try {
            if (!isset($data['refId'])) {
                $data['refId'] = $ref->id;
            }

            $record = $ref->prepareDataset();

            self::populateNames($data, 'authors', $record['author'] ?? '');
            self::populateNames($data, 'editors', $record['editor'] ?? '');
            self::populateNames($data, 'translators', $record['translator'] ?? '');
            self::populateNames($data, 'illustrators', $record['illustrator'] ?? '');

            self::populatePublisherAndTitle($data, $record);
            self::populateLanguageData($data, $record);
            $data['orig_title'] = $record['orig_title'] ?? '';
        } catch (\Exception $e) {
            \Log::error("Error populating record data for reference ID {$ref->id}: " . $e->getMessage());
        }
    }

    private static function populateNames(array &$data, string $key, string $namesString): void
    {
        try {
            $data[$key] = !empty($namesString)
                ? self::changeNames($namesString, $key, $data['refId'])
                : [];
        } catch (\Exception $e) {
            \Log::error("Error populating names for key '{$key}': " . $e->getMessage());
        }
    }

    private static function createContentPathName(array $record, bool $includeCountry = false): string
    {
        $title = $record['title'];
        $ref = Ref::find($record['id']);
        $author = $ref?->names()->where('name_ref.role_id', '=', 2)->first();

        if ($author !== null) {
            $title .= '_' . $author->name;
            $id = $author->id;
        } else {
            $editor = $ref?->names()->where('name_ref.role_id', '=', 7)->first();
            if ($editor !== null) {
                $title .= '_' . $editor->name;
                $id = $editor->id;
            } else {
                $translator = $ref?->names()->where('name_ref.role_id', '=', 11)->first();
                if ($translator !== null) {
                    $title .= '_' . $translator->name;
                    $id = $translator->id;
                } else {
                    $title .= '_anonymous';
                    $id = 0;
                }
            }
        }

        $place = $ref?->places()->first();
        $country = $place && !empty($place['country']) ? '_' . $place['country'] : '';

        return $includeCountry
            ? $title . '_ID' . $id . $country
            : $title . '_ID' . $id;
    }

    private static function createPublisherPathName(array $record): string
    {
        $publisher = trim((string) ($record['publisher'] ?? ''));
        if ($publisher === '') {
            return '';
        }

        $ref = Ref::find($record['id']);
        $place = $ref?->places()->first();
        $country = $place && !empty($place['country']) ? '_' . $place['country'] : '';

        return $publisher . '_ID0' . $country;
    }

    private static function populatePublisherAndTitle(array &$data, array $record): void
    {
        try {
            $data['publisher_noError'] = false;
            $data['title_noError'] = false;
            $data['RTtitle_noError'] = false;
            $data['RNtitle_noError'] = false;
            $data['hasStoredReadyPublisher'] = false;
            $data['hasStoredReadyTitle'] = false;
            $data['hasStoredReadyBookReceptionTransnational'] = false;
            $data['hasStoredReadyBookReceptionNational'] = false;
            $data['publisher_status'] = 'missing';
            $data['title_status'] = 'missing';
            $data['RTtitle_status'] = 'missing';
            $data['RNtitle_status'] = 'missing';

            if (!empty($record['publisher'])) {
                $record['publisher'] = str_replace(' [u.a.]', '', $record['publisher']);
                $publisherPath = self::createPublisherPathName($record);
                $data['publisher_status'] = self::checkStoredStatusCandidates([
                    $publisherPath,
                    $record['publisher'] . '_ID0',
                    $record['publisher'] . '_ID0_',
                    $record['publisher'],
                ], 'publishers');
                $data['publisher_noError'] = $data['publisher_status'] === 'ready';
                $data['hasStoredReadyPublisher'] = $data['publisher_noError'];
                $data['publisher'] = $record['publisher'];
            } else {
                $data['publisher'] = '';
            }

            if (!empty($record['title'])) {
                $contentPath = self::createContentPathName($record, false);
                $nationalContentPath = self::createContentPathName($record, true);
                $data['title'] = $record['title'];
                $hasOriginalTitle = trim((string) ($record['orig_title'] ?? '')) !== '';
                $data['title_status'] = $hasOriginalTitle
                    ? self::checkOriginalTitleContentStatus($record)
                    : self::iConTxtStatusMissing();
                if (!$hasOriginalTitle && $data['title_status'] === self::iConTxtStatusMissing()) {
                    $data['title_status'] = self::checkStoredStatusCandidates([
                        $contentPath,
                        $data['title'],
                    ], 'contents');
                }
                $data['RTtitle_status'] = self::checkStoredStatusCandidates([
                    $contentPath,
                    $data['title'],
                ], 'RBook_transnationals');
                $data['RNtitle_status'] = self::checkStoredStatusCandidates([
                    $nationalContentPath,
                    $contentPath,
                    $data['title'],
                ], 'RBook_nationals');
                $data['title_noError'] = $data['title_status'] === 'ready';
                $data['RTtitle_noError'] = $data['RTtitle_status'] === 'ready';
                $data['RNtitle_noError'] = $data['RNtitle_status'] === 'ready';
                $data['hasStoredReadyTitle'] = $data['title_noError'];
                $data['hasStoredReadyBookReceptionTransnational'] = $data['RTtitle_noError'];
                $data['hasStoredReadyBookReceptionNational'] = $data['RNtitle_noError'];
            } else {
                $data['title'] = '';
            }
        } catch (\Exception $e) {
            \Log::error("Error populating publisher and title: " . $e->getMessage());
        }
    }

    private static function checkOriginalTitleContentStatus(array $record): string
    {
        $origTitle = trim((string) ($record['orig_title'] ?? ''));
        if ($origTitle === '') {
            return self::iConTxtStatusMissing();
        }

        $ref = Ref::find($record['id'] ?? null);
        if ($ref === null) {
            return self::iConTxtStatusMissing();
        }

        [$contributorId, $contributorRoleId] = self::bestContentContributorIdentity($ref);
        if ($contributorId <= 0) {
            return self::iConTxtStatusMissing();
        }

        $helper = self::iConTxtCommonHelper();
        if ($helper === null) {
            return self::iConTxtStatusMissing();
        }

        $file = $helper->storedContentFileForOriginalWork([
            'ref_id' => (int) $ref->id,
            'id' => $contributorId,
            'contributor_role_id' => $contributorRoleId,
            'orig_title' => $origTitle,
        ]);

        return $file === null
            ? self::iConTxtStatusMissing()
            : $helper->storedFileStatus($file);
    }

    private static function bestContentContributorIdentity(Ref $ref): array
    {
        foreach ([2, 7, 11] as $roleId) {
            $person = $ref->names()->where('name_ref.role_id', '=', $roleId)->first();
            if ($person !== null) {
                return [(int) $person->id, $roleId];
            }
        }

        return [0, 0];
    }

    private static function populateLanguageData(array &$data, array $record): void
    {
        try {
            $data['language_target'] = $record['language_target'] ?? '';
            $data['language_target_indetail'] = $record['language_target'] ?? '';
            $data['language_source'] = $record['language_source'] ?? '';
        } catch (\Exception $e) {
            \Log::error("Error populating language data: " . $e->getMessage());
        }
    }

    private static function changeNames(string $stringPersons, string $key, $refId): array
    {
        $data = [];

        try {
            $persons = explode('; ', $stringPersons);
            foreach ($persons as $person) {
                if (strpos(strtolower($person), 'u.a.') === false) {
                    $names = (strpos($person, ', ') !== false) ? explode(', ', $person) : [$person, ''];
                    $names['noError'] = self::checkPersonOnError(
                        (string) $names[0],
                        (string) ($names[1] ?? ''),
                        $key
                    );
                    $names['hasStoredReadyContent'] = $names['noError'];
                    $names['status'] = self::checkPersonStorageStatus(
                        (string) $names[0],
                        (string) ($names[1] ?? ''),
                        $key
                    );

                    if ($key === 'authors') {
                        $ref = Ref::find($refId);
                        $country = $ref?->places()->first()?->country;

                        $names['noErrorRNational'] = self::checkAuthorReceptionOnError(
                            (string) $names[0],
                            (string) ($names[1] ?? ''),
                            'RAuthor_nationals',
                            $country
                        );
                        $names['hasStoredReadyReceptionNational'] = $names['noErrorRNational'];
                        $names['statusRNational'] = self::checkAuthorReceptionStatus(
                            (string) $names[0],
                            (string) ($names[1] ?? ''),
                            'RAuthor_nationals',
                            $country
                        );
                        $names['noErrorRTransnational'] = self::checkAuthorReceptionOnError(
                            (string) $names[0],
                            (string) ($names[1] ?? ''),
                            'RAuthor_transnationals'
                        );
                        $names['hasStoredReadyReceptionTransnational'] = $names['noErrorRTransnational'];
                        $names['statusRTransnational'] = self::checkAuthorReceptionStatus(
                            (string) $names[0],
                            (string) ($names[1] ?? ''),
                            'RAuthor_transnationals'
                        );
                    }

                    $data[] = $names;
                }
            }
        } catch (\Exception $e) {
            \Log::error("Error processing names in changeNames method: " . $e->getMessage());
        }

        return $data;
    }

    private static function checkOnError(string $name, string $key, $lang = null): bool
    {
        return self::checkStoredStatus($name, $key, $lang) === 'ready';
    }

    private static function checkStoredStatus(string $name, string $key, $lang = null): string
    {
        $fileName = str_ends_with($name, '.txt') ? $name : $name . '.txt';
        $path = $lang === null
            ? 'iConTxt/' . $key . '/' . $fileName
            : 'iConTxt/' . $key . '/' . $lang . '/' . $fileName;

        $helper = self::iConTxtCommonHelper();

        return $helper === null
            ? self::iConTxtStatusMissing()
            : $helper->storedContentStatus($path);
    }

    private static function checkStoredStatusCandidates(array $names, string $key): string
    {
        foreach ($names as $name) {
            $candidate = trim((string) $name);
            if ($candidate === '') {
                continue;
            }

            $status = self::checkStoredStatus($candidate, $key);
            if ($status !== self::iConTxtStatusMissing()) {
                return $status;
            }
        }

        return self::iConTxtStatusMissing();
    }

    private static function checkAuthorReceptionOnError(
        string $surname,
        string $firstname,
        string $key,
        ?string $country = null
    ): bool {
        return self::checkAuthorReceptionStatus($surname, $firstname, $key, $country) === 'ready';
    }

    private static function checkAuthorReceptionStatus(
        string $surname,
        string $firstname,
        string $key,
        ?string $country = null
    ): string {
        $surname = self::normalizeIConTxtPersonLookupName($surname);
        $query = Name::query()->where('name', $surname);

        if ($firstname !== '') {
            $query->where('first_name', $firstname);
        }

        $person = $query->first();
        $personId = $person?->id ?? 0;
        $pathName = $surname . '_ID' . $personId;

        return self::checkStoredStatusCandidates([
            ($country !== null && $country !== '') ? $pathName . '_' . $country : '',
            $pathName,
        ], $key);
    }

    private static function checkPersonOnError(
        string $surname,
        string $firstname,
        string $key
    ): bool {
        $surname = self::normalizeIConTxtPersonLookupName($surname);
        $query = Name::query()->where('name', $surname);

        if ($firstname !== '') {
            $query->where('first_name', $firstname);
        }

        $person = $query->first();
        $personId = $person?->id ?? 0;
        $pathName = $surname . '_ID' . $personId;

        return self::checkOnError($pathName, $key);
    }

    private static function checkPersonStorageStatus(
        string $surname,
        string $firstname,
        string $key
    ): string {
        $surname = self::normalizeIConTxtPersonLookupName($surname);
        $query = Name::query()->where('name', $surname);

        if ($firstname !== '') {
            $query->where('first_name', $firstname);
        }

        $person = $query->first();
        $personId = $person?->id ?? 0;
        $pathName = $surname . '_ID' . $personId;

        return self::checkStoredStatus($pathName, $key);
    }

    private static function normalizeIConTxtPersonLookupName(string $name): string
    {
        $normalized = preg_replace('/\s*\(\d{3,4}\s*-\s*\d{0,4}\)\s*$/u', '', $name);

        return trim((string) $normalized);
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
        $authorRoleId = ReferenceDataCache::roles()
            ->where('name', 'author')
            ->pluck('id')
            ->first();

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
        $query->where('type_id', '=', 5);
        $query->where('position', '=', 1);

        return $query->distinct()->get();

    }

    public
    static function getChildrenSecondary($ref_id): array
    {
        return Child_parent::getChildrenSecondariesForRef($ref_id);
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
