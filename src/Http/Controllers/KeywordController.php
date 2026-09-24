<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;

use Yarm\Yarm\Models\Keyword;
use Yarm\Yarm\Models\Name;
use Yarm\Yarm\Models\Ref;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Yarm\Yarm\Support\DatabaseCompatibility;

class KeywordController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function storeAjax(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'name' => 'required'
            ]);

            if ($validator->fails()) {
                $error_message = $validator->errors()->first();
                return response()->json([
                    'errors' => [$error_message]
                ], 400);
            } else {
                $presentInKeywords = $this->searchInKeywordTranslation($request->name);
                if ($presentInKeywords !== null) {
                    $msg = 'Already exist as "' . $presentInKeywords->name . '" - please choose from List!';
                    return response()->json(['errors' => [$msg]], 400);
                } else {
                    $presentInNames = self::findKeywordInNames($request->name);
                    if ($presentInNames->count() === 1) {
                        if (Keyword::where('name_id', '=', $presentInNames[0]->id)->first() !== null) {
                            $msg = 'Already exist as "' . $presentInNames[0]->name . ' ' . $presentInNames[0]->first_name . '" - please choose from List!';
                            return response()->json(['errors' => [$msg]], 400);
                        }

                    }
                }
                $keyword = new Keyword();
                $keyword->name = $request->name;
                $keyword->translation = $request->translation;
                [$keyword_save, $saved_keyword] = $this->saveKeywordWithChecks($keyword);
                if ($keyword_save != true) return $keyword_save;
                return response()->json([
                    'result' => ['success'], 'keyword' => $saved_keyword
                ], 200);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'errors' => [$e->getMessage()]]);
        }
    }

    public static function findKeywordInNames($name)
    {
        $lastNameFirst = DatabaseCompatibility::concatenate([
            "COALESCE(names.name, '')",
            "', '",
            "COALESCE(names.first_name, '')",
        ]);
        $firstNameFirst = DatabaseCompatibility::concatenate([
            "COALESCE(names.first_name, '')",
            "' '",
            "COALESCE(names.name, '')",
        ]);
        $query = Name::select('names.name', 'names.first_name', 'names.alternative_names', 'names.id');
        $query->where(function ($query) use ($name, $lastNameFirst, $firstNameFirst) {
            $query->whereRaw("$lastNameFirst = ?", [$name]);
            $query->orWhereRaw("$firstNameFirst = ?", [$name]);
            $query->orwhere('names.alternative_names', 'LIKE', '%;' . $name . ';%');
            $query->orwhere('names.alternative_names', 'LIKE', '%;' . $name);
            $query->orwhere('names.alternative_names', 'LIKE', $name . ';%');
            $query->orwhere('names.alternative_names', '=', $name);
        });
        return $query->get();

    }

    public static function searchInKeywordTranslation($name)
    {
        $query = Keyword::select();
        $query->where(function ($query) use ($name) {
            $query->where('translation', '=', $name);
            $query->orwhere('translation', 'like', $name . ";%");
            $query->orwhere('translation', 'like', "%;" . $name);
            $query->orwhere('translation', 'like', "%;" . $name . ";%");
        });
        return $query->first();
    }

    public static function saveKeywordWithChecks(Keyword $keyword)
    {
        try {
            $result = self::findKeywordInNames($keyword->name);
            if ($result->count() === 1) {
                $keyword->name = $result[0]->name . ', ' . $result[0]->first_name;
                $keyword->name_id = $result[0]->id;
                if (Keyword::where('name_id', '=', $result[0]->id)->count() === 1) {
                    return [true, Keyword::where('name_id', '=', $result[0]->id)->first()];
                }
            }
            $keyword->translation = ((trim($keyword->translation) == '') ? '' : $keyword->translation . ';') . $keyword->name;
            return [$keyword->save(), $keyword];
        } catch (\Throwable $e) {
            return [response()->json([
                'errors' => [$e->getMessage()]]), null];
        }
    }

    public function getKeywordsInc($id, Request $request)
    {
        $selected_keywords = ($request->selected !== null && $request->selected !== "") ? (explode(',', $request->selected)) : [];
        $ref = (isset($id) && $id != 0) ? Ref::find($id) : new Ref();
        $ref->keyword_ids = array_filter($selected_keywords);
        $data['ref'] = $ref;;
        $data['keywords'] = Keyword::whereIn('id', $ref->keyword_ids)
            ->orderBy('name')
            ->get(['id', 'name', 'name_id'])
            ->mapWithKeys(function (Keyword $keyword) {
                $label = $keyword->name . ($keyword->name_id !== null ? ' (Ps.)' : '');

                return [$keyword->id => $label];
            });

        return view('yarm::ydbviews.add_edit.inc.keywords_inc', $data)->render();
    }

    public static function findKeywordInAlternativeNames($name)
    {
        $query = Name::select('names.alternative_names', 'names.id');
        $query->where(function ($query) use ($name) {
            $query->where('names.alternative_names', 'LIKE', '%;' . $name . ';%');
            $query->orwhere('names.alternative_names', 'LIKE', '%;' . $name);
            $query->orwhere('names.alternative_names', 'LIKE', $name . ';%');
            $query->orwhere('names.alternative_names', '=', $name);
        });
        return $query->pluck('names.id')->toArray();

    }

}
