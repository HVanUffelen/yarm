;(function ($) {
    var onready = function () {
        var resetIndexFiles = function (dsID, file) {
            var index = 1;
            file.find('.tool-input').each(function () {
                var containerInput = $(this);
                containerInput.find('.file').attr('id', 'file_' + dsID + '_' + index);
                containerInput.find('.file-label').attr('for', 'file_' + dsID + '_' + index);
                containerInput.find('.tool').attr('id', 'tool_' + dsID + '_' + index);
                containerInput.find('.tool-label').attr('for', 'tool_' + dsID + '_' + index);
                index += 1;

            });
        }
        var resetProperty = function () {
            var toolContainer = $('.tool-container');
            toolContainer.each(function () {
                var countToolContainers = $('.tool-container').length;
                toolContainer.find('.tool-input .remove-file:eq(0)').prop('hidden', true);
            });
        }

        $(document).on('click', ' .add-file', function (e) {
            e.preventDefault();
            var button = $(this);
            var file = button.parents('.card.crit-ident .file');
            var toolContainer = button.parents('.tool-container');
            var rowsfile = file.find('.rowsfile');

            rowsfile.find('select.custom-select').destroySelect2();

            var clone = rowsfile.find('.tool-input:first').clone();

            clone.find('input').val('');
            clone.find('.file .tool-input .remove-file:first').prop('hidden', true);
            clone.appendTo(rowsfile);

            $('.tool-input:not(:first) .remove-file').prop('hidden', false);
            resetIndexFiles(toolContainer.data('dsetid'), file);
            resetProperty();

            rowsfile.find('select.custom-select').makeSelect2();
        });

        $(document).on('click', '.tool-input .remove-file', function (e) {
            e.preventDefault();
            var button = $(this);
            var ToolInput = button.parents('.tool-input');
            var toolContainer = button.parents('.tool-container');
            var file = button.parents('.card-body .file');
            var rowsfile = file.find('.rowsfile');

            rowsfile.find('select.custom-select').destroySelect2();

            if (rowsfile.find('.tool-input').length <= 1) {
                var clone = rowsfile.find('.tool-input:first').clone();
                clone.find('input').val('');
                clone.appendTo(rowsfile);
            }
            ToolInput.remove();
            $('.tool-input:not(:first) .remove-file').prop('hidden', false);

            resetIndexFiles(toolContainer.data('dsetid'), file);
            resetProperty();

            rowsfile.find('select.custom-select').makeSelect2();
            return false;

        });
    };
    $(document).ready(onready);
}(jQuery));

