<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;

use Yarm\Yarm\Models\Keyword;
use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\Ref;
use Illuminate\Http\Request;
use Yarm\Yarm\Models\Name;
use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Services\ReferenceDataCache;
use Yarm\Yarm\Support\DatabaseCompatibility;

class AutocompleteController extends Controller
{
    public function __construct()
    {
        $this->middleware(\Yarm\Yarm\Middleware\EnsureOptionalWebLogin::class);
    }
    /**
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function index()
    {
        return view('yarm::ydbviews.search');
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function refSearch(Request $request)
    {
        $search = $request->get('q');
        $authorRoleId = ReferenceDataCache::roles()
            ->where('name', 'author')
            ->pluck('id')
            ->first();

        $authorSubquery = DB::table('name_ref as nr_author')
            ->leftJoin('names as n_author', 'n_author.id', '=', 'nr_author.name_id')
            ->where('nr_author.role_id', '=', $authorRoleId)
            ->groupBy('nr_author.ref_id')
            ->selectRaw('nr_author.ref_id, MIN(n_author.name) as name1, MIN(n_author.first_name) as fname1, MIN(nr_author.position) as position');

        $query = Ref::select('author_search.name1', 'author_search.fname1', 'author_search.position', 'refs.id', 'refs.title', 'refs.orig_title', 'refs.publisher', 'refs.year', 'refs.primarytxt', 'refs.literature');
        $query->leftJoinSub($authorSubquery, 'author_search', function ($join) {
            $join->on('author_search.ref_id', '=', 'refs.id');
        });
        $query->Where(function ($query) use ($search) {
            $query->where('refs.title', 'like', '%' . $search . '%');
        });
        $query->orWhere(function ($query) use ($search) {
            $query->orWhere('refs.id', 'like', '%' . $search . '%');
            $query->orWhere('refs.orig_title', 'like', '%' . $search . '%');
        });
        $query->distinct();
        $query->orderBy('refs.title', 'asc');
        $query->orderBy('refs.year', 'asc');
        $query->take(50);
        $query = app(\Yarm\Yarm\Services\SearchRecordAccess::class)->scopeQuery($query, $request);
        $result = $query->get();
        return response()->json($result);

    }

    public function containerSearch(Request $request)
    {
        $type = $request->get('type');
        $search = $request->get('query');
        $array4Titles = ['Book Whole','Book Chapter'];

        if (in_array($type,$array4Titles)) {
            $query = Ref::select ('refs.id', 'refs.title', 'refs.type_id', 'refs.year');

            $query->Where(function ($query) use ($search) {
                $query->where('refs.title', 'like', '%' . $search . '%');
            });
            $query->orWhere(function ($query) use ($search) {
                $query->orWhere('refs.id', 'like', '%' . $search . '%');
                $query->orWhere('refs.orig_title', 'like', '%' . $search . '%');
            });
            $query->distinct();
            $query->orderBy('refs.title', 'asc');

        } else {

            $query = Ref::selectRaw('MIN(refs.id) as id, refs.container, MIN(refs.type_id) as type_id, MIN(refs.year) as year');
            $query->Where(function ($query) use ($search) {
                $query->where('refs.container', 'like', '%' . $search . '%');
            });
            $query->whereNotNull('refs.container');
            $query->where('refs.container', '!=', '');
            $query->groupBy('refs.container');
            $query->orderBy('refs.container', 'asc');
        }

        $query->take(25);
        $query = app(\Yarm\Yarm\Services\SearchRecordAccess::class)->scopeQuery($query, $request);
        $result = $query->get();
        return response()->json($result);

    }

    public function keywordSearch(Request $request)
    {
        $search = $request->get('query', $request->get('q'));
        $query = Keyword::select('id', 'name', 'translation', 'name_id');
        $query->Where(function ($query) use ($search) {
            $query->where('keywords.name', 'like', '%' . $search . '%');
            $query->orWhere('keywords.translation', 'like', '%' . $search . '%');
        });
        $query->orderBy('keywords.name', 'asc');
        $query->take(25);
        $result = $query->get();
        if ($request->has('q')) {
            return response()->json([
                'results' => $result->map(function (Keyword $keyword) {
                    return [
                        'id' => $keyword->id,
                        'text' => $keyword->name . ($keyword->name_id !== null ? ' (Ps.)' : ''),
                    ];
                })->values(),
            ]);
        }
        if (count($result) == 0)
            return response()->json([]);
        return response()->json($result);
    }

    public function placeSearch(Request $request)
    {
        $search = $request->get('q', $request->get('query'));
        $result = Place::select('id', 'name', 'country', 'latitude', 'longitude')
            ->where('name', 'like', '%' . $search . '%')
            ->orderBy('name')
            ->take(25)
            ->get();

        return response()->json([
            'results' => $result->map(fn (Place $place) => [
                'id' => $place->id,
                'text' => $place->name
                    . ($place->country ? ' — '.$place->country : '')
                    . ($place->latitude !== null && $place->longitude !== null
                        ? ' ('.$place->latitude.', '.$place->longitude.')' : ''),
            ])->values(),
        ]);
    }

    public function nameSearchSlim(Request $request)
    {
        $search = $request->get('query');
        $displayName = DatabaseCompatibility::concatenate([
            "COALESCE(names.name, '')",
            "', '",
            "COALESCE(names.first_name, '')",
        ]);
        $query = Name::select('names.name', 'names.first_name', 'names.alternative_names', 'names.id')
            ->whereRaw("$displayName LIKE ?", ['%' . $search . '%'])
            ->orwhere('names.alternative_names', 'LIKE', '%' . $search . '%')
            ->take(25);
        $query->orderBy('names.name', 'asc');
        $query->orderBy('names.first_name', 'asc');
        $result = $query->get();
//        todo lang
        if (count($result) == 0) {
            $noneFound = new Name();
            $noneFound->first_name = 'found :|';
            $noneFound->name = 'Person not';
            return response()->json([$noneFound]);
        }

        return response()->json($result);
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function search(Request $request)
    {
        $search = $request->get('query');
        $result = Name::select('id', 'name', 'first_name', 'alternative_names')->where('name', 'LIKE', '%' . $search . '%')
            ->orderBy('name', 'asc')
            ->orderBy('first_name', 'asc')
            ->take(50)
            ->get();
        return response()->json($result);
    }
}
