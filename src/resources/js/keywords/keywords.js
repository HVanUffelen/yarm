;(function ($) {
    var onready = function () {
        /* Setup for ajax*/
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('conFtent')
            }
        });

        /* Switch to author on add */
        $('#author-switch').change(function () {
            let state= $("#author-switch").attr("checked") ? 1 : 0;
            if (state===0) {
                $(".auto-keyword").addClass('d-none');
                $(".auto-keyword-name").removeClass('d-none');
                $(".new-person-at-keyword").removeClass('d-none');
                $(".auto-keyword").attr('name','');
                $(".auto-keyword").attr('id','');
                $(".auto-keyword-name").attr('name','name');
                $(".auto-keyword-name").attr('id','name');
                $("#author-switch").attr("checked", true)
            }
            if (state===1){
                $(".auto-keyword-name").addClass('d-none');
                $(".new-person-at-keyword").addClass('d-none');
                $(".auto-keyword").removeClass('d-none');
                $(".auto-keyword").attr('name','name');
                $(".auto-keyword").attr('id','name');
                $(".auto-keyword-name").attr('name','');
                $(".auto-keyword-name").attr('id','');
                $("#author-switch").attr("checked",false)
            }
        });
        /* Click on add */
        $('.create-new-keyword').click(function () {
            $('.keyword-search-loader').empty();
            $('#newKeywordForm').trigger("reset");
            $('.Error').empty();
            $(".auto-keyword-name").addClass('d-none');
            $(".auto-keyword").removeClass('d-none');
            $(".auto-keyword").attr('name','name');
            $(".auto-keyword").attr('id','name');
            $(".auto-keyword-name").attr('name','');
            $(".auto-keyword-name").attr('id','');
            if($(this).hasClass('cleaner-add')) $('#cleaner-add').val("1")
            $('#keywordModal').modal('show');
        });

         /* save new keyword */
        if ($("#newKeywordForm").length > 0) {
             $("#newKeywordForm").validate({
                 submitHandler: function (form) {
                    var form = $(form);
                    //check if its been add at the cleaner
                    var cleaner = $('#cleaner-add').val()
                    //check if user is in edit- or add-form
                    var qurl = '/' + YARM.sys_name + '/keywords/store_ajax';
                    var ref_id = ($('#ref_id_for_modal').val() ==='')?0:$('#ref_id_for_modal').val();
                    var urlKeywordInc = '/' + YARM.sys_name + '/keywords/keywords_inc/'+ref_id;
                    var actionType = $('#btn-save-keyword').val();
                    var selected_keywords = $('.keyword_ids').val()
                    $('.save-loader').html(loader);
                    $('#btn-save-keyword').prop("disabled", true);
                    //save via ajax
                    $.ajax({
                        data: form.serialize(),
                        url: qurl,
                        type: "POST",
                        dataType: 'json',
                        success: function (data) {
                            $('#keywordModal').modal('hide');
                            var keywordSelect = $('.keyword_ids');
                            if (keywordSelect.length > 0 && data['keyword'] !== undefined) {
                                var keyword = data['keyword'];
                                var option = new Option(keyword.name, keyword.id, true, true);
                                keywordSelect.append(option).trigger('change');
                            }
                            $('#btn-save-keyword').html('Save');
                            $('#btn-save-keyword').prop("disabled", false);
                            $('.save-loader').empty();
                            if (cleaner === "1") load_created_keyword(data['keyword'])
                        },
                        error: function (data) {
                            $('#btn-save-keyword').prop("disabled", false);
                            $('.save-loader').empty();
                            $('.Error').empty();
                            $.each(data.responseJSON.errors, function (index, value) {
                                $('.Error').append('<span class="font-weight-bold text-danger">' + value + '</span>' + '<br/>');
                            });
                            $('#btn-save-keyword').html('Save');
                            $('#btn-save-keyword').prop("disabled", false);
                        }
                    });
                }
            })
        }
        //delete confirmation
        $(document).on('click','.delete-keyword',function () {
            let keyword = $(this).data('keyword');
            let msg = `Are you sure you want to delete this keyword?`;
            msg += `\n ${keyword}`

            if(confirm(msg)) {
                $(this).closest('form').submit();
            }
        });

        //load created keyword
        function  load_created_keyword($keyword){
            var keywords = $(document).find('.keyword');
            var clone = keywords.find('.keyword-clean-item:first').clone();
            keywords.find('.keyword-clean-item:first').removeClass('bg-selected');
            keywords.find('.keyword-clean-item:first').prop('checked',false);
            clone.addClass('bg-selected');
            clone.find('.selected_keyword').prop('checked', true);
            clone.find('.id').val($keyword['id']);
            clone.find('.name').val($keyword['name']);
            clone.find('.name_id').val($keyword['name_id']);
            clone.find('.translation').val($keyword['translation']);
            ($keyword['name_id']===null || $keyword['name_id']===undefined)?(clone.find('.ps-message').addClass('invisible'))
                :(clone.find('.ps-message').removeClass('invisible'));
            activateAutocompleteKeywordCleaner(clone.find('input.typeahead'));
            clone.find('.remove').prop('hidden', false);
            clone.find('.remove-placeholder').prop('hidden', true);
            clone.find('.keyword-search-loader').prop('hidden', true);
            clone.appendTo(keywords);
            udpateIndex(keywords,'.keyword-clean-item');
            actualiseKeywordCleanerForm();
        }


        if(window.location.href.includes('/' + YARM.sys_name + '/adminTables?Model=name&s=k')) $('#create-new').click();

        //helping vars
        var loader = '<div class="spinner-border text-primary m-auto" role="status">\n' +
            '                <span class="sr-only">Loading...</span>\n' +
            '                </div>';
    };
    $(document).ready(onready);
}(jQuery));
