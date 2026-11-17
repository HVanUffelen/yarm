<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Parser\MarkdownParser;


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
                // Inspect Markdown destinations only; validation must never fetch a URL.
                if (self::hasExternalNoteImage((string) $requestAttributesArray[$key])) {
                    $error_messages .= __('Download of images from external sites with markdown is not allowed');
                    $isValid = false;
                    $requestAttributeCounter++;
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

    private static function hasExternalNoteImage(string $notes): bool
    {
        $environment = new Environment(['max_nesting_level' => 50]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $walker = (new MarkdownParser($environment))->parse($notes)->walker();
        $origin = parse_url((string) config('app.url'));
        while ($event = $walker->next()) {
            $node = $event->getNode();
            if (!$event->isEntering() || !$node instanceof Image) {
                continue;
            }
            $url = $node->getUrl();
            // Backslashes can be interpreted as authority separators by browsers.
            $destination = parse_url(str_replace('\\', '/', $url));
            if ($destination === false || isset($destination['user']) || isset($destination['pass'])) {
                return true;
            }
            if (!isset($destination['host']) && !isset($destination['scheme'])) {
                continue; // Relative uploads and local image endpoints.
            }
            $scheme = strtolower($destination['scheme'] ?? $origin['scheme'] ?? '');
            $originScheme = strtolower($origin['scheme'] ?? '');
            if (!in_array($scheme, ['http', 'https'], true)
                || $scheme !== $originScheme
                || empty($origin['host']) || empty($destination['host'])
                || strtolower($destination['host']) !== strtolower($origin['host'])
                || ($destination['port'] ?? ($scheme === 'https' ? 443 : 80))
                    !== ($origin['port'] ?? ($originScheme === 'https' ? 443 : 80))) {
                return true;
            }
        }
        return false;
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
