;(function ($) {
    var onready = function () {
        /* Setup for ajax*/
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('conFtent')
            }
        });

        /* Click on edit */
        $(document).on('click', '#edit-options-id', function () {
            $('.messages').remove();
            var tblName = $(this).data('table');
            var tblDataSet_id = $(this).data('id');
            var qurl = YARM.sys_name + '/adminTables';

            $.get(qurl + '/' + tblName + '&' + tblDataSet_id + '/edit', function (data) {
                $('#typeModal').html(YARM.edit_model_title);
                $('#btn-save').val("edit-TblData-id");

                //Set value to input fields
                $.each(data, function (index, value) {
                    var select = $('#' + index + '-select');

                    if (select.length > 0  && value !== '') {
                            var ids = $.parseJSON(value);
                            select.val(ids);
                            select.trigger('change');
                    } else {
                        if (index == 'id') {
                            $('#tblDataSet_id').val(value);
                        } else {
                            $('#' + index).val(value);
                        }
                    }
                });
            });
            $('#modal').modal('show');
        });

        /* Click on save and validate modal data */
        if ($("#optionsDataForm").length > 0) {
            $("#optionsDataForm").validate({
                submitHandler: function (form) {
                    var form = $(form);
                    var modelTableName = form.find('input[name=tblDataSet_ModelName]').val();
                    var qurl = YARM.sys_name + '/adminTables?Model=';
                    var actionType = $('#btn-save').val();
                    $('#btn-save').html('Sending ...');
                    $.ajax({
                        data: form.serialize(),
                        url: qurl + modelTableName,
                        type: "POST",
                        success: function (data) {
                            // TODO Spinner
                            $('#options').attr('hidden', true);
                            $('#optionsLoader').attr('hidden', false);
                            $('#modal').modal('hide');
                            $('#btn-save').html('Save Changes');
                            location.reload();
                        },
                        error: function (data) {
                            //console.log('Error:', data);
                        }
                    });
                }
            })
        }
    };
    $(document).ready(onready);
}(jQuery));
