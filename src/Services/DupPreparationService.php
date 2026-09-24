<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;

class DupPreparationService
{
    private function hydrateRefForForm(Ref $ref): void
    {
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
    }

    public function setRequestValues(Request $request): array
    {
        if ($request->redirect == 1) {
            $redirect['redirect'] = true;
        } else {
            $redirect['redirect'] = false;
        }

        if (isset($request->pageUrl)) {
            $redirect['pageUrl'] = $request->pageUrl;
        } else {
            $redirect['pageUrl'] = null;
        }

        if (isset($request->page)) {
            $redirect['page'] = $request->page;
        } else {
            $redirect['page'] = null;
        }

        return [$redirect['redirect'], $redirect['pageUrl'], $redirect['page']];
    }

    public function setRefValues($ids)
    {
        $refIDs = (strpos($ids, '_')) ? explode('_', $ids) : [];

        if (count($refIDs) == 0 || count($refIDs) == 1 || count($refIDs) > 2) {
            return back()->with('alert-danger', __('Error: wrong input!'));
        }

        $ref1 = Ref::find($refIDs[0]);
        if ($ref1 != null) {
            $this->hydrateRefForForm($ref1);
        }

        $ref2 = Ref::find($refIDs[1]);
        if ($ref2 != null) {
            $this->hydrateRefForForm($ref2);
        }

        return ($ref1 !== null && $ref2 !== null) ? [$ref1, $ref2] : (($ref1 === null)
            ? (back()->with('alert-danger', 'Ref (ID ' . $refIDs[0] . '): not found!'))
            : (($ref2 === null) ? (back()->with('alert-danger', 'Ref (ID ' . $refIDs[1] . '): not found!'))
                : (back()->with('alert-danger', 'Something went wrong!'))));
    }

    public function identicalRefs($ref1, $ref2): bool
    {
        $attributes = collect($ref1->getAttributes())
            ->map(function ($attribute, $key) use ($ref2) {
                if ($attribute != $ref2->$key) {
                    return $key = $attribute;
                }
            })->reject(function ($attribute, $key) {
                return !$attribute || in_array($key, ['id', 'created_at', 'updated_at', 'hash', 'no_dups', 'user_id', 'group_ids', 'modifier_id']);
            });

        return count($attributes) == 0;
    }

    public function buildEditData($ref1, $ref2, array $redirect): array
    {
        foreach ([1, 2] as $index) {
            ${'data' . $index} = [
                'ref' => ${'ref' . $index},
                'names' => ${'ref' . $index}->RolesWithNames(),
                'redirect' => $redirect,
                'showContributor' => Role::where('name', 'contributor')->where('enabled', 'true')->exists(),
                'showNameModal' => config('yarm.viaf') == true
                    && (auth()->user()?->options?->show_modal_names === 'true'),
            ];
        }

        return [$data1, $data2];
    }
}
