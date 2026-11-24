$( document ).ready(function() {
    moveSelectLeft('genre');
    moveSelectRight('genre');
    moveSelectLeft('status');
    moveSelectRight('status');
    moveValue('ref1','ref2');
    moveValue('ref2','ref1');
    saveRef('ref1');
    saveRef('ref2');
    saveBoth();
    undo_last_action();
});

function undo_last_action(){

    $('#undo_last_action').on('click',function () {
        var undo_s = $('#undo_selector').val()
        var undo_v = $('#undo_value').val()
        if(undo_s !== "") {
            $($('#undo_selector').val()).val($('#undo_value').val());
            $($('#undo_selector').val()).trigger('change');
        }
    });
}

function moveSelectLeft($name){

    $('#'+$name+'_move2').on('click',function () {
        $('#undo_selector').val('#ref1 #ref_'+$name);
        $('#undo_value').val($($('#undo_selector').val()).val());
        document.getElementsByName($name+'_id')[0].value = document.getElementsByName($name+'_id')[1].value;
        $('#ref1 #ref_'+$name).trigger('change');
    });
}
function moveSelectRight($name){

    $('#'+$name+'_move1').on('click',function () {
        $('#undo_selector').val('#ref2 #ref_'+$name);
        $('#undo_value').val($($('#undo_selector').val()).val());
        document.getElementsByName($name+'_id')[1].value = document.getElementsByName($name+'_id')[0].value;
        $('#ref2 #ref_'+$name).trigger('change');
    });
}

function moveValue($refa,$refb){

    $('#'+$refa+' .movable').on('dblclick',function () {
        var id = $(this).attr('id');
        $('#undo_selector').val('#'+$refb+' #'+id);
        $('#undo_value').val($($('#undo_selector').val()).val());
        $('#'+$refb+' #'+id).val($(this).val());
        $('#'+$refb+' #'+id).trigger('change');

    });
}
function saveRef($ref_description) {
    $('#save_'+$ref_description).on('click', function () {
        document.querySelector('#submit-btn-clicked').innerHTML = (" <div class=\"spinner-grow text-dark m-auto\" role=\"status\">\n" +
            "                            <span class=\"sr-only\">Loading...</span>\n" +
            "                        </div> ");
        $('#'+$ref_description).submit();
    });
}
function saveBoth() {
    $('#save_both').on('click', function () {
        document.querySelector('#submit-btn-clicked').innerHTML = (" <div class=\"spinner-grow text-dark m-auto\" role=\"status\">\n" +
                 "                            <span class=\"sr-only\">Loading...</span>\n" +
                 "                        </div> ");

        var a = " <input name=\"return_view\" type=\"text\" hidden value=\"yes\">"
        var b = " <input name=\"save_both\" type=\"text\" hidden value=\"yes\">"
        $('#ref1').append(b);
        $('#ref2').append(a);
        $('#ref2').append(b);
        //update excludes and save
       var ref1_id=document.getElementsByName('_ref1_id')[0].value;
       var ref2_id=document.getElementsByName('_ref2_id')[0].value;

       //not dups of each other
        if(!(($('#ref1 #refs_not_dups').val()).includes(ref2_id))){
       $('#ref1 #refs_not_dups').val( $('#ref1 #refs_not_dups').val()+( $('#ref1 #refs_not_dups').val()==""?"":";")+ref2_id);
        }
        if(!(($('#ref2 #refs_not_dups').val()).includes(ref1_id))) {
            $('#ref2 #refs_not_dups').val($('#ref2 #refs_not_dups').val() + ($('#ref2 #refs_not_dups').val() == "" ? "" : ";") + ref1_id);
        }
        //Process first form via ajax
        $.ajax({
            type: "Post",
            dataType: "json",
            url: '/' + YARM.sys_name + '/updateDup/'+ref1_id,
            data: $("#ref1").serialize(),
            success: function(data)
            {
                //Process 2nd form
                $('#ref2').submit();

            },
            error: function(){
                history.back()
                alert('something went wrong!');
            }
        });

    });
}




