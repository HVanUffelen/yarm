;(function ($) {

    var getType = function () {
        try {
            return $('#type_id').val();
        } catch (err) { // if we have not valid json or dont have it
            return null;
        }
    };

    var onready = function () {

        var activateAutocompleteContainer = function (input) {
            if (typeof input.data('autocomplete-url') === "undefined")
                return;

            var typesWithTitle = ['Book Whole', 'Book Chapter']
            var typeSelected = getType()

            // documentation
            // https://www.npmjs.com/package/bootstrap-3-typeahead
            input.typeahead({
                changeInputOnSelect: false,
                minLenght: 3,
                items: 'all',
                delay: 500,
                autoSelect: false,
                matcher: function (item) {
                    return true;
                },

                displayText: function (item) {
                    typeSelected = getType()
                    if (typesWithTitle.includes(typeSelected)) {
                        return item.title + (item.year != null ? '  (' + item.year + ')' : '');
                    } else {
                        return item.container + '';
                    }
                },
                afterSelect: function (item) {
                    typeSelected = getType()
                    if (typesWithTitle.includes(typeSelected)) {
                        input.val(item.title);
                    } else {
                        input.val(item.container);
                    }

                },

                source: function (query, process) {
                    typeSelected = getType()
                    return $.get(input.data('autocomplete-url'), {query: query, type: typeSelected}, function (data) {
                        return process(data);
                    });
                }
            });
        };

        $('input.typeahead.auto-container').each(function () {
            activateAutocompleteContainer($(this));
        });

    }
    $(document).ready(onready);
}(jQuery));
