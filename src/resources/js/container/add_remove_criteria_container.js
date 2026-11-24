;(function ($) {
    var onready = function () {
        /* Check whether the selected option is a number and show the correct options */
        setIdsToFields();
        var allFields = null;
        var defaultCriteriaOptionsHtml = $('#crit-content-load #criterium0').html() || $('.criterium').first().html();

        function getCriteriaLabels(element) {
            var datasetContainer = element.closest('.dataset-container');

            return {
                between: datasetContainer.data('label-between') || 'between',
                higherThan: datasetContainer.data('label-higher-than') || 'is higher than',
                lowerThan: datasetContainer.data('label-lower-than') || 'is lower than',
                higherOrEqual: datasetContainer.data('label-higher-or-equal') || 'higher or equal to',
                lowerOrEqual: datasetContainer.data('label-lower-or-equal') || 'lower or equal to',
            };
        }

        function appendNumericCriteriaOptions(selectElement, labels) {
            if (selectElement.find("option[value='BETWEEN']").length === 0) {
                selectElement.append(new Option(labels.between, "BETWEEN"));
            }
            if (selectElement.find("option[value='higher_than']").length === 0) {
                selectElement.append(new Option(labels.higherThan, "higher_than"));
            }
            if (selectElement.find("option[value='lower_than']").length === 0) {
                selectElement.append(new Option(labels.lowerThan, "lower_than"));
            }
            if (selectElement.find("option[value='higher_or_equal_to']").length === 0) {
                selectElement.append(new Option(labels.higherOrEqual, "higher_or_equal_to"));
            }
            if (selectElement.find("option[value='lower_or_equal_to']").length === 0) {
                selectElement.append(new Option(labels.lowerOrEqual, "lower_or_equal_to"));
            }
        }

        function storeDefaultCriteriaOptions(selectElement) {
            if (selectElement.data('default-options-html') === undefined) {
                selectElement.data('default-options-html', defaultCriteriaOptionsHtml || selectElement.html());
            }
        }

        function updateCriteriaOptions(selectElement, updateOptions) {
            var wasSelect2 = selectElement.hasClass('select2-hidden-accessible');
            if (wasSelect2) {
                selectElement.destroySelect2();
            }

            updateOptions();

            if (wasSelect2) {
                selectElement.makeSelect2();
            }
        }

        function restoreDefaultCriteriaOptions(selectElement) {
            storeDefaultCriteriaOptions(selectElement);
            updateCriteriaOptions(selectElement, function () {
                selectElement.html(selectElement.data('default-options-html'));
            });
        }

        function restrictCriteriaToEqual(selectElement) {
            storeDefaultCriteriaOptions(selectElement);

            updateCriteriaOptions(selectElement, function () {
                var equalOption = selectElement.find("option[value='=']").first().clone();
                if (equalOption.length === 0) {
                    equalOption = new Option('is equal to', '=');
                }

                selectElement.empty().append(equalOption);
            });
            selectElement.val('=').change();
        }

        function cleanClonedSelect2(clone) {
            clone.find('.select2-container').remove();
            clone.find('select.custom-select')
                .removeClass('select2-hidden-accessible')
                .removeAttr('data-select2-id aria-hidden tabindex');
            clone.find('select.custom-select option').removeAttr('data-select2-id');
        }

        /* Resets the hidden property */
        var resetProperty = function () {
            var datasetContainer = $('.dataset-container');
            datasetContainer.each(function () {
                var countDatasetContainers = $('.dataset-container .criteria .rowscrit .criteria-input').length;
                if (countDatasetContainers === 1) datasetContainer.find('.criteria-input .remove-criteria:eq(0)').prop('hidden', true);
            });
        };


        /* Click on add criteria button */
        $(document).on('click', '.AddOrRemove .add-criteria', function (e) {
            e.preventDefault();

            var button = $(this);
            var criteria = button.parents('.card.crit-ident .criteria');
            var datasetContainer = button.parents('.dataset-container');
            var rowscrit = criteria.find('.rowscrit');

            datasetContainer.find('.criteria-input .remove-criteria:eq(0)').prop('hidden', false);

            var clone = rowscrit.find('.criteria-input:first').clone();
            cleanClonedSelect2(clone);
            var firstField = rowscrit.find("[name='field0[]']").first();
            if (firstField.val() === "all_fields") {
                firstField.val('title').trigger('change.select2');
            }
            /* Check whether the selected option is a year or remove wrong options */
            checkSelectedFieldAndRemoveWrongOptions(clone);

            clone.find('input').val('');
            clone.find('select').prop('selectedIndex', 0);
            clone.find("[name='field0[]']").val('title');
            clone.find('.criteria .criteria-input .remove-criteria:first').prop('hidden', true);

            //set .input.search on show() (title etc.)
            clone.find('.search-term.input.search').attr('disabled', false).show();
            clone.find('.search-term.form-control.input.keywords').attr('disabled', true).hide();

            //set form-control.keywords on show
            //clone.find(".search-term.form-control.input.keywords").show();
            //clone.find(".search-term.form-control.input.keywords").attr("disabled", false);

            clone.find('select.custom-select').destroySelect2();
            clone.find(".search-term.custom-select").hide();
            clone.find(".search-term.custom-select").attr("disabled", true);

            //clone.find('.search-term.select.genre').attr('disabled',true).hide();
            clone.find(".criterium option[value='LIKE']").removeAttr("disabled");
            clone.find(".criterium option[value='NOT LIKE']").removeAttr("disabled");
            clone.find(".criterium option[value='RLIKE']").removeAttr("disabled");
            restoreDefaultCriteriaOptions(clone.find(".criterium"));
            clone.find(".criterium").val("LIKE");
            clone.find("[name='search0[]']").val('');
            clone.appendTo(rowscrit);

            $('.criteria-input:not(:first) .remove-criteria').prop('hidden', false);
            resetIndexCriteria(datasetContainer.data('dsetid'), criteria);
            //delete all_fields option
            clone.find("#field0 option[value='all_fields']").remove();
            clone.find("#field_0_0 option[value='all_fields']").remove();
            //Delete initial ids from selectBoxes
            $('#field0').removeAttr('id');
            $("#criterium0").removeAttr('id');

            setIdsToFields();
            resetProperty();

            clone.find('select.custom-select').makeSelect2();

            //clone.find('.typeahead.auto-keyword-launch').destroyTypeahead()

            clone.find('.typeahead.auto-keyword-launch').makeTypeahead(
                function (item) {
                    $('.keyword-search-loader').empty();
                    return item.name + (item.name_id!=null?' (Ps.)':'');
                },
                function (item) {
                    $('.keyword-search-loader').empty();
                    clone.find('input.typeahead.auto-keyword-launch').val(item.name)
                }
            );


            //Listen on each field selectBox
            allFields = $("[id^='field_']");

            OnChangeListener(allFields, datasetContainer.data('dsetid'));
        });

        /* Click on remove criteria button */
        $(document).on('click', '.criteria-input .remove-criteria', function (e) {
            e.preventDefault();
            var button = $(this);
            var CriteriaInput = button.parents('.criteria-input');
            var criteria = button.parents('.card-body .criteria');
            var rowscrit = criteria.find('.rowscrit');

            rowscrit.find('select.custom-select').destroySelect2();

            if (rowscrit.find('.criteria-input').length <= 1) {
                var clone = rowscrit.find('.criteria-input:first').clone();
                clone.find('input').val('');
                clone.appendTo(rowscrit);
            }
            CriteriaInput.remove();
            $('.criteria-input:not(:first) .remove-criteria').prop('hidden', false);

            resetProperty();

            rowscrit.find('select.custom-select').makeSelect2();
            return false;
        });

        /* Onchange first field selectBox SEARCH */
        $("#field0").change(function () {
            var selectedValue = $(this).val();
            var labels = getCriteriaLabels($(this));
            var criterium = $("#criterium0");

            if (selectedValue === 'literature') {
                restrictCriteriaToEqual(criterium);
                return;
            }

            restoreDefaultCriteriaOptions(criterium);

            if (selectedValue === 'year' || selectedValue === 'year_original_title' || selectedValue === 'edition') {
                appendNumericCriteriaOptions(criterium, labels);
            } else {
                criterium.find("option[value='BETWEEN']").remove();
                criterium.find("option[value='higher_than']").remove();
                criterium.find("option[value='lower_than']").remove();
                criterium.find("option[value='higher_or_equal_to']").remove();
                criterium.find("option[value='lower_or_equal_to']").remove();
            }
        });

        /* Onchange first field selectBox VISUALISATIONS */
        if ($("#field_0_0").length === 1) {
            allFields = $("#field_0_0");
            OnChangeListener(allFields, 0);
        }

        /* Check whether the selected option is a year and show the correct options */
        function checkSelectedFieldAndRemoveWrongOptions(clone) {
            var selectedValue = $("#field0").val();
            /* Remove between criterium from clone */
            clone.find("#criterium0 option[value='BETWEEN']").remove();
            clone.find("#criterium_0_0 option[value='BETWEEN']").remove();
            clone.find("#criterium0 option[value='higher_than']").remove();
            clone.find("#criterium_0_0 option[value='higher_than']").remove();
            clone.find("#criterium0 option[value='higher_or_equal_to']").remove();
            clone.find("#criterium_0_0 option[value='higher_or_equal_to']").remove();
            clone.find("#criterium0 option[value='lower_than']").remove();
            clone.find("#criterium_0_0 option[value='lower_than']").remove();
            clone.find("#criterium0 option[value='lower_or_equal_to']").remove();
            clone.find("#criterium_0_0 option[value='lower_or_equal_to']").remove();

        }

        // /* Check whether the selected option is a number and show the correct options */
        // function checkSelectedFieldAndAddCorrectOptions() {
        //     var datasets = $('.dataset-container .criteria .rowscrit .criteria-input');
        //     datasets.each(function (index,item) {
        //             var dataset = $(this);
        //             console.log(dataset)
        //     });
        // }

        /* Listens to each field selectBox */
        function OnChangeListener(fields, datasetId) {

            fields.each(function (index, item) {
                $(item).change(function () {
                    var select = $(this);
                    var formRow = select.parents(".form-row");
                    var labels = getCriteriaLabels(select);
                    var selectedValue = select.val();

                    if (datasetId === undefined) {
                        datasetId = 0;
                    }

                    //formRow.find(".search-term.form-control").hide();
                    var keyArr = ['genre', 'keywords', 'language_source', 'language_target',
                        'status', 'literature', 'primarytxt', 'type'];
                    if (keyArr.indexOf(selectedValue) !== -1) {
                        var criteriumSelect = $("#criterium_" + datasetId + "_" + index);

                        formRow.find(".search-term.form-control.input").hide();
                        formRow.find(".search-term.form-control.input").attr("disabled", true);

                        formRow.find(".search-term.custom-select").destroySelect2();
                        formRow.find(".search-term.custom-select").hide();
                        formRow.find(".search-term.custom-select").attr("disabled", true);

                        if (selectedValue === 'keywords') {
                            formRow.find(".search-term.form-control.input.keywords").show();
                            formRow.find(".search-term.form-control.input.keywords").attr("disabled", false);

                        } else {
                            formRow.find(".search-term.custom-select." + selectedValue).show();
                            formRow.find(".search-term.custom-select." + selectedValue).attr("disabled", false);
                            formRow.find(".search-term.custom-select." + selectedValue).makeSelect2();
                        }

                        if (selectedValue === 'literature') {
                            restrictCriteriaToEqual(criteriumSelect);
                        } else {
                            restoreDefaultCriteriaOptions(criteriumSelect);
                            criteriumSelect.find("option[value='LIKE']").attr("disabled", true);
                            criteriumSelect.find("option[value='NOT LIKE']").attr("disabled", true);
                            criteriumSelect.find("option[value='RLIKE']").attr("disabled", true).val("=").change();
                            formRow.find(".criterium").val("=").change();
                        }

                    } else {
                        var defaultCriteriumSelect = $("#criterium_" + datasetId + "_" + index);
                        restoreDefaultCriteriaOptions(defaultCriteriumSelect);

                        formRow.find(".search-term.custom-select").destroySelect2();
                        formRow.find(".search-term.custom-select").hide();
                        formRow.find(".search-term.custom-select").attr("disabled", true);

                        formRow.find(".search-term.form-control.input").show();
                        formRow.find(".search-term.form-control.input").attr("disabled", false);

                        formRow.find(".search-term.form-control.input.keywords").hide();
                        formRow.find(".search-term.form-control.input.keywords").attr("disabled", true);

                        defaultCriteriumSelect.find("option[value='LIKE']").attr("disabled", false);
                        defaultCriteriumSelect.find("option[value='NOT LIKE']").attr("disabled", false);
                        defaultCriteriumSelect.find("option[value='RLIKE']").attr("disabled", false);
                        formRow.find(".criterium").val("LIKE").change();

                    }

                    /* Add between to selectBox when value can be a number */
                    if (selectedValue === 'year' || selectedValue === 'year_original_title' || selectedValue === 'edition') {
                        appendNumericCriteriaOptions($("#criterium_" + datasetId + "_" + index), labels);
                    } else {
                        $("#criterium_" + datasetId + "_" + index + " option[value='BETWEEN']").remove();
                        $("#criterium_" + datasetId + "_" + index + " option[value='higher_than']").remove();
                        $("#criterium_" + datasetId + "_" + index + " option[value='higher_or_equal_to']").remove();
                        $("#criterium_" + datasetId + "_" + index + " option[value='lower_than']").remove();
                        $("#criterium_" + datasetId + "_" + index + " option[value='lower_or_equal_to']").remove();
                    }
                });
            });
        }
    };

    /* Set id to input fields */
    var setIdsToFields = function () {
        var fieldIndex = 0;

        $("[name='field0[]']").each(function () {
            $(this).attr('id', 'field_0_' + fieldIndex);
            fieldIndex += 1;
        });

        var criteriumIndex = 0;

        $("[name='criterium0[]']").each(function () {
            $(this).attr('id', 'criterium_0_' + criteriumIndex);
            criteriumIndex += 1;
        });
    };

    /* Resets the ids of the selectBoxes for multiple dataSets */
    var resetIndexCriteria = function (dsID, criteria) {
        var index = 1;

        criteria.find('.criteria-input').each(function () {
            var containerInput = $(this);
            containerInput.find('.field').attr('id', 'field_' + dsID + '_' + index);
            containerInput.find('.field-label').attr('for', 'field_' + dsID + '_' + index);
            containerInput.find('.criterium').attr('id', 'criterium_' + dsID + '_' + index);
            containerInput.find('.criterium-label').attr('for', 'criterium_' + dsID + '_' + index);
            containerInput.find('.search').attr('id', 'search_' + dsID + '_' + index);
            containerInput.find('.search-label').attr('for', 'search_' + dsID + '_' + index);
            index += 1;
        });
    };

    $(document).ready(onready);
}(jQuery));
