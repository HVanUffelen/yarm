;(function ($) {
    var onready = function () {
        var checkboxes = document.getElementsByName('select-page');

        function getResultCheckboxes() {
            return $('.search-result-citation .actions input[type="checkbox"]');
        }

        $(checkboxes).change(function () {
            if ($(this).attr('value') === 'select-page') {
                getResultCheckboxes().prop("checked", true);
                $('#selected-checked').prop("checked", true);
            } else {
                getResultCheckboxes().prop("checked", false);
            }
        });
    };
    $(document).ready(onready);
}(jQuery));
