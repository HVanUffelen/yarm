;(function ($) {
    var onready = function () {
        var placeTarget = '#geo_place';
        /* Setup for ajax*/
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('conFtent')
            }
        });

        /* Click on add */
        $('.create-new-place').click(function () {
            placeTarget = $(this).data('place-target') || '#geo_place';
            $('#btn-save-place').val("create-placeOnMap");
            $('#placeDataForm').trigger("reset");
            $('#typeModal').html(YARM.add_place_title_modal);
            $('.Error').empty();
            $('.error_danger').removeClass('alert alert-danger');
            $('#btn-save-place').prop("disabled", false);
            $('#placeModal').modal('show');
        });

        /* Click on save and validate modal data */
        if ($("#placeDataForm").length > 0) {
            $("#placeDataForm").validate({
                submitHandler: function (form) {
                    var form = $(form);
                    var modelTableName = form.find('input[name=tblDataSet_ModelName]').val();
                    //check if user is in edit- or add-form
                    var str = $(location).attr('pathname');

                    if (str.toLowerCase().indexOf('editdup') >= 0){
                        var qurl = '/' + YARM.sys_name + '/adminTables?Model=';
                    }else {
                    if (str.toLowerCase().indexOf('edit') >= 0){
                        var qurl = "../../adminTables?Model=";
                    } else{
                        var qurl = "../adminTables?Model=";
                    }}

                    var actionType = $('#btn-save-place').val();
                    $('#btn-save-place').html('Sending ...');
                    $('#btn-save-place').prop("disabled", true);
                    $.ajax({
                        data: form.serialize(),
                        url: qurl + modelTableName,
                        type: "POST",
                        dataType: 'json',
                        success: function (data) {
                            var newOption = new Option(data.name, data.id, false, true);
                            $(placeTarget).append(newOption).trigger('change');
                            $('#placeDataForm').trigger("reset");
                            $('#placeModal').modal('hide');
                            $('#btn-save-place').html('Save');
                            $('#btn-save').prop("disabled", false);
                        },
                        error: function (data) {
                            $('.Error').empty();
                            $.each(data.responseJSON.errors, function (index, value) {
                                $('.Error').append('<span class="font-weight-bold">' + value + '</span>' + '<br/>');
                            });
                            $('.error_danger').addClass('alert alert-danger');
                            $('#btn-save-place').html('Save');
                            $('#btn-save-place').prop("disabled", false);
                        }
                    });
                }
            })
        }

        $('#place').on('input', function () {
            $('#geo_place').val(null).trigger('change');
        });
        $('#place_original_title').on('input', function () {
            $('#geo_place_original_title').val(null).trigger('change');
        });
    };
    $(document).ready(onready);
}(jQuery));
