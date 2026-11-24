;(function($) {
    var onready = function(){

        $(function()
        {
            var resetIndexFiles = function(files) {
                var index = 1;
                files.find('.file-input').each(function(){
                    var fileInput = $(this);
                    fileInput.find('input').attr('id', 'f_' + index);
                    fileInput.find('label').attr('for', 'f_' + index);
                    index += 1;
                });

                index = 1;

                files.find('.hidden-file-id').each(function(){
                    var hiddenFileID = $(this);
                    hiddenFileID.find('input').attr('id', 'hfid_' + index);
                    hiddenFileID.find('label').attr('for', 'hfid_' + index);
                    index += 1;
                });

                index = 1;
                files.find('.file-comment').each(function(index, element){
                    var fileTextArea = $(element); // element == this
                    fileTextArea.find('label').attr('for', 'fc_' + index);
                    fileTextArea.find('textarea').attr('for', 'fc_' + index);
                    index += 1;
                });
            }

            var resetIndexIds = function(ids) {
                var index = 1;
                ids.find('.id-input').each(function(){
                    var idInput = $(this);
                    idInput.find('input').attr('id', 'identifier_' + index);
                    idInput.find('label').attr('for', 'identifier_' + index);
                    index += 1;
                });

                index = 1;
                ids.find('.id-license').each(function(){
                    var idLicense = $(this);
                    idLicense.find('label').attr('for', 'id_licence_' + index);
                    idLicense.find('select').attr('id', 'id_licence_' + index);
                    index += 1;
                });

                index = 1;
                ids.find('.id-types').each(function(){
                    var idType = $(this);
                    idType.find('label').attr('for', 'id_types_' + index);
                    idType.find('select').attr('id', 'id_types_' + index);
                    index += 1;
                });

                index = 1;
                ids.find('.id-comment textarea').each(function(index, element){
                    var idTextArea = $(element); // element == this
                    idTextArea.attr('for', 'cid_' + index);
                    idTextArea.attr('id', 'cid_' + index);
                    index += 1;
                });

                index = 1;
                ids.find('.hidden-identifier-id').each(function(){
                    var hiddenIdentifierID = $(this);
                    hiddenIdentifierID.find('input').attr('id', 'hid_' + index);
                    hiddenIdentifierID.find('label').attr('for', 'hid_' + index);
                    index += 1;
                });
            }

            //show name of uploaded file
            $(document).on('change', '.custom-file-input', function(e) {
                var name = '';
                if (typeof e.target.files != 'undefined' && e.target.files.length > 0) {
                    name = e.target.files[0].name
                }
                $(this).next('.custom-file-label').html(name);
            })

            $(document).on('click', '.card.files .add-file', function(e)
            {
                e.preventDefault();
                var button = $(this);
                var files = button.parents('.card.files');
                var rows = files.find('.rowsf');

                files.find('select.custom-select').destroySelect2();

                var clone = rows.find('.file-input:first').clone();

                clone.find('input').val('');
                clone.find('textarea').val('');
                clone.find('.hidden-file-id').val('');
                clone.find('.custom-file-label').html('- Choose File -');
                $(window).trigger("YarmFileListFileClone", [clone]);
                clone.appendTo(rows);

                $('.card.files .file-input .remove-file').prop('disabled', false);
                $('.card.files .file-input:first .remove-file').prop('disabled', false);
                //$('.card.files .file-input .add-file:last').prop('hidden', true);
                resetIndexFiles(files);

                files.find('select.custom-select').makeSelect2();
                $(window).trigger( "YarmFileListResetIndex", [files ] );
            })

            // test
            $(document).on('click', '.card.files .file-input .remove-file', function(e)
            {
                e.preventDefault();

                var button = $(this);
                var fileInput = button.parents('.file-input');
                var files = button.parents('.card.files');
                var rows = files.find('.rowsf');

                files.find('select.custom-select').destroySelect2();

                if (rows.find('.file-input').length <= 1) {
                    var clone = rows.find('.file-input:first').clone();
                    clone.find('input').val('');
                    clone.find('textarea').val('');
                    clone.find('.hidden-file-id').val('');
                    clone.find('.custom-file-label').html('- Choose File -');

                    $(window).trigger("YarmFileListFileClone", [clone]);
                    clone.appendTo(rows);
                }
                fileInput.remove();
                $('.card.files .file-input .remove-file').prop('disabled', false);
                $('.card.files .file-input:first .remove-file').prop('disabled', false);
                resetIndexFiles(files);

                files.find('select.custom-select').makeSelect2();
                return false;
            });

            $(document).on('click', '.AddOrEdit .add-id', function(e)
            {
                e.preventDefault();
                var button = $(this);
                var ids = button.parents('.card.crit-ident .ids');
                var rowsi = ids.find('.rowsi');

                ids.find('select.custom-select').destroySelect2();

                var clone = rowsi.find('.id-input:first').clone();
                clone.find('input').val('');
                clone.find('textarea').val('');
                clone.find('.select-id-type').val('1');
                clone.find('.hidden-identifier-id').val('');
                clone.find('.select-id-license').val('1');


                clone.appendTo(rowsi);

                $('.card.crit-ident .ids .id-input .remove-id').prop('disabled', false);
                $('.card.crit-ident .ids .id-input:first .remove-id').prop('disabled', false);
                //$('.card.crit-ident .ids .id-input .add-id:last').prop('hidden', true);
                resetIndexIds(ids);

                ids.find('select.custom-select').makeSelect2();
            })

            $(document).on('click', '.card.crit-ident .ids .id-input .remove-id', function(e)
            {
                e.preventDefault();

                var button = $(this);
                var idInput = button.parents('.id-input');
                var ids = button.parents('.card.crit-ident .ids');
                var rowsi = ids.find('.rowsi');

                ids.find('select.custom-select').destroySelect2();

                if (rowsi.find('.id-input').length <= 1) {
                    var clone = rowsi.find('.id-input:first').clone();
                    clone.find('input').val('');
                    clone.find('textarea').val('');
                    clone.find('.hidden-identifier-id').val('');
                    clone.find('.select-id-type').val('1');
                    clone.find('.select-id-license').val('1');
                    clone.appendTo(rowsi);
                }
                idInput.remove();

                //$('.card.crit-ident .ids .id-input .remove-id').prop('disabled', true);
                $('.card.crit-ident .ids .id-input:first .remove-id').prop('disabled', false);
                resetIndexIds(ids);

                ids.find('select.custom-select').makeSelect2();

                return false;
            });
        });

    };

    $(document).ready(onready);

}(jQuery));
