;(function ($) {
    var onready = function () {
        var focusedName;
        var newIds = [];
        $(document).ajaxError(function (event, xhr, settings) {
            if (xhr.status !== 422 || !/\/(?:createName|updateName)(?:\?|$)/.test(settings.url)) return;
            var form = $('#newPersonForm');
            form.find('.biography-save-error').remove();
            var errors = xhr.responseJSON && xhr.responseJSON.errors;
            var message = errors ? Object.values(errors).flat().join(' ') : 'Unable to save person information.';
            $('<div class="alert alert-danger biography-save-error" role="alert">').text(message).prependTo(form.find('.modal-body'));
            $('#modal').modal('show');
        });
        function showPersonInformation(form, data) {
            form.find('.person-biography-fields :input').val('').prop('disabled', data.information_editable === false);
            form.find('.person-information-panel, [name="information_manual_only"]').remove();
            form.find('#information').prop('disabled', false);
            if (typeof data.person_information_html === 'string') {
                $('<div class="person-information-panel mt-2">').html(data.person_information_html).insertAfter(form.find('#information'));
                form.find('#information').prop('disabled', data.information_editable === false);
                $('<input type="hidden" name="information_manual_only" value="1">').appendTo(form);
            }
        }

        $(document).on('focusout', '.edit', function (e) {
            e.preventDefault();
            var name = $(this).val();
            var id = $(this).siblings('.autocomplete-id').val();
            if (name == '' && id != null) {
                $(this).siblings('.edit-btn').prop('disabled', true);
                $(this).siblings('.edit-btn').removeClass('text-success');
                $(this).siblings('.edit-btn').hasClass('text-primary') ? undefined : $(this).siblings('.edit-btn').addClass('text-primary');
            }
        });

        $(document).on('click', '.edit-name', function (e) {
            e.preventDefault();
            var id = $(this).attr('data-id');
            $.ajax({
                type: 'GET',
                data: {id, manual_information: 1},
                url: '/' + YARM.sys_name + '/getName',
                success: function (data_name) {
                    var form = $('#modal').parents('form');
                    showPersonInformation(form, data_name);
                    var xLink = form.find('#xLinks-select');
                    var select = xLink[0];
                    xLink.find('option').remove();

                    for (var attr in data_name) {
                        form.find('#' + attr).val(data_name[attr]);
                    }
                    if (data_name['xLink'] != undefined) {
                        data_name['xLink'].split(';').forEach(x => {
                            $.fn.addOption(x, select, xLink);
                        });
                    }
                    $('#modal').modal('show');
                    $('#modal').find('#viafSearchError').prop('hidden', true);
                    $('#modal').find('#viafSearchResult').prop('hidden', true);
                    $('#modal').find('#viafSearchMultipleResults').prop('hidden', true);
                    $('#modal').find('#viafSearchDataSuccess').prop('hidden', true);
                    $('#modal').find('#viafSearchDataError').prop('hidden', true);
                    $('#modal').find('#wikiSearchError').prop('hidden', true);
                    $('#modal').find('#wikiSearchResult').prop('hidden', true);
                    $('#modal').find('#wikiSearchDataSuccess').prop('hidden', true);
                    $('#modal').find('#wikiSearchDataError').prop('hidden', true);
                    $('#modal').find('#wikiViafWarning').prop('hidden', true);
                }
            });
        });

        $(document).on('click', '.edit-btn', function (e) {
            e.preventDefault();
            focusedName = $(this).siblings('.edit');
            var id = $(this).siblings('.autocomplete-id').val();
            $.ajax({
                type: 'GET',
                data: {id, manual_information: 1},
                url: '/' + YARM.sys_name + '/getName',
                success: function (data_name) {
                    var form = $('#modal').parents('form');
                    showPersonInformation(form, data_name);
                    var xLink = form.find('#xLinks-select');
                    var select = xLink[0];
                    xLink.find('option').remove();

                    for (var attr in data_name) {
                        form.find('#' + attr).val(data_name[attr]);
                    }
                    if (data_name['xLink'] != undefined) {
                        data_name['xLink'].split(';').forEach(x => {
                            $.fn.addOption(x, select, xLink);
                        });
                    }
                    $('#modal').modal('show');
                    $('#modal').find('#viafSearchError').prop('hidden', true);
                    $('#modal').find('#viafSearchResult').prop('hidden', true);
                    $('#modal').find('#viafSearchMultipleResults').prop('hidden', true);
                    $('#modal').find('#viafSearchDataSuccess').prop('hidden', true);
                    $('#modal').find('#viafSearchDataError').prop('hidden', true);
                    $('#modal').find('#wikiSearchError').prop('hidden', true);
                    $('#modal').find('#wikiSearchResult').prop('hidden', true);
                    $('#modal').find('#wikiSearchDataSuccess').prop('hidden', true);
                    $('#modal').find('#wikiSearchDataError').prop('hidden', true);
                    $('#modal').find('#wikiViafWarning').prop('hidden', true);
                }
            });
        });

        $(document).on('focusout', '.newPersonModal', function (e) {
            showPersonInformation($('#newPersonForm'), {});
            e.preventDefault();
            focusedName = $(this);
            setTimeout(() => {
                var name = $(this).val();
                var id = $(this).siblings('.autocomplete-id').val();
                if (name == '' && id != null) {
                    $(this).siblings('.autocomplete-id').val(null);
                    id = null;
                }
                if ((id == null || id == '') && name != '') {
                    var form = $('#modal').parent();
                    form.trigger("reset");
                    form.find('#name').val(name);

                    var xLink = form.find('#xLinks-select');
                    xLink.find('option').remove();

                    $('#modal').modal('show');
                    $('#modal').find('#viafSearchError').prop('hidden', true);
                    $('#modal').find('#viafSearchResult').prop('hidden', true);
                    $('#modal').find('#viafSearchMultipleResults').prop('hidden', true);
                    $('#modal').find('#viafSearchDataSuccess').prop('hidden', true);
                    $('#modal').find('#viafSearchDataError').prop('hidden', true);
                    $('#modal').find('#wikiSearchError').prop('hidden', true);
                    $('#modal').find('#wikiSearchResult').prop('hidden', true);
                    $('#modal').find('#wikiSearchDataSuccess').prop('hidden', true);
                    $('#modal').find('#wikiSearchDataError').prop('hidden', true);
                    $('#modal').find('#wikiViafWarning').prop('hidden', true);
                }
            }, 500);
        });

        $(document).on('click', '#btn-person-add', function (e) {
            e.preventDefault();
            var form = $('#newPersonForm');
            form.validate();
            if (form.valid()) {
                $.ajax({
                    type: 'POST',
                    data: form.serialize(),
                    url: '/' + YARM.sys_name + '/createName',
                    success: function (data) {
                        focusedName.siblings('.autocomplete-id').val(data.id);
                        focusedName.siblings('.edit-btn').prop('disabled', false);
                        newIds.push(data.id);
                        $(document).find('#new_ids').val(newIds.toString());
                        var totalAttr = 0;
                        var filledAttr = 0;
                        var excludedAttr = ['id', 'name', 'first_name', 'checked', 'auto_success', 'created_at', 'updated_at']
                        for (var attr in data) {
                            totalAttr++;
                            if (!excludedAttr.includes(attr)) {
                                if (data[attr] != null && data[attr] != '') {
                                    filledAttr++;
                                    focusedName.siblings('.edit-btn').removeClass('text-primary');
                                    focusedName.siblings('.edit-btn').hasClass('text-success') ? undefined : focusedName.siblings('.edit-btn').addClass('text-success');
                                }
                                if (totalAttr - excludedAttr.length == filledAttr) {
                                    focusedName.siblings('.edit-btn').removeClass('text-success');
                                    focusedName.siblings('.edit-btn').hasClass('text-primary') ? undefined : focusedName.siblings('.edit-btn').addClass('text-primary');
                                }
                            }
                        }
                    }
                });
                var formData = form.serializeArray();
                focusedName.val(formData.find(fd => fd.name == 'name').value);
                focusedName.siblings('.firstName').val(formData.find(fd => fd.name == 'first_name').value);
                $('#modal').modal('hide');
            }
        });

        $(document).on('click', '#btn-ref-person-update', function (e) {
            e.preventDefault();
            var form = $('#newPersonForm');
            form.validate();
            if (form.valid()) {
                $.ajax({
                    type: 'POST',
                    data: form.serialize(),
                    url: '/' + YARM.sys_name + '/updateName',
                    success: function (data) {
                        var row = $(document).find('#tblData-id_' + data.id);
                        for (var attr in data) {
                            row.find('.C-' + attr).html(data[attr]);
                        }
                    }
                });
                $('#modal').modal('hide');
            }
        });

        /* Click on add */
        $('#btn-create-new-person').off('click').on('click', function (e) {
            showPersonInformation($('#newPersonForm'), {});
            e.preventDefault();
            $('#btn-save').val("create-person");
            $('#modal').trigger("reset");
            //set save button
            $('#btn-person-add').addClass('d-none');
            $('#btn-person-add-via-keyword').removeClass('d-none');
            //Remove previous errors
            $('.error_danger').removeClass('alert alert-danger');
            $('#modal').css("z-index", "99999999");
            $('#modal').modal('show');
        });
        $(document).on('click', '#btn-person-add-via-keyword', function (e) {
            e.preventDefault();
            var form = $('#newPersonForm');
            form.validate();
            if (form.valid()) {
                $.ajax({
                    type: 'POST',
                    data: form.serialize(),
                    url: '/' + YARM.sys_name + '/createName',
                    success: function (data) {
                        $('#btn-person-add').removeClass('d-none');
                        $('#btn-person-add-via-keyword').addClass('d-none');
                        $('#modal').modal('hide');
                    }
                })
                }})
    };
     $(document).ready(onready);
}(jQuery));
