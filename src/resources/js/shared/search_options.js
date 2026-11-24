;(function ($) {
    var onready = function () {
        /*on refine*/
        refineForm();
        $("#crit-content").find('select.custom-select').makeSelect2();

        /* Disable criteria field(fulltext->contains) when fulltext is selected */
        $('#search_in').on("change", function () {
            if ($(this).val()==="text") {
                /*reset criteria*/
                $("#crit-content").load(window.location.href + " #crit-content-load", function () {
                    $("#crit-content #crit-content-load").prop('hidden',false);
                    $("#field0").select2().val('title');
                    //disable the selections
                    $("#crit-content").find('select.custom-select').makeSelect2()
                    disable_criteria_for_full_text();
                });
            }else if ($(this).val()==="refstext"){
                $("#crit-content").load(window.location.href + " #crit-content-load", function () {
                    $("#crit-content #crit-content-load").prop('hidden',false);
                    $("#field0").select2().val('title');
                    //disable the selections
                    $("#crit-content").find('select.custom-select').makeSelect2()
                });
            }
            else{
                enable_criteria();
            }
        });
        /* Disable search_in(metadata) and library(all_libraries) when all_fields is selected */
        $(document).on("change",'.field0', function () {
           if($(this).val()==="all_fields"){
               //set search in
               $("#search_in").select2().val('refs');
               $("#search_in").makeSelect2();
               //set library
               $("#library").select2().val('both');
               $("#library").makeSelect2();
               $("#crit-content").load(window.location.href + " #crit-content-load", function () {
                   $("#crit-content #crit-content-load").prop('hidden',false);
                   $("#field0").select2().val('all_fields');
                   $("#crit-content").find('select.custom-select').makeSelect2();
               });
           }
        });

    };
    function disable_criteria_for_full_text(){
        /*disable add criteria*/
        $('.add-criteria').prop('disabled',true);
        //disable fields
        var cloneField = $('#field0').clone();
        cloneField.prop('hidden',true);
        cloneField.addClass('disabledField');
        cloneField.select2().val('title');
        $('#field0').prop('disabled',true);
        //disable criterium
        var cloneCrit = $('#criterium0').clone();
        cloneCrit.prop('hidden',true);
        cloneCrit.addClass('disabledCrit');
        $('#criterium0').prop('disabled',true);

        $('#crit-content').append(cloneField);
        $('#crit-content').append(cloneCrit);

    }
    function enable_criteria(){
        /*enable criteria*/
        $("#crit-content").load(window.location.href + " #crit-content-load", function () {
            $("#crit-content #crit-content-load").prop('hidden',false);
            $("#crit-content").find('select.custom-select').makeSelect2()
        });
    }
   function refineForm(){
       if ($('#search_in').val()==="text") {
           /*disable criteria*/
           disable_criteria_for_full_text();
       }
   }

    $(document).ready(onready);
}(jQuery));
