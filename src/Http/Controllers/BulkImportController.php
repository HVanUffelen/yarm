<?php
namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Models\BulkImportRun;
use Yarm\Yarm\Services\BulkImportService;

class BulkImportController extends Controller
{
    public function __construct(private BulkImportService $bulk) { $this->middleware('can:import-ref'); }

    public function index()
    {
        abort_unless($this->bulk->available(),503,'Bulk import is not configured.');
        $runs=BulkImportRun::query()->when(!auth()->user()->can('admin'),fn ($q)=>$q->where('user_id',auth()->id()))->latest('id')->limit(20)->get();
        return view('yarm::ydbviews.import.bulk',compact('runs'));
    }

    public function store(Request $request)
    {
        $request->validate(['file'=>'required|file','datasource'=>'required|string|max:80']);
        try {
            $run=$this->bulk->create($request->file('file')->getRealPath(),$request->string('datasource')->toString(),(int) auth()->id());
        } catch (\InvalidArgumentException|\RuntimeException $error) {
            return back()->with('alert-danger',$error->getMessage());
        }
        return redirect()->route('bulkImportsShow',$run->id);
    }

    public function show(Request $request, int $id)
    {
        $run=BulkImportRun::findOrFail($id); $this->bulk->authorize($run);
        $request->validate(['status'=>'nullable|in:pending,imported,updated,existing,skipped,failed']);
        $counts=$this->bulk->counts($id);
        $items=DB::table('yarm_bulk_import_items')->where('run_id',$id)
            ->when($request->filled('status'),fn ($q)=>$q->where('status',$request->input('status')))
            ->orderBy('position')->select(['position','source_id','status','attempts','ref_id','message'])->paginate(50)->withQueryString();
        return view('yarm::ydbviews.import.bulk-run',compact('run','counts','items'));
    }

    public function control(Request $request, int $id)
    {
        $run=BulkImportRun::findOrFail($id); $this->bulk->authorize($run);
        $request->validate(['action'=>'required|in:pause,resume,retry']);
        try { $this->bulk->control($run,$request->input('action')); }
        catch (\RuntimeException $error) { return back()->with('alert-danger',$error->getMessage()); }
        return redirect()->route('bulkImportsShow',$id);
    }

    public function download(int $id)
    {
        $run=BulkImportRun::findOrFail($id); $this->bulk->authorize($run);
        return response()->streamDownload(function () use ($id) {
            echo '<?xml version="1.0" encoding="UTF-8"?><collection xmlns="http://www.loc.gov/MARC21/slim">';
            foreach (DB::table('yarm_bulk_import_items')->where('run_id',$id)->whereIn('status',['failed','skipped'])
                ->orderBy('id')->select(['id','xml'])->lazyById(25) as $item) echo $item->xml;
            echo '</collection>';
        },'bulk-import-'.$id.'-not-imported.xml',['Content-Type'=>'application/xml','Cache-Control'=>'private, no-store']);
    }
}
