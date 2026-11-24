;(function ($) {
    var onready = function () {
        function getCriteriaLabels(element) {
            var datasetContainer = element.closest('.dataset-container');

            return {
                between: datasetContainer.data('label-between') || 'between',
            };
        }

        function appendNumericCriteriaOptions(selectElement, labels) {
            if (selectElement.find("option[value='BETWEEN']").length === 0) {
                selectElement.append(new Option(labels.between, "BETWEEN"));
            }
        }

        /* Resets the ids of the selectBoxes for multiple dataSets */
        var resetIndexes = function (dataSetsContainer) {
            var dsIndex = 0;

            dataSetsContainer.find('.dataset-container').each(function () {
                var container = $(this);

                container.find('.num-chart').text((dsIndex + 1) + '.');
                container.data('dsetid', dsIndex);

                var cIndex = 0;
                container.find('.criteria-input').each(function () {
                    var containerInput = $(this);

                    containerInput.find('.field').attr('id', 'field_' + dsIndex + '_' + cIndex);
                    containerInput.find('.field-label').attr('for', 'field_' + dsIndex + '_' + cIndex);
                    containerInput.find('.criterium').attr('id', 'criterium_' + dsIndex + '_' + cIndex);
                    containerInput.find('.criterium-label').attr('for', 'criterium_' + dsIndex + '_' + cIndex);
                    containerInput.find('.search').attr('id', 'search_' + dsIndex + '_' + cIndex);
                    containerInput.find('.search-label').attr('for', 'search_' + dsIndex + '_' + cIndex);
                    cIndex += 1;
                });
                dsIndex += 1;
            });
        };

        /* Click on add chart button */
        $(document).on('click', '.AddOrRemove .add-chart', function (e) {
            e.preventDefault();

            var countContainers = $('.data-sets .dataset-container').length;
            var dataSetsContainer = $('.data-sets');

            dataSetsContainer.find('select.custom-select').destroySelect2();

            var clone = dataSetsContainer.find('.dataset-container:eq(0)').clone();

            //Set container-input name
            clone.find('.container-input:first').attr('name', 'container-input_' + countContainers);
            clone.find('input').val('');
            clone.find('.field').attr('name', 'field' + countContainers + '[]');
            clone.find('select').find("option[value ='title']").attr("selected", "selected");
            clone.find('.criterium').attr('name', 'criterium' + countContainers + '[]');
            clone.find(".criterium option[value='BETWEEN']").remove();
            clone.find('.search').attr('name', 'search' + countContainers + '[]');
            clone.find('.container-input').slice(1).remove();

            clone.find('.search-term.input').attr('disabled', false).show();

            clone.find('.search-term.select.genre').attr('disabled', true);
            clone.find('.search-term.form-control.input.keywords').attr('disabled', true).hide();

            clone.find('select.custom-select').destroySelect2();
            clone.find(".search-term.custom-select").hide();
            clone.find(".search-term.custom-select").attr("disabled", true);

            clone.find(".criterium option[value='LIKE']").removeAttr("disabled");
            clone.find(".criterium option[value='NOT LIKE']").removeAttr("disabled");
            clone.find(".criterium option[value='RLIKE']").removeAttr("disabled");

            clone.appendTo(dataSetsContainer);

            clone.data('dsetid', countContainers);
            resetIndexes(dataSetsContainer);

            dataSetsContainer.find('select.custom-select').makeSelect2();


            $('.dataset-container:not(:first) .remove-dataset').prop('hidden', false);

            //clone.find('.typeahead.auto-keyword-launch').destroyTypeahead()
            clone.find('.typeahead.auto-keyword-launch').makeTypeahead(
                function (item) {
                    $('.keyword-search-loader').empty();
                    return item.name + (item.name_id != null ? ' (Ps.)' : '');
                },
                function (item) {
                    $('.keyword-search-loader').empty();
                    clone.find('input.typeahead.auto-keyword-launch').val(item.name)
                }
            );

            //Listen on each field selectBox
            allFields = $("[id^='field_']");

            OnChangeListener(allFields, countContainers);
        });

        /* Click on delete chart button */
        $(document).on('click', '.dataset-container .remove-dataset', function (e) {
            e.preventDefault();
            var button = $(this);
            var datasetContainer = button.parents('.dataset-container');
            var dataSetsContainer = $('.data-sets');

            dataSetsContainer.find('select.custom-select').destroySelect2();

            var criteriaContainer = button.parents('.criteria-container');

            if (criteriaContainer.find('.dataset-container').length <= 1) {
                var clone = criteriaContainer.find('.dataset-container:first').clone();
                clone.find('input').val('');
                clone.appendTo(criteriaContainer)
            }
            datasetContainer.remove();

            resetIndexes(dataSetsContainer);
            $('.dataset-container:not(:first) .remove-dataset').prop('hidden', false);

            dataSetsContainer.find('select.custom-select').makeSelect2();
            return false;
        });
    };

    /*TODO Same function as in add_remove_criteria_container.js except datasetId = 0*/

    /* Listens to each field selectBox */
    function OnChangeListener(fields, datasetId) {
        fields.each(function (index, item) {
            $(item).change(function () {

                var select = $(this);
                var formRow = select.parents(".form-row");
                var labels = getCriteriaLabels(select);

                var selectedValue = $(this).val();

                if (datasetId === undefined) {
                    datasetId = 0;
                }
                /* Different then add in add_remove_criteria_container.js */
                index = 0;

                /* Add between to selectBox when value can be a number */
                if (selectedValue === 'year' || selectedValue === 'year_original_title' || selectedValue === 'edition') {
                    appendNumericCriteriaOptions($("#criterium_" + datasetId + "_" + index), labels);
                } else {
                    $("#criterium_" + datasetId + "_" + index + " option[value='BETWEEN']").remove();
                }

                //formRow.find(".search-term.form-control").hide();

                var keyArr = ['genre', 'keywords', 'language_source', 'language_target',
                    'status', 'literature', 'primarytxt', 'type'];

                if (keyArr.indexOf(selectedValue) !== -1) {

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

                    $("#criterium_" + datasetId + "_" + index + " option[value='LIKE']").attr("disabled", true);
                    $("#criterium_" + datasetId + "_" + index + " option[value='NOT LIKE']").attr("disabled", true);
                    $("#criterium_" + datasetId + "_" + index + " option[value='RLIKE']").attr("disabled", true).val("=").change();
                    formRow.find(".criterium").val("=").change();


                } else {


                    formRow.find(".search-term.custom-select").destroySelect2();
                    formRow.find(".search-term.custom-select").hide();
                    formRow.find(".search-term.custom-select").attr("disabled", true);
                    formRow.find(".search-term.form-control.input").show();
                    formRow.find(".search-term.form-control.input").attr("disabled", false);

                    $("#criterium_" + datasetId + "_" + index + " option[value='LIKE']").attr("disabled", false);
                    $("#criterium_" + datasetId + "_" + index + " option[value='NOT LIKE']").attr("disabled", false);
                    $("#criterium_" + datasetId + "_" + index + " option[value='RLIKE']").attr("disabled", false);
                    formRow.find(".criterium").val("LIKE").change();

                }
            });
        });
    }

    $(document).ready(onready);
}(jQuery));
