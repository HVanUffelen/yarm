;(function($) {
    var onready = function() {

    // Possible duplicates list
        // Set the name to checked (front-end and DB)
        $(document).on('click', '#confirm-checked', function () {
            var btn = $(this);
            var id = btn.data('id');

            $.ajax({
                type: "POST",
                url: "dataCleaningCheck" + '?id=' + id,
                success: function() {
                    var colChecked = btn.parent().siblings('.C-checked');
                    btn.prop('hidden', true);
                    btn.siblings('#confirm-unchecked').prop('hidden', false);
                    colChecked.html('pending');
                },
            });
        });

        // Set the name to unchecked (front-end and DB)
        $(document).on('click', '#confirm-unchecked', function () {
            var btn = $(this);
            var id = btn.data('id');

            $.ajax({
                type: "POST",
                url: "dataCleaningCheck" + '?id=' + id,
                success: function() {
                    var colChecked = btn.parent().siblings('.C-checked');
                    btn.prop('hidden', true);
                    btn.siblings('#confirm-checked').prop('hidden', false);
                    colChecked.html('false');
                },
            });
        });

    // Manual data cleaning

        // Check if submit button is checked at the start
        updateSubmit();

        // Check if at least one radiobutton is selected
        function atLeastOneRadio() {
            const rbs = document.querySelectorAll('input[name="selected_person"]');
            for (const rb of rbs) {
                if (rb.checked) {
                    $(document).find('#dataCleaningRadioButtonError').prop('hidden', true);
                    return true;
                }
            }
            $(document).find('#dataCleaningRadioButtonError').prop('hidden', false);
            return false;
        };

        // Check if all name fields are filled with at least 1 character
        function allIdsFilled() {
            var count = 0;
            var ids = $(document).find('.id');
            Array.prototype.forEach.call(ids, id => {
                if (id.value) {
                    count++;
                }
            });
            if (count == ids.length) {
                $(document).find('#dataCleaningIdError').prop('hidden', true);
                return true;
            } else {
                $(document).find('#dataCleaningIdError').prop('hidden', false);
                return false;
            }
        };

        function newNameFilled() {
            var count = 0;
            var newItems = $(document).find('.new-name').children('.name');
            Array.prototype.forEach.call(newItems, ni => {
                if (ni.value != '') {
                    count++;
                }
            });
            if (count == newItems.length || newItems.length <= 0) {
                $(document).find('#dataCleaningNoNewNameError').prop('hidden', true);
                return true;
            } else {
                $(document).find('#dataCleaningNoNewNameError').prop('hidden', false);
                return false;
            }
        }

        function twoNames() {
            items = $(document).find('.data-clean-item');
            if (items.length > 1) {
                $(document).find('#dataCleaningTwoNamesError').prop('hidden', true);
                return true;
            } else {
                $(document).find('#dataCleaningTwoNamesError').prop('hidden', false);
                return false;
            }
        }

        // Update the submit button to be enabled / disabled
        function updateSubmit() {
            var radio = atLeastOneRadio();
            var ids = allIdsFilled();
            var two = twoNames();
            var name = newNameFilled();
            if (radio && ids && two && name) {
                $(document).find('#dataCleaningErrors').prop('hidden', true);
                $(document).find('#btn-data-clean').prop("disabled", false);
            } else {
                $(document).find('#dataCleaningErrors').prop('hidden', false);
                $(document).find('#btn-data-clean').prop("disabled", true);
            }
        };

        // Update on radiobutton check
        $(document).on('click', '.selected_person', function(e) {
            $(document).find('.bg-selected').removeClass('bg-selected');
            $(this).parent().addClass('bg-selected');
            updateSubmit();
        });

        // Update on name edit
        $(document).on('keyup', '.name', function(e) {
            updateSubmit();
        });

        // Add a name from the list
        $(document).on('click', '#btn-add-list', function (e) {
            e.preventDefault();
            var persons = $(document).find('.person');
            var clone = persons.find('.data-clean-item:first').clone();
            clone.removeClass('bg-selected');
            clone.find('.person-ids').prop('hidden', true);
            clone.find('.selected_person').prop('checked', false);
            clone.find('.id').val(null);
            clone.find('.name').val('');
            activateAutocomplete(clone.find('input.typeahead'));
            clone.find('.first_name').val('');
            clone.find('.remove').prop('hidden', false);
            clone.find('.remove-placeholder').prop('hidden', true);
            clone.appendTo(persons);
            udpateIndex(persons,'data-clean-item');
            updateSubmit();
        });

        // Add a new name by opening th emodal
        $(document).on('click', '#btn-add-new', function (e) {
            e.preventDefault();
            $('#newPersonForm').trigger("reset");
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
            form = $('#newPersonForm');
            var xLink = form.find('#xLinks-select');
            xLink.find('option').remove();
            form.find('.alert').prop('hidden', true);
        });

        // On modal form submit
        $(document).on('click', '#btn-person-save', function (e) {
            e.preventDefault();
            form = $('#newPersonForm');
            form.validate();
            if (form.valid()) {
                $('#modal').modal('hide');
                formData = form.serializeArray();
                var persons = $(document).find('.person');
                var clone = persons.find('.data-clean-item:first').clone();
                $(document).find('.bg-selected').removeClass('bg-selected');
                clone.addClass('bg-selected new-name');
                clone.find('.person-ids').prop('hidden', false);
                clone.find('.selected_person').prop('checked', true);
                clone.find('.remove').prop('hidden', false);
                clone.find('.remove-placeholder').prop('hidden', true);
                clone.find('.first_name').prop('readonly', false);
                clone.find('.name').prop('placeholder', 'Last name');
                clone.find('.id').val(0);
                clone.find('.person-id').html('New');
                clone.find('.name').val(formData.find(d => d.name == "name").value);
                clone.find('.first_name').val(formData.find(d => d.name == "first_name").value);
                clone.find('.VIAF_id').val(formData.find(d => d.name == "VIAF_id").value);
                if (formData.find(d => d.name == "VIAF_id").value != '') {
                    clone.find('.person-viaf').html(formData.find(d => d.name == "VIAF_id").value);
                } else {
                    clone.find('.person-viaf').html('None');
                }
                clone.find('.alternative_names').val(formData.find(d => d.name == "alternative_names").value);
                clone.find('.address').val(formData.find(d => d.name == "address").value);
                clone.find('.gender').val(formData.find(d => d.name == "gender").value);
                clone.find('.birth_year').val(formData.find(d => d.name == "birth_year").value);
                clone.find('.death_year').val(formData.find(d => d.name == "death_year").value);
                clone.find('.information').val(formData.find(d => d.name == "information").value);
                clone.find('.WIKIDATA_id').val(formData.find(d => d.name == "WIKIDATA_id").value);
                clone.find('.WIKIDATA_image').val(formData.find(d => d.name == "WIKIDATA_image").value);
                clone.find('.nationality').val(formData.find(d => d.name == "nationality").value);
                clone.find('.ISNI_id').val(formData.find(d => d.name == "ISNI_id").value);
                var xLinkDataArray = formData.filter(d => d.name == "xLink").map(x => x.value);
                clone.find('.xLink').val(xLinkDataArray.join(';'));
                clone.appendTo(persons);
                udpateIndex(persons,'data-clean-item');
                updateSubmit();
            }
        });

        // Remove a name
        $(document).on('click', '.remove', function (e) {
            e.preventDefault();
            var button = $(this);
            var persons = button.parents('.person');
            var person = button.parents('.data-clean-item');
            person.remove();
            udpateIndex(persons);
            updateSubmit();
            return false;
        });

        // Make autocomplete work
        var activateAutocomplete = function (input) {
            if (typeof input.data('autocomplete-url') === "undefined")
                return;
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
                    return item.name + ", " + item.first_name + " (" + item.id + ")";
                },
                afterSelect: function (item) {
                    input.val(item.name);
                    input.parent('.data-clean-item').find('.person-ids').prop('hidden', false);
                    input.parent('.data-clean-item').find('.person-id').html(item.id);
                    if (item.VIAF_id != null) {
                        input.parent('.data-clean-item').find('.person-viaf').html(item.VIAF_id);
                    }
                    input.parent('.data-clean-item').find('.id').val(item.id);

                    if (typeof input.data('autocomplete-with-firstname') !== "undefined") {
                        input.siblings('.autocomplete-firstname').val(item.first_name);
                    }

                    updateSubmit();
                },
                source: function (query, process) {
                    return $.get(input.data('autocomplete-url'), {query: query}, function (data) {
                        return process(data);
                    });
                }
            });
        };

        // To keep the index of the radiobuttons actual
        var udpateIndex = function (persons) {
            index = 0;
            persons.find('.data-clean-item').each(function () {
                var person = $(this);
                person.find('.selected_person').val(index);
                index++;
            });
        };

        $('input.typeahead.clean').each(function () {
            activateAutocomplete($(this));
        });
    }
    $(document).ready(onready);
}(jQuery));

