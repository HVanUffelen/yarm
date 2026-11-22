<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Group_user;
use Yarm\Yarm\Models\Keyword;
use Yarm\Yarm\Models\Place;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ReferenceDataCache;

class RefFormPreparationService
{
    public function addDropDownData($data, $message = '')
    {
        $data['types'] = $this->translateNameOptions(
            ReferenceDataCache::types()->pluck('name', 'name')
        );
        $data['langT'] = $this->translateLanguageOptions(
            ReferenceDataCache::languages()
        );
        $data['langS'] = $data['langT'];
        $data['genres'] = $this->translateNameOptions(
            ReferenceDataCache::genres()->pluck('name', 'id')
        );
        $data['statuses'] = $this->translateNameOptions(
            ReferenceDataCache::statuses()->pluck('name', 'id')
        );
        $data['licenses'] = $this->translateNameOptions(
            ReferenceDataCache::licenses()->pluck('name', 'id')
        );
        $data['id_types'] = $this->translateNameOptions(
            ReferenceDataCache::identifierTypes()->pluck('name', 'id')
        );
        $data['geo_places'] = $this->selectedPlaceOptions($data['ref']);
        $data['groups'] = Group::listGroups4user();
        $data['keywords'] = $this->selectedKeywordOptions($data['ref']);

        if ($data['ref']->identifiers->count() > 0) {
            $data['identifiers'] = $data['ref']->identifiers;
        } else {
            $identifier = new \Yarm\Yarm\Models\Identifier;
            $data['identifiers'] = collect([$identifier]);
        }

        if ($data['ref']->files->count() > 0) {
            $data['files'] = $data['ref']->files;
        } else {
            $file = new File;
            $data['files'] = collect([$file]);
        }

        if ($message == 'importer') {
            $data['import_success'] = true;
        }

        return $data;
    }

    private function selectedPlaceOptions(Ref $ref)
    {
        $ids = collect([
            $ref->selected_geo_place ?? null,
            $ref->selected_geo_place_original_title ?? null,
        ])->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return Place::whereIn('id', $ids)->orderBy('name')->pluck('name', 'id');
    }

    private function selectedKeywordOptions(Ref $ref)
    {
        $ids = collect($ref->keyword_ids ?? [])->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return Keyword::whereIn('id', $ids)
            ->orderBy('name')
            ->get(['id', 'name', 'name_id'])
            ->mapWithKeys(function (Keyword $keyword) {
                $label = $keyword->name . ($keyword->name_id !== null ? ' (Ps.)' : '');

                return [$keyword->id => $label];
            });
    }

    private function translateNameOptions($items): array
    {
        $translated = [];

        foreach ($items as $value => $label) {
            $translated[$value] = $this->translateLabel((string) $label);
        }

        return $translated;
    }

    private function translateLanguageOptions($languages): array
    {
        $translated = [];
        $displayLocale = app()->getLocale();
        $codeCounts = $languages
            ->filter(fn ($language) => trim((string) $language->code) !== '')
            ->countBy(fn ($language) => strtolower(trim((string) $language->code)));

        foreach ($languages as $language) {
            $label = null;
            $code = strtolower(trim((string) $language->code));

            if (class_exists(\Locale::class)
                && $code !== ''
                && ($codeCounts[$code] ?? 0) === 1) {
                $label = \Locale::getDisplayLanguage((string) $language->code, $displayLocale);
            }

            if (!is_string($label)
                || trim($label) === ''
                || strtolower(trim($label)) === $code) {
                $label = $this->translateLabel((string) $language->name);
            }

            $translated[$language->id] = $label;
        }

        // Distinct stored language records can share the same localized label.
        // Keep their identities visible rather than silently merging reference IDs.
        $labelCounts = array_count_values(array_map(fn ($label) => mb_strtolower($label), $translated));
        foreach ($languages as $language) {
            $label = $translated[$language->id];
            if ($labelCounts[mb_strtolower($label)] > 1) {
                $identity = trim((string) $language->name);
                if (trim((string) $language->code) !== '') $identity .= '; '.$language->code;
                $translated[$language->id] = $label.' ('.$identity.')';
            }
        }

        // Sort displayed labels without changing the local language IDs used as keys.
        if (class_exists(\Collator::class)) {
            (new \Collator($displayLocale))->asort($translated, \Collator::SORT_STRING);
        } else {
            natcasesort($translated);
        }

        return $translated;
    }

    private function translateLabel(string $label): string
    {
        $locale = app()->getLocale();
        $normalized = trim($label);
        $variants = array_unique([
            $normalized,
            str_replace('_', ' ', $normalized),
            ucfirst(str_replace('_', ' ', $normalized)),
            ucwords(str_replace('_', ' ', $normalized)),
            ucfirst($normalized),
        ]);

        foreach ($variants as $variant) {
            $translated = trans($variant, [], $locale);
            if ($translated !== $variant) {
                return $translated;
            }
        }

        return str_replace('_', ' ', $normalized);
    }

    public function buildCreateData(): array
    {
        $ref = new Ref;
        $redirect = [
            'redirect' => null,
            'pageUrl' => null,
            'page' => null,
        ];

        $ref->license = app(ReferenceDataResolver::class)->licenseId('All rights reserved');
        $ref->status_id = app(ReferenceDataResolver::class)->statusId('Checked');
        $ref->selected_type_id = 'Book Whole';
        $ref->selected_geo_place = null;
        $ref->selected_geo_place_original_title = null;
        $ref->parenttr_ids = collect();
        $ref->parentadapt_ids = collect();
        $ref->parentpub_ids = collect();
        $ref->childtr_ids = collect();
        $ref->childadapt_ids = collect();
        $ref->childpub_ids = collect();
        $ref->parenttr_options = [];
        $ref->parentadapt_options = [];
        $ref->parentpub_options = [];
        $ref->childtr_options = [];
        $ref->childadapt_options = [];
        $ref->childpub_options = [];

        $preselectedGroupId = Group_user::where('user_id', '=', Auth::user()->id)
            ->where('preselected', '=', 'true')
            ->first()?->group_id;

        $ref->group_ids = $preselectedGroupId ? [$preselectedGroupId] : [];

        $names = $ref->RolesWithNames();
        if (Session::hasOldInput()) {
            $old = Session::getOldInput();
            foreach ($ref->list_names_columns('refs') as $field) {
                if (!in_array($field, ['id', 'user_id', 'modifier_id', 'created_at', 'updated_at', 'hash', 'type_id'], true)
                    && array_key_exists($field, $old) && !is_array($old[$field])) {
                    $ref[$field] = $old[$field];
                }
            }
            $ref->selected_type_id = $old['type_id'] ?? 'Book Whole';
            $ref->selected_geo_place = $old['geo_place'] ?? null;
            $ref->selected_geo_place_original_title = $old['geo_place_original_title'] ?? null;
            $ref->primarytxt = !empty($old['primarytxt']) ? 'true' : 'false';
            $ref->literature = !empty($old['literature']) ? 'true' : 'false';
            $ref->group_ids = (array) ($old['group_ids'] ?? []);
            $ref->keyword_ids = collect($old['keyword_ids'] ?? []);
            foreach (array_keys($names) as $role) {
                $surnames = (array) ($old[$role.'_surname'] ?? []);
                $firstNames = (array) ($old[$role.'_first_name'] ?? []);
                $ids = (array) ($old[$role.'_id'] ?? []);
                for ($i = 0; $i < max(count($surnames), count($firstNames), count($ids)); $i++) {
                    $names[$role][] = ['name' => $surnames[$i] ?? '',
                        'first_name' => $firstNames[$i] ?? '', 'id' => $ids[$i] ?? '', 'has_data' => false];
                }
            }
            foreach (['parenttr', 'parentadapt', 'parentpub', 'childtr', 'childadapt', 'childpub'] as $relation) {
                $ref[$relation.'_ids'] = collect($old[$relation.'_id'] ?? []);
                $ref[$relation.'_options'] = Ref::whereIn('id', $ref[$relation.'_ids'])
                    ->get(['id', 'title'])->mapWithKeys(fn ($related) => [
                        $related->id => '[ID = '.$related->id.'] '.$related->title,
                    ])->all();
            }
            foreach (['identifiers' => ['i_type_id' => 'identifier_type_id', 'i_value' => 'value',
                'i_license_id' => 'license_id', 'i_comment' => 'comment', 'i_file_id' => 'file_id'],
                'files' => ['f_licenses' => 'license_id', 'f_comment' => 'comment']] as $relation => $fields) {
                $rows = collect();
                $count = max(array_map(fn ($field) => count((array) ($old[$field] ?? [])), array_keys($fields)));
                for ($i = 0; $i < $count; $i++) {
                    $row = $relation === 'files' ? new File : new \Yarm\Yarm\Models\Identifier;
                    foreach ($fields as $input => $attribute) {
                        $row[$attribute] = $old[$input][$i] ?? null;
                    }
                    $rows->push($row);
                }
                $ref->setRelation($relation, $rows);
            }
            foreach (['redirect', 'pageUrl', 'page', 'backToList'] as $field) {
                $redirect[$field] = $old[$field] ?? null;
            }
        }

        return [
            'ref' => $ref,
            'names' => $names,
            'redirect' => $redirect,
            'showContributor' => ReferenceDataCache::roles()->contains('name', 'contributor'),
            'showNameModal' => config('yarm.viaf') == true
                && (Auth::user()?->options?->show_modal_names === 'true'),
        ];
    }

    public function buildEditData(Ref $ref, Request $request, ?string $currentPage = null): array
    {
        [$redirectFlag, $pageUrl, $page] = $this->setRequestValues($request);
        $redirect = [
            'redirect' => $redirectFlag,
            'pageUrl' => $pageUrl,
            'page' => $page,
        ];

        if (isset($currentPage)) {
            $redirect['backToList'] = url()->previous() . '&page=' . ($currentPage ?? 1);
        }

        $ref->loadMissing(['groups', 'keywordItems', 'places', 'placesOriginal', 'type']);

        $ref->group_ids = $ref->groups->pluck('id');
        $ref->keyword_ids = $ref->keywordItems->pluck('id');
        $ref->selected_type_id = $ref->type?->name;
        $ref->selected_geo_place = $ref->places->pluck('pivot.place_id')->filter()->first()
            ?? $ref->places->pluck('id')->first();
        $ref->selected_geo_place_original_title = $ref->placesOriginal->pluck('pivot.place_original_id')->filter()->first()
            ?? $ref->placesOriginal->pluck('id')->first();
        $ref->parenttr_ids = $ref->parents('child_tr_id')->pluck('refs.id');
        $ref->parentadapt_ids = $ref->parents('child_adapt_id')->pluck('refs.id');
        $ref->parentpub_ids = $ref->parents('child_pub_id')->pluck('refs.id');
        $ref->childtr_ids = $ref->children('child_tr_id')->pluck('refs.id');
        $ref->childadapt_ids = $ref->children('child_adapt_id')->pluck('refs.id');
        $ref->childpub_ids = $ref->children('child_pub_id')->pluck('refs.id');
        $ref->parenttr_options = $ref->getChildParentsFormatted('parents', 'child_tr_id');
        $ref->parentadapt_options = $ref->getChildParentsFormatted('parents', 'child_adapt_id');
        $ref->parentpub_options = $ref->getChildParentsFormatted('parents', 'child_pub_id');
        $ref->childtr_options = $ref->getChildParentsFormatted('children', 'child_tr_id');
        $ref->childadapt_options = $ref->getChildParentsFormatted('children', 'child_adapt_id');
        $ref->childpub_options = $ref->getChildParentsFormatted('children', 'child_pub_id');

        return [
            'ref' => $ref,
            'names' => $ref->RolesWithNames(),
            'redirect' => $redirect,
            'showContributor' => ReferenceDataCache::roles()->contains('name', 'contributor'),
            'showNameModal' => config('yarm.viaf') == true
                && (Auth::user()?->options?->show_modal_names === 'true'),
        ];
    }

    public function setRequestValues(Request $request): array
    {
        $redirect = [];
        $redirect['redirect'] = $request->redirect == 1;
        $redirect['pageUrl'] = $request->pageUrl ?? null;
        $redirect['page'] = $request->page ?? null;

        return [$redirect['redirect'], $redirect['pageUrl'], $redirect['page']];
    }
}
