@extends('yarm::layouts.app')


@section('content')
    @php
        $configuredImportSources = collect(app(\Yarm\Yarm\Services\ImportProfileService::class)->configuredSourceKeys())
            ->implode(', ');
    @endphp

    <form action="{{ action('\Yarm\Yarm\Http\Controllers\ImportController@import') }}" method="POST" enctype="multipart/form-data" class="AddOrEdit form-horizontal">
    @csrf

    <div class={{strtolower(config('yarm.sys_name'))}}>
        <h4 class="card-header">@lang('Import')</h4>
        <div class="card">
            <div class="card-body">
                <div id="wrapper" class="wrapper book_whole ">
                    <div class="form-row head">
                        <div class="col-12 col-sm-12">
                            <div class="form-row  mt-1 title">
                                <label for="records" class="col-form-label col-sm-2 font-weight-bold">{{ __('Records') }}</label>
                                <textarea name="records" id="records" class="form-control col-sm-10" placeholder="{{ __('Paste your records here') }}" rows="3"></textarea>
                            </div>
                            <div class="form-row  mt-1 title">
                                <label for="datasource" class="col-form-label col-sm-2 font-weight-bold">{{ __('Source of Data') }}</label>
                                <input type="text" name="datasource" id="datasource" class="form-control col-sm-10" placeholder="{{ __('Source of Data') }}" value="{{ old('datasource') }}">
                            </div>
                            <div id="empty-source-warning" class="alert alert-warning col-sm-10 offset-sm-2 mt-2 d-none" role="alert">
                                <div class="font-weight-bold">{{ __('No source of data was entered.') }}</div>
                                <div>{{ __('The import will use the standard import; source library stays empty.') }}</div>
                                <div>{{ __('Configured sources') }}: {{ $configuredImportSources !== '' ? $configuredImportSources : __('none') }}</div>
                                <div class="mt-2">
                                    <button type="button" id="continue-standard-import" class="btn btn-warning btn-sm">{{ __('Continue standard import') }}</button>
                                    <button type="button" id="cancel-standard-import" class="btn btn-outline-secondary btn-sm">{{ __('Add source') }}</button>
                                </div>
                            </div>
                            <br/>
                            <div class="form-row mt-1 title">
                                <label for="file" class="col-form-label col-sm-2 font-weight-bold">{{ __('Choose file') }}</label>
                                <div class="col-sm-10 px-0">
                                    <div class="custom-file">
                                        <input type="file" name="file" id="file" class="custom-file-input">
                                        <label class="custom-file-label" for="file" data-browse="{{ __('Browse') }}">{{ __('No file chosen') }}</label>
                                    </div>
                                </div>
                            </div>
                            <div id="pdf-import-guidance" class="alert alert-info col-sm-10 offset-sm-2 mt-2 d-none" role="status">
                                @if(\Illuminate\Support\Facades\Route::has('showImport'))
                                    <div class="font-weight-bold">{{ __('PDF files are imported through iConTxt.') }}</div>
                                    <div>{{ __('Open the iConTxt importer and select this PDF again there. Nothing has been imported yet.') }}</div>
                                    <a href="{{ route('showImport') }}" class="btn btn-primary mt-2">{{ __('Open iConTxt importer') }}</a>
                                @else
                                    <div>{{ __('PDF files are not supported by this importer. Choose a bibliographic export such as RIS, BibTeX, MARC or MODS.') }}</div>
                                @endif
                            </div>
                            <div class="form-row  mt-1 title">
                                <label for="only" class="col-form-label col-sm-2 font-weight-bold">{{ __('Import records') }}</label>
                                <div class="custom-control custom-checkbox col-sm-4">
                                    <input type="text" name="only" id="only" class="form-control col-sm-6" placeholder="{{ __('All') }}">
                                     <small> ( e.g.  10 or 2-8 ... ) * {{'Maximum: ' . config('yarm.maximum_import')}} </small>
                                </div>
                            </div>
                            @if($backgroundImportsAvailable ?? false)
                                <div class="form-row mt-2 title">
                                    <label for="run_in_background" class="col-form-label col-sm-2 font-weight-bold">{{ __('Run') }}</label>
                                    <div class="custom-control custom-checkbox col-sm-10">
                                        <input type="checkbox" name="run_in_background" value="1" id="run_in_background" class="custom-control-input" checked>
                                        <label class="custom-control-label" for="run_in_background">{{ __('Process import in background') }}</label>
                                    </div>
                                </div>
                            @endif
                            <div class="mt-3 text-center  btn-to-loader">
                                <button type="submit" class="btn btn-primary shadow" name="submitButton">{{ __('Import') }}</button>
                            </div>
                            <br/>
                            <div valign="top" colspan="3">
                                <span class='font-weight-bold'>@lang('Note') :</span> {!! __('The form enables you to import records from')!!} <a
                                    href="http://www.endnote.com/" target="top">Endnote</a> (tagged text), <a
                                    href="http://www.refman.com/" target="top">Reference Manager</a> (RIS), <a
                                    href="http://en.wikipedia.org/wiki/Bibtex" target="top">BibTeX</a>, <a
                                    href="http://www.loc.gov/standards/mods/" target="top">MODS XML</a>, <a
                                    href="https://www.loc.gov/marc/bibliographic/" target="top">MARC21 XML</a>, <a
                                    href="http://isiknowledge.com/wos/" target="top">ISI Web of Science</a>,
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @if(($backgroundImportsAvailable ?? false) && isset($recentImportRuns) && $recentImportRuns->count() > 0)
            <div class="card mt-3">
                <div class="card-header font-weight-bold">{{ __('Recent background imports') }}</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead>
                        <tr>
                            <th>{{ __('ID') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Progress') }}</th>
                            <th>{{ __('Imported') }}</th>
                            <th>{{ __('Updated') }}</th>
                            <th>{{ __('Not imported') }}</th>
                            <th>{{ __('Failed') }}</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($recentImportRuns as $importRun)
                            <tr>
                                <td>{{ $importRun->id }}</td>
                                <td class="text-{{ $importRun->resultAlert() }}">
                                    {{ __($importRun->status) }}
                                    @if($importRun->resultAlert() === 'warning')
                                        <br>{{ __('No new records were imported.') }}
                                    @endif
                                </td>
                                <td>{{ $importRun->processed }} / {{ $importRun->total }}</td>
                                <td>{{ $importRun->imported }}</td>
                                <td>{{ $importRun->updated }}</td>
                                <td>{{ $importRun->skipped }}</td>
                                <td>{{ $importRun->failed }}</td>
                                <td><a href="{{ route('importRunsShow', ['id' => $importRun->id]) }}" class="btn btn-sm btn-light">{{ __('Open') }}</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
    </div>
    </form>
@endsection

@once
    @section('inlinejs')
        @parent
        <script>
            (function () {
                const fileInput = document.getElementById('file');
                const importForm = document.querySelector('form.AddOrEdit');
                const datasource = document.getElementById('datasource');
                const emptySourceWarning = document.getElementById('empty-source-warning');
                const continueStandardImport = document.getElementById('continue-standard-import');
                const cancelStandardImport = document.getElementById('cancel-standard-import');
                const pdfGuidance = document.getElementById('pdf-import-guidance');
                const importButton = importForm?.querySelector('button[type="submit"]');

                const updatePdfChoice = function () {
                    const file = fileInput?.files?.[0];
                    const isPdf = !!file && (/\.pdf$/i.test(file.name) || file.type === 'application/pdf');
                    if (pdfGuidance) pdfGuidance.classList.toggle('d-none', !isPdf);
                    if (importButton) importButton.disabled = isPdf;
                    if (isPdf && emptySourceWarning) emptySourceWarning.classList.add('d-none');
                    return isPdf;
                };

                const label = fileInput ? fileInput.nextElementSibling : null;
                const defaultText = @json(__('No file chosen'));

                if (fileInput) {
                    fileInput.addEventListener('change', function () {
                        if (importForm) delete importForm.dataset.emptySourceConfirmed;
                        updatePdfChoice();
                        if (!label) {
                            return;
                        }

                        const fileName = this.files && this.files.length > 0 ? this.files[0].name : '';
                        label.textContent = fileName || defaultText;
                    });
                }

                if (importForm && datasource) {
                    const showEmptySourceWarning = function () {
                        if (emptySourceWarning) {
                            emptySourceWarning.classList.remove('d-none');
                            emptySourceWarning.scrollIntoView({block: 'nearest'});
                        }
                    };

                    importForm.addEventListener('click', function (event) {
                        const submitButton = event.target.closest('button[type="submit"], input[type="submit"]');
                        if (!submitButton) return;
                        if (updatePdfChoice()) {
                            event.preventDefault();
                            event.stopImmediatePropagation();
                            return;
                        }
                        if (datasource.value.trim() !== '') {
                            return;
                        }

                        event.preventDefault();
                        event.stopImmediatePropagation();
                        showEmptySourceWarning();
                    }, true);

                    importForm.addEventListener('submit', function (event) {
                        if (updatePdfChoice()) {
                            event.preventDefault();
                            event.stopImmediatePropagation();
                            return;
                        }
                        if (importForm.dataset.emptySourceConfirmed === '1') {
                            return;
                        }

                        if (datasource.value.trim() !== '') {
                            return;
                        }

                        event.preventDefault();
                        showEmptySourceWarning();
                    });

                    datasource.addEventListener('input', function () {
                        if (emptySourceWarning && datasource.value.trim() !== '') {
                            emptySourceWarning.classList.add('d-none');
                        }
                    });

                    if (continueStandardImport) {
                        continueStandardImport.addEventListener('click', function () {
                            if (updatePdfChoice()) return;
                            importForm.dataset.emptySourceConfirmed = '1';
                            HTMLFormElement.prototype.submit.call(importForm);
                        });
                    }

                    if (cancelStandardImport) {
                        cancelStandardImport.addEventListener('click', function () {
                            if (emptySourceWarning) {
                                emptySourceWarning.classList.add('d-none');
                            }

                            datasource.focus();
                        });
                    }
                }
                window.addEventListener('pageshow', updatePdfChoice);
                updatePdfChoice();
            })();
        </script>
    @endsection
@endonce
