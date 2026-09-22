<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class BulkDeleteController extends Controller
{
    public function deleteSelected(Request $request)
    {
        abort_if(!auth()->user()?->isAdmin(), 403);

        $ids = $this->selectedRefIds($request);
        if ($ids === []) {
            return back()->with('alert-warning', __('Delete selected records: no items selected.'));
        }

        $deleted = 0;
        $failed = 0;
        $indexCleanupFailed = 0;

        foreach ($ids as $id) {
            $result = RefController::destroy($id, true);
            if (is_array($result) && ($result[0] ?? false) === true) {
                $deleted++;
                if (($result[2] ?? null) !== null) {
                    $indexCleanupFailed++;
                }
            } else {
                $failed++;
            }
        }

        $message = __('Deleted :count selected records.', ['count' => $deleted]);
        if ($failed > 0) {
            $message .= ' ' . __('Failed: :count.', ['count' => $failed]);
        }
        if ($indexCleanupFailed > 0) {
            $message .= ' ' . __('Elasticsearch cleanup failed for :count records; refresh the search index.', ['count' => $indexCleanupFailed]);
        }

        return back()->with($failed > 0 || $indexCleanupFailed > 0 ? 'alert-warning' : 'alert-success', $message);
    }

    private function selectedRefIds(Request $request): array
    {
        if ($request->input('selected') !== 'checked') {
            return [];
        }

        return collect($request->all())
            ->filter(static fn ($value, $key) => is_string($key) && str_starts_with($key, 'chkbox'))
            ->map(static fn ($id) => (int) $id)
            ->filter(static fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

}
