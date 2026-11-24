@if($user_show_dups != 0)
    @if (Yarm\Yarm\Http\Controllers\RefController::checkIfUserHasPermissionForID($ref, 'edit-ref','edit-only-own-ref', 'edit-only-group-ref'))
        @if(Session::has('kept_refs_dups_checker')&& is_array(session('kept_refs_dups_checker')))
            @if(in_array($ref->id,session('kept_refs_dups_checker')))
                <span class="text-small-10"><span class="text-small-10 p-0 d-inline-block rounded-sm bg-success text-white pr-1 pl-1"
                                                  title="{{__('Checked')}}" data-toggle="tooltip"
                                                  data-placement="bottom">{{$ref->id}}
                                        </span></span>
            @endif

        @endif

        @php
            if($user_show_dups==1)
            {
                $dups =(isset($ref->dupIds))?(explode (',',$ref->dupIds)):[];
                if(count($dups)>0) {
                    $no_dups=((!isset($ref->no_dups) || $ref->no_dups == '')?[]:explode (';',$ref->no_dups));
                    $dups =array_diff($dups, $no_dups);
                }
            }
            if($user_show_dups==2) $dups = Yarm\Yarm\Http\Controllers\DupController::CheckHasDupsDeepOnCitationView($ref);
            $duplicateRefs = collect();
            if (count($dups) > 0) {
                $duplicateRefs = Yarm\Yarm\Models\Ref::query()
                    ->whereIn('id', $dups)
                    ->get(['id', 'user_id'])
                    ->keyBy('id');
            }
        @endphp

        @if(count($dups) > 0)
            {{--Todo lang--}}
            <span class="d-flex flex-wrap justify-content-start"><br>
                <span class="btn bg-secondary text-white h-fit col-11 mr-auto p-0 pr-1 pl-1 text-small-10">
                    {{strtoupper(__('ID: ')) . $ref->id }}
                </span>
                @foreach($dups as $dup)
                    @php($duplicateRef = $duplicateRefs->get((int) $dup))
                    @php($permitted = $duplicateRef ? Yarm\Yarm\Http\Controllers\RefController::checkIfUserHasPermissionForID($duplicateRef, 'edit-ref','edit-only-own-ref', 'edit-only-group-ref') : false)
                    <span>
                        <a class="text-small-10 shadow p-0 mr-1 d-inline-block btn {{$permitted?'btn-outline-danger':'btn-outline-dark'}}"
                           {{(isset($sub_list))?'target="_blank"':''}}
                           href="{{$permitted?('/' . strtolower(config('yarm.sys_name')) .'/editDup/'.$ref->id.'_'.$dup.'&'.(isset($sub_list)?'1':($rows->currentPage()))):('javascript:void(0);')}}"
                           title="{{__('possible duplicate'.($permitted?'':', but you don\'t have enough permissions to open it'))}}" data-toggle="tooltip"
                           data-placement="bottom">{{$dup}} </a></span>
                @endforeach
            </span>
        @endif

    @endif
@endif
