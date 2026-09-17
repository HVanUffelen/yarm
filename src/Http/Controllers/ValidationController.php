<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Yarm\Yarm\Models\Group_user;
use Yarm\Yarm\Models\Roles4user;
use function GuzzleHttp\Psr7\str;


class ValidationController extends Controller
{

    public static function validateNote($note){







    }
    /**
     * Checks if the request is valid (to prevent XSS)
     * @param $request
     * @return array ($isValid, $error_messages)
     */
    public static function validateRequest($request)
    {
        //Set standard values
        $isValid = true;
        $error_messages = null;

        //Get all attributes from request
        $requestAttributes = $request->all();
        $requestAttributesArray = [];

        //If custom chart API don't check resultCriteria
        if (isset($requestAttributes['resultCriteria'])) {
            unset($requestAttributes['resultCriteria']);
        }

        //Check the year fields
        $yearFieldValid = ValidationController::checkIfYearfieldsContainsYear($request);
        if ($yearFieldValid[0] === false) {
            $isValid = false;
            $error_messages = $yearFieldValid[1];
        }
        //Foreach attribute with key
        foreach ($requestAttributes as $key => $requestAttribute) {

            //If attribute is not null and is not numeric
            if ($requestAttribute !== null && !is_numeric($requestAttribute)) {

                //If attribute is an array (author, ...)
                if (is_array($requestAttribute)) {
                    $requestAttributeItemCounter = 0;

                    //Foreach attribute set a new key if attribute is not null
                    foreach ($requestAttribute as $requestAttributeItem) {
                        if ($requestAttributeItem !== null) {
                            if ($key == 'file')
                                $requestAttributeItem = $requestAttributeItem->getClientOriginalName();
                            $requestAttributesArray[$key . $requestAttributeItemCounter] = $requestAttributeItem;
                            $requestAttributeItemCounter++;
                        }
                    }
                } else {
                    //Set attribute with key
                    $requestAttributesArray[$key] = $requestAttribute;
                }
            }
        }

        //Counter for error messages
        $requestAttributeCounter = 1;

        //Foreach attribute
        foreach ($requestAttributesArray as $key => $requestAttribute) {


            if ($key == 'notes') {
                //check if 'notes' has images linked to external websites
                $note = $requestAttributesArray[$key];
                $result = preg_match_all('/\!\[(.*?)\(http(.*?)\\)/', $note, $match);
                if (isset($result) and $result > 0) {
                    foreach ($match[0] as $img) {
                        $link = trim(explode('(', $img)[1], ')');
                        //$info = pathinfo($link);
                        $baseUrl = parse_url($link)['host'];
                        $appBaseUrl = parse_url(config('app.url'))['host'];
                        if ($baseUrl != $appBaseUrl) {
                            $type = get_headers($link)[3];
                            if (strpos($type, 'image') != false) {
                                //toDo Language
                                $error_messages .= __('Download of images from external sites with markdown is not allowed');
                                $isValid = false;
                                $requestAttributeCounter++;
                            }
                        }
                    }
                }
                $requestAttributesArray[$key] = str_replace('[\<', '#pbOpen ', $requestAttributesArray[$key]);
            }

            //Make validator rule foreach attribute
            $validator = Validator::make($requestAttributesArray, [$key => 'not_regex:/<[^>]*/']);
            //$validationResult = $validator->fails();

            if ($key == 'notes') {
                $requestAttributesArray[$key] = str_replace('#\pbOpen ', '[\\<', $requestAttributesArray[$key]);
            }

            //When there are invalid chars
            if ($validator->fails()) {
                $isValid = false;
                $error_messages .= preg_replace('/[0-9]+/', '', $validator->getMessageBag()->toArray()[$key][0]);
                $requestAttributeCounter++;
            }
        }

        return array($isValid, $error_messages);

    }

    /**
     * Checks if the user is Typo3 (for website)
     * @param $request
     */
    public static function checkIfUserIsWebsite($request)
    {

        if (isset($request['Website']) and in_array($request['Website'], explode(',', config('yarm.websites')))
            || (Auth()->user() && Auth()->user()->id == 9)) {
            $request->session()->put('hideLayout', true);
            $roleID = Roles4user::where('role', '=', 'website')->first();
            $user = $roleID->users()->first();

            //check if user for website ist registred!
            if (isset($user)) {
                $userID = $user->id;
            } else {
                abort(403, 'Unauthorized action.');
            }

            //don't login again if user (9) is already logged in (keep Session!)
            if (!Auth()->user() || Auth()->user()->id !== $user->id)
                Auth::loginUsingId($user->id);

            if (isset($request['restr2Groups'])) {
                //Todo lang
                if (Group_user::userIdsInGroups(array($request['restr2Groups'])) == false) {
                    Session::now('alert-danger', 'There are no users for group ' . $request['restr2Groups'] . ' - No restrictions set!');
                    return back();
                } else
                    $request->session()->put('restrict2usergroups', $request['restr2Groups']);
            } else {
                $request->session()->remove('restrict2usergroups');
            }
        } elseif (Auth()->user()?->isWebsite() && $request->session()->has('hideLayout')) {
            $request->session()->put('hideLayout', true);
        } else {
            $request->session()->remove('hideLayout');
        }
    }

    //helper functions
    public static function checkIfYearfieldsContainsYear($request)
    {
        $i = 0;
        $yearFields = ["year", "year_original_title"];
        if (is_array($request['field0']) || is_object($request['field0'])) {
            foreach ($request['field0'] as $field) {
                if (in_array($field, $yearFields)) {
                    $searchValue = ($request['search0'][$i]);
                    //checking yyyy-yyyy
                    if (strtolower($request['criterium0'][$i]) == "between") {
                        if (strpos($searchValue, '-') !== false) {
                            $searchVs = explode('-', $searchValue);
                            if ((preg_match('/^(\d{4})$/', $searchVs[0])) && (preg_match('/^(\d{4})$/', $searchVs[1]))) {
                                if (intval($searchVs[1]) <= intval($searchVs[0])) {
                                    return [false, __('Incorrect year range! *year after the "-" has to be higher than year before')];
                                } else {
                                    return [true, ""];
                                }
                            }
                        }
                        return [false, __('Year field is incorrect for between! *should be like "yyyy-yyyy"')];
                    } else {
                        //checking yyyy
                        if (preg_match('/^(\d{4})$/', $searchValue)) return [true, ""];
                        return [false, __('Year field is incorrect! *should be like "yyyy"')];
                    }
                }
                $i++;
            }
        }
        return [true, ""];
    }
}
