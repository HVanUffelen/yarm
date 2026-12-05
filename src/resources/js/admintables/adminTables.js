;(function ($) {
    function adminActionLink(action, table, id, enabled) {
        const labels = YARM.admin_action_labels || {edit: 'Edit', delete: 'Delete', disable: 'Disable user'};
        const disable = action === 'delete' && table === 'user';
        return $('<a>').attr({
            href: 'javascript:void(0)', id: action + '-TblData-id',
            'data-table': table, 'data-id': id,
            'aria-label': labels[disable ? 'disable' : action],
            style: action === 'edit' ? 'color:green' : null
        }).addClass(action === 'edit' ? 'fa fa-pencil' :
            (disable ? 'fa-solid fa-ban' : 'fa fa-trash') + ' ' + (enabled === 'false' ? 'text-light' : 'text-danger'))
            .prop('outerHTML');
    }

    $(document).ready(function () {
        /* Setup for ajax*/
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        /* Click on add */
        $('#create-new').click(function () {
            $('#btn-save').val("create-tblrow");
            $('#tblDataForm').trigger("reset");
            $('.person-information-panel').remove();
            $('#information').prop('disabled', false);
            $('.person-biography-fields :input').prop('disabled', false);
            $('#tblDataForm [name="information_manual_only"]').remove();
            $('#tblDataSet_id').val('');
            $('#typeModal').html(YARM.admin_table_add);

            //Remove previous errors
            $('.error_admin_tables').empty();
            $('.error_danger').removeClass('alert alert-danger');

            $('#modal').modal('show');
        });

        /* Click on edit */
        $(document).on('click', '#edit-TblData-id', function () {
            $('.messages').remove();
            var tblName = $(this).data('table');
            var tblDataSet_id = $(this).data('id');
            var qurl = "adminTables";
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

            $.get(qurl + '/' + tblName + '&' + tblDataSet_id + '/edit', function (data) {
                $('.person-information-panel').remove();
                $('.person-biography-fields :input').val('').prop('disabled', data.information_editable === false);
                $('#information').prop('disabled', false);
                $('#tblDataForm [name="information_manual_only"]').remove();
                if (typeof data.person_information_html === 'string') {
                    $('<div class="person-information-panel mt-2">').html(data.person_information_html).insertAfter('#information');
                    $('#information').prop('disabled', data.information_editable === false);
                    $('<input type="hidden" name="information_manual_only" value="1">').appendTo('#tblDataForm');
                }
                // $('#typeModal').html("Edit");
                $('#btn-save').val("edit-TblData-id");
                //Set value to input fields
                $.each(data, function (index, value) {
                    if (index === 'person_information_html' || index === 'information_editable') return;
                    var select = $('#' + index + '-select');
                    //Set values to checkboxes and inputfields

                    if (index === 'xLinks' || index === 'xLinksIds') {
                        return;
                    }
                    if (index === 'enabled') {
                        if (value === 'true' || value === true) {
                            $('#enabled').attr('checked', 'value');
                        } else if (value === 'false' || value === false) {
                            $('#enabled').removeAttr('checked');
                        }
                    } else if (index === 'show_auto_completion') {
                        if (value === 'true' || value === true) {
                            $('#show_auto_completion').attr('checked', 'value');
                        } else if (value === 'false' || value === false) {
                            $('#show_auto_completion').removeAttr('checked');
                        }
                    } else if (index === 'show_bookshelf') {
                        if (value === 'true' || value === true) {
                            $('#show_bookshelf').attr('checked', 'value');
                        } else if (value === 'false' || value === false) {
                            $('#show_bookshelf').removeAttr('checked');
                        }
                    } else if (index === 'checked' || index === 'auto_success') {
                        value ? value = value.toString() : value = null;
                        $('#' + index).val(value);
                    } else {
                        if (value === 'true' || value === true) {
                            $('#enabled').attr('checked', 'value');
                        } else if (value === 'false' || value === false) {
                            $('#enabled').removeAttr('checked');
                        } else if (select.length > 0 && value !== '') {
                                var ids = $.parseJSON(value);
                                select.val(ids);
                                select.trigger('change');
                        } else {
                            if (index === 'id') {
                                $('#tblDataSet_id').val(value);
                            } else {
                                $('#' + index).val(value);
                            }
                        }
                    }
                });

                if (typeof  data.xLinks !== 'undefined' && typeof  data.xLinksIds !== 'undefined' && data.xLinks[0] !== "" ) {
                    var select = $('#xLinks-select');
                    if (select.length) {
                        //var ids = $.parseJSON(value);
                        //select.val(ids);
                        //select.trigger('change');
                        select.find('option').remove().trigger('change');
                        $.each(data.xLinks, function (index, value) {
                           var newOption = new Option(value, index);
                           select.append(newOption).trigger('change');
                        });
                        select.val(data.xLinksIds);
                        select.trigger('change');

                    }
                }
            });
            $('#modal').modal('show');
        });

        /* Click on delete */
        $(document).on('click', '#delete-TblData-id', function () {
            var tblName = $(this).data('table');
            var tblDataSet_id = $(this).data('id');
            $('#btn-delete').val("delete-id");
            if (tblName === 'user' ){
                $('#typeModalDelete').html(" Do you really want to disable this user?");
            }
            else
            {
                $('#typeModalDelete').html(YARM.delete_this + tblDataSet_id + "?");
            }
            $('#btn-delete').val("btn-delete");
            $('#btn-delete').prop("disabled", false);
            $('#btn-delete').data('id', tblDataSet_id);
            $('#btn-delete').data('table', tblName);

            $('.error_admin_tables').html('');
            $('.error_danger').removeClass('alert alert-danger');

            $('#modalDelete').modal('show');
        });
    });

    /* Click delete dataset*/
    $(document).on('click', '#btn-delete', function () {
        var tblName = $(this).data('table');
        var tblDataSet_id = $(this).data('id');
        $('#btn-delete').prop('disabled', true);
        $('.error_admin_tables').empty();
        $.ajax({
            type: "DELETE",
            url: "adminTables" + '/' + tblName + '&id' + tblDataSet_id,
            dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function (data) {
                if(['user'].includes(tblName)){
                    $('#tblData-id_' + data.id+' td:contains("true")').html("false");
                    $('#tblData-id_' + data.id+' td .fa-ban').removeClass('text-danger').addClass("text-light");
                }
                if(!['user'].includes(tblName)) $("#tblData-id_" + tblDataSet_id).remove();
                    $('#modalDelete').modal('hide');
                    $('#btn-save').html('Save');
            },
            error: function (data) {
                var response = data.responseJSON || {};
                var errors = response.errors;
                var message = Array.isArray(errors) ? errors.join(' ') :
                    (typeof errors === 'string' ? errors : response.message);
                if (data.status === 419) {
                    message = 'Your session has expired. Reload this page and try again.';
                }
                if (!message || data.status >= 500) {
                    message = 'The action failed (HTTP ' + (data.status || 'connection error') + '). Please try again or contact an administrator.';
                }
                // Server errors may contain HTML; display them as text.
                $('.error_admin_tables').text(message);

                //Add alter-danger class and change btn text
                $('.error_danger').addClass('alert alert-danger');
                $('#btn-delete').prop("disabled", false);
                $('#btn-save').html('Save');
            }
        });
    });

    /* Dismiss modalDelete */
    $(document).on('click', '#btn-delete-dismiss', function () {
        $('#modalDelete').modal('hide');
    });

    /* Click on save and validate modal data */
    if ($("#tblDataForm").length > 0) {
        $("#tblDataForm").validate({
            submitHandler: function (form) {
                var form = $(form);
                var modelTableName = form.find('input[name=tblDataSet_ModelName]').val();
                var qurl = "adminTables?Model=";
                var actionType = $('#btn-save').val();
                $('#btn-save').html('Sending ...');
                $('#btn-save').prop("disabled", true);
                $.ajax({
                    data: form.serialize(),
                    url: qurl + modelTableName,
                    type: "POST",
                    dataType: 'json',
                    success: function (data) {
                        if (!data || !/^[1-9][0-9]*$/.test(String(data.id || ''))) {
                            $('.error_admin_tables').text('The server did not confirm the save. Please reload and check the record.');
                            $('.error_danger').addClass('alert alert-danger');
                            return;
                        }
                        // Close the actual submitting form's dialog before rebuilding
                        // its table row; rendering must not leave a confirmed save open.
                        form.find('.modal').first().modal('hide');
                        var row = '<tr id="tblData-id_' + data.id + '">';
                        //Set id as first table data
                        row += '<td>';
                        row += data.id;
                        row += '</td>';


                        //Set each data as table data
                        $.each(data, function (index, value) {
                            if (index !== "id") {

                                if (index == "enabled" && (value == 1 || value == true || value == 'true')){
                                    value = 'true';
                                }

                                row += '<td>';
                                row += $('<span>').text(value == null ? '' : String(value)).html();
                                row += '</td>';
                            }
                        });

                        row += '<td>' + adminActionLink('edit', modelTableName, data.id, data.enabled);
                        row += '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;' + adminActionLink('delete', modelTableName, data.id, data.enabled);
                        row += '</td></tr>';

                        if (actionType == "create-tblrow") {
                            $('#adminTables-crud').prepend(row);
                        } else {
                            $("#tblData-id_" + data.id).replaceWith(row);
                        }

                        $('#tblDataForm').trigger("reset");
                        $('#modal').modal('hide');
                        $('#btn-save').html('Save');
                        $('#btn-save').prop("disabled", false);
                    },
                    error: function (data) {
                        var response = data.responseJSON || {};
                        var errors = response.errors;
                        var messages = typeof errors === 'string' ? [errors] :
                            (Array.isArray(errors) ? errors : Object.values(errors || {}).flat());
                        var message = messages.length ? messages.join(' ') : response.message;
                        if (data.status === 419) message = 'Your session has expired. Reload this page and try again.';
                        if (!message || data.status >= 500) message = 'Unable to save changes (HTTP ' + (data.status || 'connection error') + '). Please try again or contact an administrator.';
                        $('.error_admin_tables').text(message);
                        $('.error_danger').addClass('alert alert-danger');
                    },
                    complete: function () {
                        $('#btn-save').html('Save').prop('disabled', false);
                    }
                });
            }
        })
    }
}(jQuery));
